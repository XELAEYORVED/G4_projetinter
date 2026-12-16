<?php
/**
 * L'Inventaire — Paramètres PROPRES AU SERVEUR (production).
 *
 * 1. Copier ce fichier en app/config/env.php (même dossier) dans CHAQUE copie du site et le remplir.
 * 2. Droits : sudo chown root:apache env.php && sudo chmod 640 env.php
 *    (lisible par Apache, modifiable seulement par root).
 *
 * env.php n'est JAMAIS versionné (.gitignore) : les mots de passe ne sont pas dans le code.
 * Toute clé absente garde la valeur par défaut de config.php.
 *
 * Une VM (SRV-LINUX), deux copies du site, deux comptes MariaDB (droits différents) :
 *   /var/www/intranet (10.20.30.20) : DB_USER = inventaire_intra
 *   /var/www/extranet (10.20.30.10) : DB_USER = inventaire_extra  (droits réduits, site ouvert aux partenaires)
 */

return [
    'APP_ENV'   => 'prod',
    'AUTH_MODE' => 'ldap',

    'DB_HOST' => 'localhost',            // MariaDB sur la même VM (socket local)
    'DB_PORT' => '3306',
    'DB_NAME' => 'inventaire',
    'DB_USER' => 'inventaire_intra',      // ou inventaire_extra dans /var/www/extranet
    'DB_PASS' => 'A_REMPLACER_mot_de_passe_long_et_aleatoire',

    // Contrôleur de domaine (intranet ET extranet : employés et représentants partenaires).
    // LDAPS : le certificat de l'AC doit être installé sur la VM.
    'LDAP_URI' => 'ldaps://srv-ad.inventaire.lan:636',
    'LDAP_OU_EXTERNES' => 'OU=_Externe,DC=inventaire,DC=lan',
];
