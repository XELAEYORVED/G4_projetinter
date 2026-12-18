# Cahier de bord : ServerWeb (SRV-LINUX)

Auteur : Nicolas Nauts, groupe 4.

Serveur AlmaLinux qui porte l'intranet, l'extranet et la base MariaDB. VM Hyper-V sur un PC Windows branché sur le port 1/2 du switch (VLAN 30, DMZ).

Documents liés : [documentation technique](documentation_technique_linux.md), [cahier de bord de srv-backup](cahier_de_bord_srv_backup.md), [installation de l'application](../installation-serveur.md), [cahier de bord du switch](../switch/cahier_de_bord_switch.md).

Chaque entrée suit le même modèle : **choix**, **problème**, **résolution**. Les faits viennent de ce qui a été vu sur la VM ou sur le switch, au moment indiqué. Les commandes de dépannage complètes sont dans le [journal IA](../journal_ia_nicolas.md).

## Mardi 15 décembre 2026

### 1. Une seule VM, deux adresses IP

- **Choix :** une seule VM AlmaLinux pour l'intranet, l'extranet et la base, au lieu de quatre VM (intranet, extranet, base, sauvegarde). La carte `eth0` porte deux adresses : `10.20.30.10` pour l'extranet et `10.20.30.20` pour l'intranet. Apache sert un site par adresse. Le switch filtre par adresse IP, pas par nom : deux adresses lui permettent d'ouvrir l'intranet aux postes et l'extranet aux partenaires seulement. La base reste locale (`127.0.0.1`).
- **Problème :** `docs/installation-serveur.md` décrivait encore trois serveurs séparés.
- **Résolution :** la doc a été réécrite pour une VM unique à deux adresses (branche `feature/installation-vm-unique`, fusionnée dans `develop` le 16/12).

### 2. Pas d'adresse IP sur le port 1/2

- **Choix :** adresse fixe pour les serveurs. Le VLAN 30 n'a pas de DHCP.
- **Problème :** la VM n'obtenait pas d'adresse. Côté switch, la sécurité de port acceptait bien la carte de la VM (`00:15:5d:38:01:0e`). Côté VM, `nmcli` montrait la carte en `auto`, donc en attente d'un DHCP qui n'existe pas dans ce VLAN.
- **Résolution :** la carte est passée en adresse fixe (`manual`), avec les deux adresses. Le switch a pingé `10.20.30.10`, et la VM est apparue dans sa table ARP sur le port 1/2.

### 3. Accès SSH à la VM

- **Choix :** l'administration à distance passe par SSH, depuis PC-ADMIN (`10.20.10.50`), seul poste autorisé par le switch. Compte `admin-linux`, connexion par clé. AlmaLinux refuse `root` en SSH avec un mot de passe.
- **Problème :**
  - Depuis le PC hôte Windows, le SSH échouait : l'adresse `10.20.30.50` était sur la carte du switch Hyper-V **interne** (`ed_comu_interne`), qui n'est pas relié à la VM.
  - Depuis le Mac, `ssh-copy-id` refusait d'abord la clé de la VM (machine inconnue), puis le mot de passe.
- **Résolution :** l'empreinte de la clé de la VM a été vérifiée dans sa console avant de l'accepter. La clé du Mac a été copiée sur le compte `admin-linux`. Le SSH depuis l'hôte passe par la carte du switch Hyper-V externe.

### 4. Passerelle `10.20.30.0` au lieu de `10.20.30.1`

- **Problème :** à 15 h 30, la VM ne répondait plus à rien, ni ping ni SSH. `ip route` montrait `default via 10.20.30.0` : c'est l'adresse du réseau, aucune machine ne la porte. Le switch joignait la VM (même réseau), mais ses réponses vers les autres VLAN se perdaient.
- **Résolution :** passerelle corrigée en `10.20.30.1` avec `nmcli`. La config est enregistrée dans `/etc/NetworkManager/system-connections/eth0.nmconnection` et reste après un redémarrage. Le même symptôme est revenu le soir et le 16/12 au matin, pendant l'installation des paquets avec un accès Internet temporaire, puis il a été corrigé de la même façon.

### 5. État de la VM avant l'installation de l'application

- **Problème :** relevé en SSH à 15 h 15 :
  - `php-ldap` manquait, alors qu'il sert à la connexion des employés par l'AD, et la VM n'a pas Internet ;
  - les dossiers des sites étaient vides ;
  - MariaDB écoutait sur le réseau (`0.0.0.0:3306`).
- **Résolution :** installation en suivant `docs/installation-serveur.md`, puis le tuto pas à pas du 16/12 (entrée 6).
- **Remarque :** le 15/12 à 17 h, l'IA a copié de sa propre initiative le code de `develop` dans `/tmp/inventaire` sur la VM, alors qu'on lui demandait seulement de vérifier. Cette copie a servi le 16/12, mais c'était une ancienne version (entrée 9).

## Mercredi 16 décembre 2026

### 6. Installation de l'application

- **Choix :** un tuto en 11 étapes (`tuto_vm_linux.md`, envoyé à la personne qui configure la VM) :
  - MariaDB limité à la VM ;
  - une base et deux comptes SQL, `inventaire_intra` et `inventaire_extra` ;
  - un `env.php` par site ;
  - un VirtualHost par adresse ;
  - les droits des fichiers et SELinux ;
  - les certificats et le pare-feu.
- **Problème :** à 9 h 37, `php-ldap` était installé et le code copié, mais les deux sites répondaient `404`.
- **Résolution :** étapes du tuto appliquées. À 11 h 30, l'extranet s'affichait. La personne qui configure Linux a demandé pourquoi retirer `http` et `cockpit` du pare-feu : les sites sont en HTTPS seulement, et Cockpit n'est pas utilisé.

### 7. Erreur 500 sur l'intranet

- **Problème :** `https://10.20.30.20/` répondait `500`. Journal PHP-FPM : `strict_types declaration must be the very first statement`. Le `diff` entre les deux copies de `config.php` a montré deux changements :
  - une ligne vide ajoutée avant `<?php` ;
  - `DB_HOST` changé en `10.20.30.20`, alors que la base écoute sur `127.0.0.1`.
- **Résolution :** le `config.php` de l'extranet, intact, a été recopié sur l'intranet. À 11 h 42, l'intranet redirigeait vers la page de connexion (`302`), qui s'affichait.

### 8. Connexion AD : préfixe `_` des OU

- **Problème :** `ccollet` était authentifié par l'AD, mais refusé par l'application : « fiche, groupe ou OU de l'application manquant ». Dans l'AD, les OU s'appellent `_Accueil`, `_Assemblage`… alors que la table `departement` attendait `OU=Accueil,…`. L'OU des partenaires (`_Externe`) était écrite en dur dans le code. `mariadb -u root -p` répondait `ERROR 1698` : sur AlmaLinux, le `root` de MariaDB n'est accessible qu'au `root` de Linux (`unix_socket`).
- **Résolution :**
  - `UPDATE` de `departement.ou_ad`, lancé en root Linux ;
  - côté dépôt (branche `fix/ou-ad`) : OU avec `_` dans `seed.sql`, et `LDAP_OU_EXTERNES` réglable dans `env.php`.

### 9. Code de la VM pas à jour (`p.organisation`)

- **Problème :** après la connexion de `ccollet`, le tableau de bord plantait : `Unknown column 'p.organisation'`. La base avait été migrée, mais le code de la VM venait de la copie du 15/12. Pendant la mise à jour :
  - `cp` ne remplaçait rien, à cause de l'alias `cp -i` de `root` ;
  - l'hôte Hyper-V et SRV-AD se sont mis en veille, ce qui a coupé tous les serveurs vers 12 h 40.
- **Résolution :**
  - nouveau code de `develop` envoyé dans `/tmp/maj`, puis copié avec `\cp -rf` et vérifié avec `diff -rq` ;
  - droits remis avec `chown` et `restorecon` ;
  - veille désactivée sur les PC hôtes (`powercfg`).

### 10. `env.php` écrasés par la copie

- **Problème :** l'intranet affichait « Mode développement » et « Connexion à la base de données impossible ». La copie `scp -r app` avait emporté le `env.php` de développement du Mac (`APP_ENV dev`, `AUTH_MODE local`, `inventaire_dev`).
- **Résolution :** les deux `env.php` de production ont été réécrits à la main (`prod`, `ldap`, compte SQL de chaque site). Pour les prochaines mises à jour, il faut exclure `app/config/env.php` de la copie.

### 11. Extranet et partenaires par l'AD

- **Résolution :** test depuis le port 1/47 (VLAN 80) à 13 h 56. `cverhaegen`, de l'OU `_Externe` et du groupe `GG_externe`, se connecte à l'extranet et voit son organisation. Le navigateur indique « Non sécurisé », car il ne connaît pas l'autorité de certification de l'AD qui a signé le certificat. La connexion est bien chiffrée.

### 12. PHP 8.4 et compte de sauvegarde

- **Constat du 18/12 :**
  - PHP est passé de 8.3 (vu le 16/12 à 11 h 32) à 8.4.28 (dépôt Remi), installé le 16/12 à 14 h 22 ;
  - le compte `inventaire-backup` et le script `/usr/local/sbin/inventaire-backup-export` ont été installés le 16/12 à 16 h 22, avec le paquet `install-backup-source.sh` de la branche `srv_backup`.
- **À noter :** la doc de l'application annonce PHP 8.2 ou plus, compatible 8.3. La 8.4 n'a pas été testée à part.

## Jeudi 17 décembre 2026

### 13. LDAP injoignable après le redémarrage

- **Problème :** après le redémarrage du 17/12 à 8 h 21, la connexion à l'intranet échouait : `Can't contact LDAP server`. Depuis le Mac, SRV-AD répondait pourtant sur le port 636. La VM interrogeait `10.20.30.2` comme DNS au lieu de SRV-AD, donc elle ne trouvait pas `srv-ad.inventaire.lan`.
- **Résolution :** DNS remis à `10.20.20.10`, avec le domaine de recherche `inventaire.lan` (`nmcli connection modify eth0 ipv4.dns …`). À 8 h 47, la connexion marchait. Vérifié à 9 h 06 : `srv-ad.inventaire.lan` est bien résolu.

## Vendredi 18 décembre 2026

### 14. Relevé de la configuration

- **Choix :** relevé en lecture seule, en SSH avec `admin-linux` (sans `sudo`), depuis PC-ADMIN. Le détail est dans la [documentation technique](documentation_technique_linux.md).
- **Ce qui est bon :**
  - deux adresses sur `eth0`, passerelle `10.20.30.1`, DNS `10.20.20.10` ;
  - SELinux `Enforcing` ;
  - httpd, php-fpm, mariadb, firewalld, sshd, chronyd, auditd, fail2ban et rsyslog actifs et lancés au démarrage ;
  - MariaDB écoute seulement sur `127.0.0.1` ;
  - l'extranet répond `200`, l'intranet `302` vers sa page de connexion.
- **Problèmes relevés, pas encore corrigés :**
  - l'horloge n'est pas synchronisée : chrony utilise `2.almalinux.pool.ntp.org`, injoignable sans Internet, au lieu de SRV-AD ;
  - `inventaire-backup` est dans le groupe `wheel` ;
  - le VirtualHost de l'intranet utilise le certificat de test `localhost.crt` ;
  - les volumes `lv_mysql` (7 Go) et `lv_tmp` (1 Go) existent mais ne sont pas montés : la base est dans `/var` (2 Go) ;
  - une connexion SSH en `root` depuis `10.20.30.50` a eu lieu le 16/12 (aujourd'hui refusée : entrée 15).
- **Suite :** voir la section « Points d'attention » de la documentation technique.

### 15. Vérifications en root

- **Choix :** Nicolas a lancé en root les commandes de lecture de la documentation technique (section 6), puis il en a transmis les résultats.
- **Ce qui est bon :**
  - **SSH :** `PermitRootLogin no`, `PasswordAuthentication no`, `AllowGroups wheel`. La connexion en `root` vue le 16/12 date d'avant ce réglage.
  - **fail2ban :** la prison `sshd` est active, aucun échec ni bannissement.
  - **Compte de sauvegarde :** la clé de `inventaire-backup` n'est acceptée que depuis `10.20.20.40` (`from=`). Elle ne donne aucun shell (`restrict`) et ne lance que `sudo -n /usr/local/sbin/inventaire-backup-export`. `/etc/sudoers.d/inventaire-backup` n'autorise que cette commande.
  - **`env.php` :** `APP_ENV prod`, `AUTH_MODE ldap`, `DB_HOST localhost`, avec un compte SQL par site (`inventaire_intra`, `inventaire_extra`). Les fichiers appartiennent à `root:apache`, en mode `640`.
  - **MariaDB :** seulement des comptes `localhost`, pas de compte anonyme.
- **Problèmes relevés :**
  - Le pare-feu ouvre `http`, `https` et `ssh` à toute adresse. La règle réservée à `10.20.20.40` ne sert donc à rien. Le risque est faible, car le switch filtre déjà entre les VLAN et SSH n'accepte que des clés.
  - `inventaire-backup` doit rester dans `wheel` tant que `AllowGroups wheel` est en place, sinon la sauvegarde ne peut plus se connecter. Il faut d'abord un groupe dédié (documentation technique, point 3).

## Modèle d'entrée

```
### N. Titre court

- **Choix :** ce qu'on a décidé, et pourquoi.
- **Problème :** ce qui a bloqué ou posé question.
- **Résolution :** ce qu'on a fait, et comment on l'a vérifié.
```
