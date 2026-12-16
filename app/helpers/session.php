<?php
/**
 * L'Inventaire — Démarrage sécurisé de la session.
 */

declare(strict_types=1);

/**
 * Démarre la session avec des cookies sécurisés et une déconnexion
 * automatique après SESSION_DUREE_INACTIVITE secondes sans action.
 */
function session_demarrer(string $nom): void
{
    ini_set('session.use_strict_mode', '1');      // refuse un identifiant de session inventé
    ini_set('session.use_only_cookies', '1');     // jamais d'identifiant dans l'URL

    session_name($nom);
    session_set_cookie_params([
        'lifetime' => 0,                // cookie supprimé à la fermeture du navigateur
        'path'     => '/',
        'secure'   => COOKIE_SECURE,    // HTTPS uniquement en production
        'httponly' => true,             // inaccessible au JavaScript (vol par XSS)
        'samesite' => 'Strict',         // non envoyé depuis un autre site (CSRF)
    ]);
    session_start();

    $maintenant = time();
    $derniere = $_SESSION['derniere_activite'] ?? $maintenant;

    if ($maintenant - $derniere > SESSION_DUREE_INACTIVITE) {
        $etaitConnecte = isset($_SESSION['employe']) || isset($_SESSION['partenaire']);
        session_unset();
        session_regenerate_id(true);
        if ($etaitConnecte) {
            $_SESSION['flash'][] = ['type' => 'warning', 'message' => 'Session expirée après une période d\'inactivité. Veuillez vous reconnecter.'];
        }
    }

    $_SESSION['derniere_activite'] = $maintenant;
}

/** Vide la session et supprime son cookie. */
function session_detruire(): void
{
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $p['path'],
        'secure'   => $p['secure'],
        'httponly' => $p['httponly'],
        'samesite' => $p['samesite'],
    ]);
    session_destroy();
}
