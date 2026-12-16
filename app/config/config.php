<?php
/**
 * L'Inventaire — Configuration de l'application (intranet + extranet).
 *
 * Ce fichier est HORS du DocumentRoot : il n'est jamais accessible par une URL.
 * Les valeurs par défaut sont celles du développement (MAMP).
 *
 * En production, chaque serveur (SRV-INTRA, SRV-EXTRA) a son propre app/config/env.php :
 * fichier NON versionné, créé à partir de env.exemple.php (mots de passe, adresse de SRV-DB…).
 * Ordre de priorité : env.php > variable d'environnement > valeur par défaut.
 */

declare(strict_types=1);

$configServeur = is_file(__DIR__ . '/env.php') ? require __DIR__ . '/env.php' : [];
$env = static function (string $cle, string $defaut) use ($configServeur): string {
    if (isset($configServeur[$cle])) {
        return (string) $configServeur[$cle];
    }
    $valeur = getenv($cle);

    return ($valeur === false || $valeur === '') ? $defaut : $valeur;
};

// ---------------------------------------------------------------------
// Environnement : 'dev' (MAMP) ou 'prod' (serveurs AlmaLinux)
// ---------------------------------------------------------------------
define('APP_ENV', $env('APP_ENV', 'dev'));
define('APP_NAME', 'L\'Inventaire');

date_default_timezone_set('Europe/Brussels');

// ---------------------------------------------------------------------
// Chemins (construits avec __DIR__ : identiques sur le Mac et sur Linux)
// ---------------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__, 2));                 // dossier du projet
define('APP_PATH', ROOT_PATH . '/app');
define('VIEW_PATH', APP_PATH . '/views');
define('LOG_PATH', ROOT_PATH . '/storage/logs');

// ---------------------------------------------------------------------
// Erreurs : affichées en dev, seulement journalisées en prod
// ---------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', APP_ENV === 'dev' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_PATH . '/php_errors.log');

// ---------------------------------------------------------------------
// Base de données (valeurs par défaut = MAMP ; en prod : SRV-DB 10.20.20.20)
// ---------------------------------------------------------------------
define('DB_HOST', $env('DB_HOST', '127.0.0.1'));
define('DB_PORT', (int) ($env('DB_PORT', '8889')));
define('DB_NAME', $env('DB_NAME', 'inventaire'));
define('DB_USER', $env('DB_USER', 'root'));
define('DB_PASS', $env('DB_PASS', 'root'));
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------------
// Authentification (intranet ET extranet)
//   'ldap'  : Active Directory inventaire.lan (production)
//   'local' : mots de passe hachés en base, compte_local et partenaire (développement)
// ---------------------------------------------------------------------
define('AUTH_MODE', $env('AUTH_MODE', 'local'));

// Paramètres Active Directory (domaine inventaire.lan).
// Les noms des groupes (→ rôle) et des OU (→ département) ne sont PAS ici : ce sont des données,
// colonnes role.groupe_ad et departement.ou_ad (database/seed.sql).
define('LDAP_URI', $env('LDAP_URI', 'ldaps://srv-ad.inventaire.lan:636'));
define('LDAP_BASE_DN', 'DC=inventaire,DC=lan');
define('LDAP_UPN_SUFFIX', '@inventaire.lan');             // bind avec login@inventaire.lan
define('LDAP_TIMEOUT', 5);                                // secondes

// Comptes externes (représentants des organisations partenaires) : OU et groupe dédiés.
// C'est la frontière intranet / extranet : un compte de cette OU ou de ce groupe est refusé
// sur l'intranet, et l'extranet n'accepte QUE les comptes de cette OU ET de ce groupe.
define('LDAP_OU_EXTERNES', $env('LDAP_OU_EXTERNES', 'OU=_Externe,DC=inventaire,DC=lan'));
define('LDAP_GROUPE_EXTERNES', 'GG_externe');

// ---------------------------------------------------------------------
// Sessions et sécurité
// ---------------------------------------------------------------------
define('SESSION_NAME_INTRANET', 'INVENTAIRE_INTRA');
define('SESSION_NAME_EXTRANET', 'INVENTAIRE_EXTRA');
define('SESSION_DUREE_INACTIVITE', 1800);                 // 30 min sans action → déconnexion
define('COOKIE_SECURE', APP_ENV === 'prod');              // HTTPS obligatoire en prod
define('LOGIN_MAX_TENTATIVES', 5);                        // échecs avant blocage
define('LOGIN_DUREE_BLOCAGE', 900);                       // 15 min

// ---------------------------------------------------------------------
// Documents : stockés en base (document.contenu, LONGBLOB), car l'intranet
// et l'extranet tournent sur deux serveurs différents.
// MySQL : max_allowed_packet ≥ 16M ; PHP : upload_max_filesize = 10M, post_max_size = 12M.
// ---------------------------------------------------------------------
define('UPLOAD_TAILLE_MAX', 10 * 1024 * 1024);           // 10 Mo
define('UPLOAD_TYPES_AUTORISES', [
    'pdf' => 'application/pdf',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
]);

// ---------------------------------------------------------------------
// Stock : alerte « stock bas » (réponse 12 du client)
// Une pièce est en alerte si ce qui reste libre ne permet plus de faire
// STOCK_ALERTE_BOITES boîtes d'un des jeux qui l'utilisent. Mesurer en boîtes
// (et pas en unités) marche pour toutes les pièces : 20 jetons, c'est peu ; 20 plateaux, beaucoup.
// ---------------------------------------------------------------------
define('STOCK_ALERTE_BOITES', 5);

// ---------------------------------------------------------------------
// Garde-fous : configuration incohérente = arrêt immédiat
// ---------------------------------------------------------------------
if (!in_array(APP_ENV, ['dev', 'prod'], true)) {
    exit('Configuration invalide : APP_ENV doit valoir "dev" ou "prod".');
}
if (!in_array(AUTH_MODE, ['ldap', 'local'], true)) {
    exit('Configuration invalide : AUTH_MODE doit valoir "ldap" ou "local".');
}
if (APP_ENV === 'prod' && AUTH_MODE !== 'ldap') {
    exit('Configuration invalide : le mode d\'authentification "local" est interdit en production.');
}

unset($configServeur, $env);
