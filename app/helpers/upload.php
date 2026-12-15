<?php
/**
 * L'Inventaire — Envoi et téléchargement de fichiers (documents des commandes).
 *
 * Chargé par les contrôleurs document (intranet et extranet) avec require_once.
 * Règles : PDF, PNG ou JPG seulement (UPLOAD_TYPES_AUTORISES), 10 Mo maximum (UPLOAD_TAILLE_MAX).
 * L'extension ET le type réel du contenu (finfo) sont vérifiés : un .exe renommé en .pdf est refusé.
 */

declare(strict_types=1);

/**
 * Vrai si le formulaire envoyé dépassait post_max_size : PHP vide alors $_POST et $_FILES
 * (le jeton CSRF a disparu aussi). On l'explique à l'utilisateur au lieu d'afficher « 403 ».
 */
function upload_requete_trop_grosse(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && $_POST === [] && $_FILES === []
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

/**
 * Lit et vérifie le fichier envoyé dans le champ $champ.
 *
 * @return array{erreur: string}|array{erreur: null, nom: string, contenu: string, type_mime: string}
 */
function upload_lire(string $champ): array
{
    $fichier = $_FILES[$champ] ?? null;
    $maxMo = intdiv(UPLOAD_TAILLE_MAX, 1024 * 1024);

    // Un seul fichier (un tableau dans error = envoi multiple, refusé)
    if (!is_array($fichier) || !isset($fichier['error']) || !is_int($fichier['error'])) {
        return ['erreur' => 'Choisissez un fichier.'];
    }

    switch ($fichier['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['erreur' => 'Choisissez un fichier.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['erreur' => "Le fichier dépasse $maxMo Mo."];
        default:
            return ['erreur' => 'L\'envoi du fichier a échoué. Réessayez.'];
    }

    // Le fichier temporaire doit venir d'un envoi HTTP (pas un chemin inventé)
    if (!is_uploaded_file($fichier['tmp_name'])) {
        return ['erreur' => 'L\'envoi du fichier a échoué. Réessayez.'];
    }

    $taille = (int) filesize($fichier['tmp_name']);
    if ($taille === 0) {
        return ['erreur' => 'Le fichier est vide.'];
    }
    if ($taille > UPLOAD_TAILLE_MAX) {
        return ['erreur' => "Le fichier dépasse $maxMo Mo."];
    }

    // Nom d'origine : sans chemin ni caractères de contrôle (il est seulement affiché et proposé au téléchargement)
    $nom = basename(str_replace('\\', '/', (string) $fichier['name']));
    $nom = preg_replace('/[\x00-\x1F\x7F"]/u', '', $nom) ?? '';
    $nom = mb_substr($nom, 0, 255);

    // 1. Extension autorisée
    $extension = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
    if ($extension === 'jpeg') {
        $extension = 'jpg';
    }
    if (!isset(UPLOAD_TYPES_AUTORISES[$extension])) {
        return ['erreur' => 'Format refusé : seuls les fichiers ' . upload_formats() . ' sont acceptés.'];
    }

    // 2. Type réel du contenu (lu dans le fichier, pas le type envoyé par le navigateur)
    $typeReel = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if ($typeReel !== UPLOAD_TYPES_AUTORISES[$extension]) {
        return ['erreur' => "Le contenu du fichier ne correspond pas à son extension (.$extension)."];
    }

    $contenu = file_get_contents($fichier['tmp_name']);
    if ($contenu === false) {
        return ['erreur' => 'L\'envoi du fichier a échoué. Réessayez.'];
    }

    return [
        'erreur'    => null,
        'nom'       => $nom !== '' ? $nom : 'document.' . $extension,
        'contenu'   => $contenu,
        'type_mime' => $typeReel,
    ];
}

/** « PDF, PNG ou JPG » : formats acceptés, pour les messages. */
function upload_formats(): string
{
    $formats = array_map('strtoupper', array_keys(UPLOAD_TYPES_AUTORISES));
    $dernier = array_pop($formats);

    return $formats === [] ? $dernier : implode(', ', $formats) . ' ou ' . $dernier;
}

/**
 * Envoie un document au navigateur en téléchargement, puis arrête le script.
 * « attachment » : le fichier n'est jamais affiché dans une page du site (pas d'exécution de contenu).
 *
 * @param array<string, mixed> $document ligne de DocumentModel (nom_original, type_mime)
 */
function upload_envoyer(array $document, string $contenu): never
{
    // Nom en ASCII pour les vieux navigateurs + nom UTF-8 exact (RFC 6266 / 5987)
    $nom = (string) $document['nom_original'];
    $nomAscii = preg_replace('/[^A-Za-z0-9._-]/', '_', $nom) ?: 'document';

    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . $document['type_mime']);
    header('Content-Length: ' . strlen($contenu));
    header('Content-Disposition: attachment; filename="' . $nomAscii . '"; filename*=UTF-8\'\'' . rawurlencode($nom));
    header('Cache-Control: private, no-store');
    header("Content-Security-Policy: default-src 'none'; sandbox");
    echo $contenu;
    exit;
}
