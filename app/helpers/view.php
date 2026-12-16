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
 * Logo de L'Inventaire (même dessin que assets/img/logo.svg) : silhouette d'un attaquant qui célèbre
 * (poing levé, main à l'oreille), de dos, numéro 9, découpée dans une tuile. Prend la couleur du texte.
 */
function logo(string $classe = 'size-9'): string
{
    static $n = 0;
    $id = 'logo-9-' . ++$n;   // identifiant unique si le logo apparaît plusieurs fois dans la page

    return '<svg class="' . e($classe) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-label="' . e(APP_NAME) . '">'
        . '<defs><mask id="' . $id . '"><rect width="64" height="64" fill="#fff"/><g transform="translate(32 33) scale(.84) translate(-32 -32)"><g fill="#000" stroke="#000" stroke-linecap="round" stroke-linejoin="round"><circle cx="32" cy="11.5" r="6" stroke="none"/><path d="M28.3 15.5h7.4v6h-7.4Z" stroke="none"/><path d="M44 23 50.5 13.5 51 4.5" fill="none" stroke-width="6.6"/><circle cx="51" cy="4" r="3.7" stroke="none"/><path d="M20 23 10.5 17.5 22.8 10.6" fill="none" stroke-width="6.4"/><path d="M16.5 22.6Q32 16.4 47.5 22.6L43 41H21Z" stroke-width="1.5"/><path d="M21.6 40H42.4L44 48.8H34.2L32 45.2 29.8 48.8H20Z" stroke-width="1.5"/><path d="M26.4 47.8 24.2 59.8" fill="none" stroke-width="6.6"/><path d="M37.6 47.8 39.8 59.8" fill="none" stroke-width="6.6"/></g><g fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="32" cy="27.4" r="3.7"/><path d="M35.7 27.6v5c0 2.4-1.7 3.8-3.8 3.8-1.3 0-2.4-.5-3.1-1.4"/></g></g></mask></defs><rect x="2" y="2" width="60" height="60" rx="16" fill="currentColor" mask="url(#' . $id . ')"/></svg>';
}

/**
 * Illustration d'une pièce du stock, choisie d'après son libellé
 * (« Paquet de cartes Le Passage » → cartes, « Dé à six faces » → dé…).
 * Couleurs : classes ill-1 / ill-2 / ill-3 / ill-fond de front/app.css (suivent le thème).
 */
function illustration_piece(string $libelle, string $classe = 'size-6'): string
{
    static $dessins = [
        'boite' => '<ellipse cx="20" cy="34" rx="14" ry="1.8" fill="currentColor" opacity=".12"/><rect class="ill-2" x="7.5" y="16" width="25" height="16" rx="1.6" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><rect class="ill-fond" x="5" y="8" width="30" height="11" rx="2" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path d="M9 11.5h9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M9 14.8h5.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" opacity=".5"/><path d="M28.6 9.9a1.6 1.6 0 0 1 1.6 2c1.3.4 2.6.8 2.6 1.8 0 .7-.7.9-1.6.9l1.6 3.3H26l1.6-3.3c-.9 0-1.6-.2-1.6-.9 0-1 1.3-1.4 2.6-1.8a1.6 1.6 0 0 1 0-2Z" fill="currentColor"/>',
        'cartes' => '<g transform="rotate(-18 20 33)"><rect class="ill-2" x="13" y="9" width="14" height="20" rx="2" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/></g><g transform="rotate(16 20 33)"><rect class="ill-1" x="13" y="9" width="14" height="20" rx="2" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/></g><rect class="ill-fond" x="13" y="8" width="14" height="20" rx="2" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path d="M20 22.5c-3-2.2-4.6-3.6-4.6-5.4a2.2 2.2 0 0 1 4.6-1 2.2 2.2 0 0 1 4.6 1c0 1.8-1.6 3.2-4.6 5.4Z" fill="currentColor"/><circle cx="15.8" cy="11" r=".9" fill="currentColor"/><circle cx="24.2" cy="25" r=".9" fill="currentColor"/>',
        'pion' => '<ellipse cx="20" cy="34" rx="11" ry="2" fill="currentColor" opacity=".12"/><path class="ill-2" d="M20 4.5a4.6 4.6 0 0 1 4.5 5.6c3.8 1 7.5 2.2 7.5 5.1 0 2-2 2.6-4.7 2.6l4.6 9.6c.6 1.3-.2 2.3-1.6 2.3h-5L20 24.3l-5.3 5.4h-5c-1.4 0-2.2-1-1.6-2.3l4.6-9.6c-2.7 0-4.7-.6-4.7-2.6 0-2.9 3.7-4.1 7.5-5.1A4.6 4.6 0 0 1 20 4.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path d="M17.6 8.6a2.4 2.4 0 0 1 2.6-2" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" opacity=".6"/>',
        'de' => '<path class="ill-fond" d="M20 6l14 7-14 7-14-7Z"/><path class="ill-2" d="M6 13l14 7v14L6 27Z"/><path class="ill-3" d="M20 20l14-7v14l-14 7Z"/><path d="M20 6l14 7v14l-14 7-14-7V13Z M6 13l14 7 14-7 M20 20v14" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><g fill="currentColor"><ellipse cx="20" cy="9.3" rx="1.4" ry=".8"/><ellipse cx="13.4" cy="13" rx="1.4" ry=".8"/><ellipse cx="20" cy="13" rx="1.4" ry=".8"/><ellipse cx="26.6" cy="13" rx="1.4" ry=".8"/><ellipse cx="20" cy="16.7" rx="1.4" ry=".8"/></g><g class="ill-fond"><circle cx="9.8" cy="18.8" r="1.25"/><circle cx="16.2" cy="27" r="1.25"/><circle cx="23.6" cy="21.6" r="1.25"/><circle cx="27" cy="24" r="1.25"/><circle cx="30.4" cy="26.4" r="1.25"/></g>',
        'livret' => '<path class="ill-fond" d="M20 11c-4-3-9-3.4-14-2.4v21c5-1 10-.6 14 2.4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path class="ill-1" d="M20 11c4-3 9-3.4 14-2.4v21c-5-1-10-.6-14 2.4Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path d="M9.5 13.5c2.6-.4 5-.1 7 .9M9.5 17.5c2.6-.4 5-.1 7 .9M9.5 21.5c2.6-.4 5-.1 7 .9M23.5 14.4c2-1 4.4-1.3 7-.9M23.5 18.4c2-1 4.4-1.3 7-.9" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" opacity=".55"/><path d="M27 21.5l1.2 2.4 2.6.4-1.9 1.8.5 2.6-2.4-1.2-2.4 1.2.5-2.6-1.9-1.8 2.6-.4Z" fill="currentColor"/>',
        'plateau' => '<path class="ill-2" d="M5 16v3l15 8 15-8v-3l-15 8Z"/><polygon class="ill-fond" points="5.00,16.00 20.00,8.00 35.00,16.00 20.00,24.00"/><polygon class="ill-2" points="5.00,16.00 8.75,14.00 12.50,16.00 8.75,18.00"/><polygon class="ill-2" points="12.50,20.00 16.25,18.00 20.00,20.00 16.25,22.00"/><polygon class="ill-2" points="12.50,16.00 16.25,14.00 20.00,16.00 16.25,18.00"/><polygon class="ill-2" points="20.00,20.00 23.75,18.00 27.50,20.00 23.75,22.00"/><polygon class="ill-2" points="12.50,12.00 16.25,10.00 20.00,12.00 16.25,14.00"/><polygon class="ill-2" points="20.00,16.00 23.75,14.00 27.50,16.00 23.75,18.00"/><polygon class="ill-2" points="20.00,12.00 23.75,10.00 27.50,12.00 23.75,14.00"/><polygon class="ill-2" points="27.50,16.00 31.25,14.00 35.00,16.00 31.25,18.00"/><path d="M5 16 20 8l15 8-15 8Z M5 16v3l15 8 15-8v-3 M20 24v3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path d="M12.5 12l15 8" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" opacity=".4"/><circle cx="20" cy="16" r="2.2" fill="currentColor"/>',
        'jeton' => '<path class="ill-3" d="M7 17v5c0 4.4 5.8 8 13 8s13-3.6 13-8v-5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><ellipse class="ill-fond" cx="20" cy="17" rx="13" ry="8" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><ellipse cx="20" cy="17" rx="9" ry="5.4" fill="none" stroke="currentColor" stroke-width="1.2" stroke-dasharray="2 2.2" opacity=".6"/><path d="M20 13.2l1.3 2.4 2.7.3-2 1.6.6 2.6-2.6-1.3-2.6 1.3.6-2.6-2-1.6 2.7-.3Z" fill="currentColor"/>',
        'sachet' => '<path class="ill-1" d="M13 15c-6 5-7.5 18 7 18s13-13 7-18Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path class="ill-fond" d="M13 15l1.6-7 2.6 3.2L20 6.5l2.8 4.7 2.6-3.2L27 15Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path d="M12.5 15.5h15" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/><path d="M20 15.5c-2.5 2.6-5 3-6.5 1.6M20 15.5c2.5 2.6 5 3 6.5 1.6M20 15.5l-1.5 5.5M20 15.5l1.5 5.5" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/><path d="M15 24c1 3 3 4.5 5 4.5" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" opacity=".4"/>',
    ];

    // Le mot-clé qui apparaît EN PREMIER décide : « Livret Cartes sur Table » est un livret.
    $texte = mb_strtolower($libelle);
    $type = 'boite';
    $premier = PHP_INT_MAX;
    foreach (['carte' => 'cartes', 'pion' => 'pion', 'dé' => 'de', 'livret' => 'livret', 'règle' => 'livret',
              'plateau' => 'plateau', 'jeton' => 'jeton', 'sachet' => 'sachet', 'boîte' => 'boite'] as $motCle => $dessin) {
        if (preg_match('/\b' . preg_quote($motCle, '/') . '/u', $texte, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $premier) {
            $premier = $m[0][1];
            $type = $dessin;
        }
    }

    return '<svg class="' . e($classe) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" fill="none" aria-hidden="true">' . $dessins[$type] . '</svg>';
}

/** Illustration d'une pièce dans sa tuile (tableaux, listes). */
function tuile_piece(string $libelle, string $taille = 'sm'): string
{
    return '<span class="piece-tuile piece-tuile-' . e($taille) . '">'
        . illustration_piece($libelle, $taille === 'lg' ? 'size-12' : 'size-6') . '</span>';
}

/** Icône associée à un type de message flash (success, danger, warning, info). */
function icone_flash(string $type): string
{
    return icone(['success' => 'succes', 'danger' => 'erreur', 'warning' => 'alerte'][$type] ?? 'info', 'size-5');
}
