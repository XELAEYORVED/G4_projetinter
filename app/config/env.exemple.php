<?php
/**
 * L'Inventaire — Paramètres PROPRES AU SERVEUR (production).
 *
 * 1. Copier ce fichier en app/config/env.php (même dossier) sur CHAQUE serveur web et le remplir.
 * 2. Droits : sudo chown root:apache env.php && sudo chmod 640 env.php
 *    (lisible par Apache, modifiable seulement par root).
 *
 * env.php n'est JAMAIS versionné (.gitignore) : les mots de passe ne sont pas dans le code.
 * Toute clé absente garde la valeur par défaut de config.php.
 *
 * Deux serveurs, deux comptes MySQL (droits différents) :
 *   SRV-INTRA (10.20.20.30) : DB_USER = inventaire_intra
 *   SRV-EXTRA (10.20.30.10) : DB_USER = inventaire_extra  (droits réduits, serveur en DMZ)
 */

return [
    'APP_ENV'   => 'prod',
    'AUTH_MODE' => 'ldap',

    'DB_HOST' => '10.20.20.20',          // SRV-DB
    'DB_PORT' => '3306',
    'DB_NAME' => 'inventaire',
    'DB_USER' => 'inventaire_intra',      // ou inventaire_extra sur SRV-EXTRA
    'DB_PASS' => 'A_REMPLACER_mot_de_passe_long_et_aleatoire',

    // Contrôleur de domaine (SRV-INTRA et SRV-EXTRA). LDAPS : le certificat de l'AC doit être installé.
    // SRV-EXTRA est en DMZ : le pare-feu n'ouvre que SRV-EXTRA → SRV-AD en TCP 636.
    'LDAP_URI' => 'ldaps://srv-ad.inventaire.lan:636',
];
