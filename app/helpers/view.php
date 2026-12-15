<?php
/**
 * L'Inventaire — Affichage : vues + gabarit, redirections, messages flash, erreurs.
 */

declare(strict_types=1);

/** Échappe une valeur pour l'afficher dans du HTML (protection XSS). */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Affiche une vue à l'intérieur d'un gabarit :
 *   1. les données deviennent des variables ($commandes, $titre…) ;
 *   2. ob_start() capture le HTML produit par la vue ;
 *   3. ce HTML est placé dans $contenu, que le gabarit affiche.
 *
 * @param string $vue     chemin sous app/views, sans .php (ex. "intranet/dashboard/index")
 * @param array<string, mixed> $donnees
 * @param string $gabarit fichier de app/views/layouts (ex. "intranet", "simple")
 */
function render(string $vue, array $donnees = [], string $gabarit = 'intranet'): void
{
    if (!preg_match('#^[a-z0-9_/-]+$#', $vue) || str_contains($vue, '..')
        || !preg_match('#^[a-z0-9_-]+$#', $gabarit)) {
        throw new InvalidArgumentException("Nom de vue invalide : $vue");
    }

    extract($donnees, EXTR_SKIP);

    ob_start();
    require VIEW_PATH . "/$vue.php";
    $contenu = ob_get_clean();

    require VIEW_PATH . "/layouts/$gabarit.php";
}

/**
 * URL d'une route : url('commande.show', ['id' => 3]) → "index.php?route=commande.show&id=3"
 *
 * @param array<string, scalar> $params
 */
function url(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(['route' => $route] + $params);
}

/**
 * Redirige vers une route et arrête le script.
 *
 * @param array<string, scalar> $params
 */
function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

/** Message affiché une seule fois, à la page suivante. $type : success, danger, warning, info. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère les messages flash et les efface.
 *
 * @return array<int, array{type: string, message: string}>
 */
function flash_lire(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

/** Affiche une page d'erreur (403, 404, 405, 500…) et arrête le script. */
function afficher_erreur(int $code, string $message = ''): never
{
    $titres = [
        403 => 'Accès refusé',
        404 => 'Page introuvable',
        405 => 'Méthode non autorisée',
        500 => 'Erreur interne',
    ];

    http_response_code($code);
    render('erreurs/erreur', [
        'titre'   => $titres[$code] ?? 'Erreur',
        'code'    => $code,
        'message' => $message,
    ], 'simple');
    exit;
}

/** Refuse la requête si elle n'est pas en POST (toute action qui modifie des données). */
function exiger_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        afficher_erreur(405, 'Cette action doit être envoyée par un formulaire.');
    }
}

/** Adresse IP du client (pour le journal). */
function ip_client(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');
}

/**
 * Icône SVG en ligne (tracés du jeu d'icônes Lucide, licence ISC). Décorative : aria-hidden.
 * Ex. : icone('commandes'), icone('alerte', 'size-5 text-amber-500').
 */
function icone(string $nom, string $classe = ''): string
{
    static $traces = [
        'tableau'     => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
        'commandes'   => '<rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
        'boite'       => '<path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"/><path d="m7.5 4.27 9 5.15"/>',
        'stock'       => '<path d="M3 2v20"/><path d="M21 2v20"/><path d="M3 12h18"/><path d="M3 21h18"/><path d="M7 12V7h6v5"/><path d="M10 7v2"/><path d="M12 21v-5h5v5"/><path d="M14.5 16v2"/>',
        'journal'     => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
        'parc'        => '<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
        'accueil'     => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'soleil'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
        'lune'        => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'menu'        => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
        'fermer'      => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'deconnexion' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'recherche'   => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'plus'        => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'imprimer'    => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/>',
        'telecharger' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'envoyer'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'fichier'     => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/>',
        'alerte'      => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'erreur'      => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        'succes'      => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'info'        => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'coche'       => '<path d="M20 6 9 17l-5-5"/>',
        'retour'      => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'chevron'     => '<path d="m9 18 6-6-6-6"/>',
        'fleche'      => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'vide'        => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'oeil'        => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
        'cadenas'     => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'poubelle'    => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
        'utilisateur' => '<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
        'calculer'    => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M8 6h8"/><path d="M16 14v4"/><path d="M16 10h.01"/><path d="M12 10h.01"/><path d="M8 10h.01"/><path d="M12 14h.01"/><path d="M8 14h.01"/><path d="M12 18h.01"/><path d="M8 18h.01"/>',
        'filtre'      => '<path d="M10 20a1 1 0 0 0 .553.895l2 1A1 1 0 0 0 14 21v-7a2 2 0 0 1 .517-1.341L21.74 4.67A1 1 0 0 0 21 3H3a1 1 0 0 0-.742 1.67l7.225 7.989A2 2 0 0 1 10 14z"/>',
    ];

    $trace = $traces[$nom] ?? $traces['info'];
    $classe = $classe === '' ? 'size-4' : $classe;

    return '<svg class="' . e($classe) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $trace . '</svg>';
}

/**
 * Logo de L'Inventaire (même dessin que assets/img/logo.svg) : boîte de jeu en perspective,
 * face du dessus en dé. Prend la couleur du texte (currentColor) : s'adapte au thème.
 */
function logo(string $classe = 'size-9'): string
{
    static $n = 0;
    $id = 'logo-de-' . ++$n;   // identifiant unique si le logo apparaît plusieurs fois dans la page

    return '<svg class="' . e($classe) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" fill="none" role="img" aria-label="' . e(APP_NAME) . '">'
        . '<defs><mask id="' . $id . '"><rect width="32" height="32" fill="#fff"/><g fill="#000">'
        . '<ellipse cx="16" cy="6.6" rx="1.5" ry=".85"/><ellipse cx="9.6" cy="10.2" rx="1.5" ry=".85"/>'
        . '<ellipse cx="16" cy="10.2" rx="1.5" ry=".85"/><ellipse cx="22.4" cy="10.2" rx="1.5" ry=".85"/>'
        . '<ellipse cx="16" cy="13.8" rx="1.5" ry=".85"/></g></mask></defs>'
        . '<path d="M16 3.4 28 10.2 16 17 4 10.2Z" fill="currentColor" mask="url(#' . $id . ')"/>'
        . '<path d="M4 12v10.4l11.2 6.4V18.4Z" fill="currentColor" opacity=".5"/>'
        . '<path d="M28 12v10.4l-11.2 6.4V18.4Z" fill="currentColor" opacity=".78"/></svg>';
}

/** Icône associée à un type de message flash (success, danger, warning, info). */
function icone_flash(string $type): string
{
    return icone(['success' => 'succes', 'danger' => 'erreur', 'warning' => 'alerte'][$type] ?? 'info', 'size-5');
}
