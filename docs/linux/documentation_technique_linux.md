# Documentation technique : serveurs Linux

Auteur : Nicolas Nauts, groupe 4.

Relevé du 18 décembre 2026 au matin, en SSH depuis PC-ADMIN (`10.20.10.50`), avec des comptes sans `sudo`. Ce qui demande root (pare-feu, configuration SSH, sudoers) n'a pas pu être lu. Les commandes pour le vérifier sont en fin de document.

Documents liés :
- [cahier de bord de ServerWeb](cahier_de_bord_serverweb.md) et [de srv-backup](cahier_de_bord_srv_backup.md) ;
- [installation de l'application](../installation-serveur.md) ;
- [plan d'adressage](../switch/plan_adressage.md) ;
- sauvegarde et restauration : `srv-backup-almalinux/` sur la branche `srv_backup` (Tom).

## 1. Vue d'ensemble

| | ServerWeb (SRV-LINUX) | srv-backup (SRV-BACKUP) |
|---|---|---|
| Rôle | Intranet, extranet, base MariaDB | Sauvegarde de ServerWeb |
| Système | AlmaLinux 10.3, VM Hyper-V | AlmaLinux 10.3, VM Hyper-V |
| Port du switch, VLAN | 1/2, VLAN 30 (DMZ) | 1/4, VLAN 20 (serveurs) |
| Adresses | `10.20.30.10` (extranet), `10.20.30.20` (intranet), sur `eth0` | `10.20.20.40` |
| Passerelle, DNS | `10.20.30.1`, `10.20.20.10` | `10.20.20.1`, `10.20.20.10` |
| Nom d'hôte | `ServerWeb` | aucun (`localhost.localdomain`) |
| SELinux | Enforcing | Enforcing |
| Compte d'administration | `admin-linux` (clé SSH de PC-ADMIN) | `admin` (clé SSH de PC-ADMIN) |

## 2. ServerWeb

### Services

Actifs et lancés au démarrage : `httpd` (Apache 2.4.63), `php-fpm` (PHP 8.4.28, dépôt Remi), `mariadb` (10.11.19), `firewalld`, `sshd`, `chronyd`. Sont aussi actifs : `auditd`, `fail2ban` et `rsyslog`.

| Port à l'écoute | Service | Remarque |
|---|---|---|
| 443 | Apache, HTTPS | Un VirtualHost par adresse |
| 80 | Apache, HTTP | Répond `403` : aucun site en HTTP |
| 22 | SSH | Par clé seulement, groupe `wheel` seulement, `root` refusé, fail2ban actif. Filtré par le switch : seuls PC-ADMIN et srv-backup y accèdent depuis les autres VLAN |
| 3306 | MariaDB | `127.0.0.1` seulement (`bind-address`) |

Modules PHP utiles à l'application : `ldap`, `pdo_mysql`, `mysqlnd`, `mbstring`, `fileinfo`, `openssl`. SELinux autorise Apache à ouvrir des connexions réseau et vers la base (`httpd_can_network_connect` et `httpd_can_network_connect_db` à `on`), ce dont LDAPS a besoin.

### Sites web (`/etc/httpd/conf.d/inventaire.conf`)

| Adresse | Nom | Dossier publié | Certificat |
|---|---|---|---|
| `10.20.30.20:443` | `intranet.inventaire.lan` | `/var/www/intranet/public_intranet` | `localhost.crt`, certificat de test |
| `10.20.30.10:443` | `extranet.inventaire.lan` | `/var/www/extranet/public_extranet` | `extranet.crt` (`CN=inventaire.lan`, valide jusqu'au 14/12/2027) |

- `Options -Indexes` : le contenu des dossiers ne s'affiche pas.
- Chaque site a ses propres journaux : `/var/log/httpd/intranet_*.log` et `extranet_*.log`. Les erreurs PHP sont dans `/var/log/php-fpm/www-error.log`.
- Le code est copié deux fois, une par site (`/var/www/intranet` et `/var/www/extranet`, propriétaire `root:apache`, mode `750`). Chaque copie a son `app/config/env.php`, avec son propre compte SQL : `inventaire_intra` ou `inventaire_extra`.
- Le certificat de l'autorité de l'AD est installé dans `/etc/pki/ca-trust/source/anchors/inventaire-ca.crt`, pour LDAPS.
- Test du 18/12 : l'extranet répond `200`. L'intranet répond `302`, vers sa page de connexion.

### Disques

| Volume | Taille | Monté sur |
|---|---|---|
| `almalinux-root` | 10 Go | `/` |
| `almalinux-var` | 2 Go | `/var`, dont la base dans `/var/lib/mysql` |
| `almalinux-home` | 4,5 Go | `/home` |
| `almalinux-lv_inventaire` | 2 Go | `/var/www` |
| `almalinux-lv_mysql` | 7 Go | **non monté** |
| `almalinux-lv_tmp` | 1 Go | **non monté** |

### Comptes

| Compte | Usage | Groupe `wheel` (droit `sudo`) |
|---|---|---|
| `admin-linux` | Administration depuis PC-ADMIN | Oui |
| `adminweb` | Administration depuis l'hôte Hyper-V (`10.20.30.50`) | Oui |
| `inventaire-backup` | Connexion de srv-backup. Clé limitée à `10.20.20.40` (`from=`), sans shell (`restrict`), avec une seule commande imposée (`command=`). `sudo` sans mot de passe seulement pour `/usr/local/sbin/inventaire-backup-export` (`/etc/sudoers.d/inventaire-backup`) | Oui, car `AllowGroups wheel` l'exige pour se connecter en SSH |

## 3. srv-backup

- **Sauvegarde :** le timer `inventaire-backup.timer` lance `inventaire-backup-pull` tous les jours à 2 h. Si la machine était éteinte, la sauvegarde est rattrapée au démarrage. Le script se connecte en SSH à `inventaire-backup@10.20.30.10` avec une clé. ServerWeb crée alors le dump de la base et l'archive, puis les envoie.
- **Copies :** dans `/srv/backups/inventaire/`, sur un volume séparé de 9 Go, avec une empreinte SHA-256 par archive. Les archives de plus de 30 jours sont supprimées (politique de Tom).
- **Dernière sauvegarde vérifiée :** le 18/12 à 8 h 54, `inventaire-20261218-085408.tar.gz` (1,2 Mo, 27 chemins).
- **Sauvegardes présentes le 18/12 :** trois archives, du 17/12 à 8 h 51 (757 Ko), du 17/12 à 14 h 28 (1,2 Mo) et du 18/12 à 8 h 54 (1,2 Mo).
- **Test de restauration :** le timer `inventaire-restore-test.timer` tourne le dimanche à 4 h, dans une base MariaDB locale. Il n'a jamais tourné : aucun dimanche n'est passé depuis l'installation du 16/12. Pour le rapport, il faut le lancer une fois à la main, en root : `systemctl start inventaire-restore-test.service`, puis `journalctl -u inventaire-restore-test.service`.
- **Disques :** volumes séparés pour `/`, `/var`, `/var/lib/mysql`, `/home`, `/tmp` et `/srv/backups`.
- **Veille :** `sleep`, `suspend` et `hibernate` sont masqués, donc la machine ne se met pas en veille.

## 4. Flux autorisés par le switch

| Source | Destination | Ports |
|---|---|---|
| Postes (VLAN 40, 50, 60) | `10.20.30.20` | TCP 443 |
| Partenaires (VLAN 80) | `10.20.30.10` | TCP 443 |
| ServerWeb | SRV-AD | DNS 53, NTP 123, LDAPS 636 |
| srv-backup | `10.20.30.10` | TCP 22 |
| srv-backup | SRV-AD | DNS 53, NTP 123 |
| PC-ADMIN | tout | tous |

Tout le reste est bloqué entre les VLAN. Le détail des règles est dans `docs/switch/config_switch.md`.

## 5. Points d'attention

Ils sont classés du plus important au moins important. Aucun n'a été corrigé : ce document les décrit seulement.

| # | Serveur | Constat | Risque | Correction proposée |
|---|---|---|---|---|
| 1 | Les deux | Heure non synchronisée. ServerWeb interroge `2.almalinux.pool.ntp.org`, injoignable sans Internet. srv-backup interroge SRV-AD, qui ne répond pas. | Avec plus de 5 minutes d'écart, l'AD refuse Kerberos, et les journaux ne concordent plus. | Sur SRV-AD, activer le serveur NTP de Windows (`w32tm`). Sur ServerWeb, mettre `server 10.20.20.10 iburst` dans `/etc/chrony.conf`. |
| 2 | srv-backup | Aucun test de restauration enregistré | Exigé dans le rapport du 4 janvier, et une sauvegarde jamais restaurée n'est pas prouvée | Lancer `inventaire-restore-test.service` et garder le résultat |
| 3 | ServerWeb | `inventaire-backup` est dans `wheel`, seulement pour passer `AllowGroups wheel` du SSH. Risque faible : sa clé ne donne aucun shell et ne vient que de srv-backup | Le groupe donne aussi le droit `sudo` complet, utilisable si le compte reçoit un jour un mot de passe | Créer un groupe `sauvegarde`, mettre `AllowGroups wheel sauvegarde` dans `sshd_config`, puis `gpasswd -d inventaire-backup wheel`. Tester ensuite une sauvegarde |
| 4 | srv-backup | Pare-feu : `ssh` ouvert à tout le réseau (la règle réservée à `10.20.10.50` ne sert à rien), `cockpit` ouvert. SSH par mot de passe autorisé, et `root` par clé | Les copies de sauvegarde sont accessibles à toute machine qui atteint le VLAN 20, par mot de passe | `firewall-cmd --permanent --remove-service=ssh --remove-service=cockpit`, puis `--reload` (la règle pour `10.20.10.50` reste). `PasswordAuthentication no` et `PermitRootLogin no` |
| 4 bis | srv-backup | MariaDB écoute sur `0.0.0.0:3306`. Le pare-feu le bloque | Base de test joignable si le pare-feu change | `bind-address=127.0.0.1` dans `/etc/my.cnf.d/` |
| 4 ter | srv-backup | Journal système non conservé (pas de `/var/log/journal`) | Les traces des sauvegardes et des incidents disparaissent au redémarrage | `mkdir -p /var/log/journal && systemctl restart systemd-journald` |
| 5 | ServerWeb | Pare-feu : `http`, `https` et `ssh` ouverts à toute adresse (la règle pour `10.20.20.40` ne sert donc à rien) | Faible : le switch filtre déjà, et SSH n'accepte que les clés du groupe `wheel`. Seul le réseau DMZ (l'hôte Hyper-V) passe sans filtre | Retirer `http` (le port 80 ne sert à rien), réserver `ssh` à `10.20.10.50`, `10.20.20.40` et `10.20.30.50` par des règles riches |
| 6 | ServerWeb | L'intranet utilise le certificat de test `localhost.crt` | Avertissement du navigateur, nom incorrect | Certificat signé par l'AC de l'AD pour `intranet.inventaire.lan` |
| 7 | ServerWeb | `lv_mysql` (7 Go) n'est pas monté : la base est dans `/var` (2 Go) | `/var` plein, et donc base et journaux arrêtés | Monter `lv_mysql` sur `/var/lib/mysql`, avec arrêt de MariaDB et copie des données |
| 8 | srv-backup | Pas de nom d'hôte | Journaux et diagnostic moins clairs | `hostnamectl set-hostname srv-backup` |
| 9 | Les deux | Les deux serveurs sont des VM Hyper-V | Si elles sont sur le même PC, une panne de ce PC emporte le serveur et ses sauvegardes | Mettre srv-backup sur un autre PC que ServerWeb |
| 10 | ServerWeb | PHP 8.4, alors que l'application est testée en 8.3 | Comportement non testé | Faire un parcours complet des deux sites |

## 6. Vérifications en root

Faites le 18/12 par Nicolas, sur les deux serveurs. Les résultats sont dans les cahiers de bord (ServerWeb, entrée 15 ; srv-backup, entrée 6). Les commandes, pour les refaire :

Elles ne sont pas faites, faute de droit `sudo`. Sur chaque serveur, après `sudo -i` :

```
firewall-cmd --list-all
sshd -T | grep -Ei '^(permitrootlogin|passwordauthentication|port) '
ls -l /etc/sudoers.d/ && cat /etc/sudoers.d/*
```

Sur ServerWeb uniquement :

```
grep -E "APP_ENV|AUTH_MODE|DB_HOST|DB_USER" /var/www/*/app/config/env.php
```

La dernière commande n'affiche pas les mots de passe.

Sur srv-backup uniquement :

```
ls -l /srv/backups/inventaire/
```
