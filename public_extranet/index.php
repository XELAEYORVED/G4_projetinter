<?php
/**
 * L'Inventaire — Point d'entrée UNIQUE de l'extranet (partenaires).
 *
 * Même principe que l'intranet : index.php?route=module.action → switch → fonction du contrôleur.
 * Session séparée de l'intranet (autre nom de cookie) : un employé et un partenaire
 * ne partagent jamais la même session.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/config/config.php';
require APP_PATH . '/helpers/session.php';
require APP_PATH . '/helpers/view.php';
require APP_PATH . '/helpers/csrf.php';
require APP_PATH . '/helpers/auth.php';
require APP_PATH . '/helpers/journal.php';
require APP_PATH . '/helpers/form.php';

spl_autoload_register(static function (string $classe): void {
    $fichier = APP_PATH . "/models/$classe.php";
    if (preg_match('/^[A-Za-z]+$/', $classe) && is_file($fichier)) {
        require $fichier;
    }
});

const ESPACE = 'extranet';
const CTRL = APP_PATH . '/controllers/extranet';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; "
     . "script-src 'self' https://cdn.jsdelivr.net; "
     . "style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
     . "img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

session_demarrer(SESSION_NAME_EXTRANET);

$route = $_GET['route'] ?? 'accueil.index';
$route = is_string($route) ? $route : '';
[$module, $action] = array_pad(explode('.', $route, 2), 2, 'index');
$id = (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

// Accessibles sans connexion : l'accueil et la connexion
const ROUTES_PUBLIQUES = ['accueil.index', 'auth.login', 'auth.connexion'];

try {
    if (!in_array("$module.$action", ROUTES_PUBLIQUES, true)) {
        require_partenaire();
    }

    switch ($module) {
        // --- Accueil (public, contenu différent si connecté) ------------------
        case 'accueil':
            require CTRL . '/accueil_controller.php';
            match ($action) {
                'index' => accueil_index(),
                default => afficher_erreur(404),
            };
            break;

        // --- Connexion des partenaires ---------------------------------------
        case 'auth':
            require CTRL . '/auth_controller.php';
            match ($action) {
                'login'     => auth_login(),
                'connexion' => auth_connexion(),
                'logout'    => auth_logout(),
                default     => afficher_erreur(404),
            };
            break;

        // --- Mes commandes (partenaire connecté) -------------------------------
        case 'commande':
            require CTRL . '/commande_controller.php';
            match ($action) {
                'index'  => commande_index(),
                'show'   => commande_show(),
                'create' => commande_create(),
                'store'  => commande_store(),    // POST
                default => afficher_erreur(404),
            };
            break;

        // --- Documents de mes commandes ---------------------------------------
        case 'document':
            require CTRL . '/document_controller.php';
            match ($action) {
                'store'    => document_store(),     // POST
                'download' => document_download(),
                default => afficher_erreur(404),
            };
            break;

        // --- Bon de retrait d'une de mes commandes ------------------------------
        case 'bon':
            require CTRL . '/bon_controller.php';
            match ($action) {
                'show'  => bon_show(),
                default => afficher_erreur(404),
            };
            break;

        // --- Modules à venir

        default:
            afficher_erreur(404, 'Cette page n\'existe pas.');
    }
} catch (Throwable $e) {
    error_log('[extranet] ' . $e::class . ' : ' . $e->getMessage() . ' dans ' . $e->getFile() . ':' . $e->getLine());

    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    afficher_erreur(500, APP_ENV === 'dev'
        ? $e::class . ' : ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'Une erreur est survenue. Réessayez plus tard.');
}
