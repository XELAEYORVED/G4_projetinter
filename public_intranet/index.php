<?php
/**
 * L'Inventaire — Point d'entrée UNIQUE de l'intranet (front controller).
 *
 * Toutes les pages passent par ce fichier : index.php?route=module.action&id=12
 * Le routage est un switch sur le module, puis un match sur l'action, qui appelle
 * la fonction module_action() du contrôleur correspondant.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/config/config.php';
require APP_PATH . '/helpers/session.php';
require APP_PATH . '/helpers/view.php';
require APP_PATH . '/helpers/csrf.php';
require APP_PATH . '/helpers/auth.php';
require APP_PATH . '/helpers/journal.php';
require APP_PATH . '/helpers/form.php';

// Chargement automatique des classes Modèle (seule couche en POO)
spl_autoload_register(static function (string $classe): void {
    $fichier = APP_PATH . "/models/$classe.php";
    if (preg_match('/^[A-Za-z]+$/', $classe) && is_file($fichier)) {
        require $fichier;
    }
});

const ESPACE = 'intranet';                           // utilisé par les vues partagées (gabarit simple, erreurs)
const CTRL = APP_PATH . '/controllers/intranet';

// En-têtes de sécurité envoyés avec chaque page
header('X-Frame-Options: DENY');                     // pas d'affichage dans une iframe (clickjacking)
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; "
     . "script-src 'self' https://cdn.jsdelivr.net; "
     . "style-src 'self' https://cdn.jsdelivr.net 'unsafe-inline'; "
     . "img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

session_demarrer(SESSION_NAME_INTRANET);

$route = $_GET['route'] ?? 'dashboard.index';
$route = is_string($route) ? $route : '';
[$module, $action] = array_pad(explode('.', $route, 2), 2, 'index');
$id = (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

// Seules ces routes sont accessibles sans être connecté
const ROUTES_PUBLIQUES = ['auth.login', 'auth.connexion'];

try {
    if (!in_array("$module.$action", ROUTES_PUBLIQUES, true)) {
        require_employe();
    }

    switch ($module) {
        // --- Connexion ---------------------------------------------------
        case 'auth':
            require CTRL . '/auth_controller.php';
            match ($action) {
                'login'     => auth_login(),        // GET  : formulaire
                'connexion' => auth_connexion(),    // POST : vérification
                'logout'    => auth_logout(),       // POST
                default     => afficher_erreur(404),
            };
            break;

        // --- Tableau de bord ---------------------------------------------
        case 'dashboard':
            require CTRL . '/dashboard_controller.php';
            match ($action) {
                'index' => dashboard_index(),
                default => afficher_erreur(404),
            };
            break;

        // --- Commandes ----------------------------------------------------
        case 'commande':
            require CTRL . '/commande_controller.php';
            match ($action) {
                'index'   => commande_index(),
                'show'    => commande_show(),
                'valider' => commande_valider(),   // POST
                'preparer' => commande_preparer(), // POST
                'controler' => commande_controler(), // POST
                'remettre' => commande_remettre(), // POST
                'annuler' => commande_annuler(),   // POST
                default => afficher_erreur(404),
            };
            break;

        // --- Stock des éléments ---------------------------------------------
        case 'element':
            require CTRL . '/element_controller.php';
            match ($action) {
                'index'    => element_index(),
                'show'     => element_show(),
                'entree'   => element_entree(),    // POST
                'corriger' => element_corriger(),  // POST
                default => afficher_erreur(404),
            };
            break;

        // --- Modèles de boîte (lecture seule) --------------------------------
        case 'modele':
            require CTRL . '/modele_controller.php';
            match ($action) {
                'index' => modele_index(),
                'show'  => modele_show(),
                default => afficher_erreur(404),
            };
            break;

        // --- Journal des actions (ADM, lecture seule) -------------------------
        case 'journal':
            require CTRL . '/journal_controller.php';
            match ($action) {
                'index' => journal_index(),
                default => afficher_erreur(404),
            };
            break;

        // --- Parc informatique (ADM, lecture seule) ---------------------------
        case 'materiel':
            require CTRL . '/materiel_controller.php';
            match ($action) {
                'index' => materiel_index(),
                default => afficher_erreur(404),
            };
            break;

        // --- Documents joints aux commandes ------------------------------------
        case 'document':
            require CTRL . '/document_controller.php';
            match ($action) {
                'store'      => document_store(),       // POST
                'download'   => document_download(),
                'visibilite' => document_visibilite(),  // POST
                'delete'     => document_delete(),      // POST
                default => afficher_erreur(404),
            };
            break;

        // --- Fiche de fabrication (interne) et bon de retrait -----------------
        case 'fiche':
            require CTRL . '/fiche_controller.php';
            match ($action) {
                'show'   => fiche_show(),
                'update' => fiche_update(),    // POST
                default => afficher_erreur(404),
            };
            break;

        case 'bon':
            require CTRL . '/bon_controller.php';
            match ($action) {
                'show'  => bon_show(),
                default => afficher_erreur(404),
            };
            break;

        // --- Modules à venir

        default:
            afficher_erreur(404, 'Cette page n\'existe pas (ou pas encore).');
    }
} catch (Throwable $e) {
    // Toute erreur imprévue : détail dans le journal, page générique à l'écran
    error_log('[intranet] ' . $e::class . ' : ' . $e->getMessage() . ' dans ' . $e->getFile() . ':' . $e->getLine());

    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    afficher_erreur(500, APP_ENV === 'dev'
        ? $e::class . ' : ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'Une erreur est survenue. Réessayez plus tard ou contactez le service informatique.');
}
