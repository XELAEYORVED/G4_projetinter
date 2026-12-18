# 01 — Politique de sauvegarde

## 1. Périmètre

La sauvegarde couvre **SRV-LINUX**, le serveur AlmaLinux qui héberge les deux
sites et MariaDB :

| Élément | Détail |
|---|---|
| Base de données | base `inventaire` (MariaDB), dump SQL complet |
| Documents | table `document` (contenu `LONGBLOB`) **et** dossiers `storage/documents` des deux sites |
| Application | `/var/www/intranet` et `/var/www/extranet` (code, assets, `app/config/env.php` chacun) |
| Configuration web | `/etc/httpd/conf/httpd.conf`, `/etc/httpd/conf.d`, configuration PHP-FPM/TLS |
| Configuration base | `/etc/my.cnf.d` |
| Configuration système | SSH, firewalld, Fail2ban, auditd, journald, logrotate, sysctl, dnf-automatic |
| Identité et secrets | certificats, clés TLS, certificat de l'AC AD `/etc/pki/ca-trust/source/anchors/inventaire-ca.crt` |
| Remise en service | application, configurations, certificats et dump |

Les journaux applicatifs (`storage/logs`) ne sont pas inclus : ce sont des
journaux, pas des données à restaurer.

## 2. Fréquence

| Opération | Fréquence | Mécanisme |
|---|---|---|
| Sauvegarde complète | **tous les jours à 02:00** | timer `inventaire-backup.timer` (`Persistent=true`, délai aléatoire ≤ 15 min) |
| Sauvegarde manuelle | à la demande | `systemctl start inventaire-backup.service` |
| Test de restauration | **chaque dimanche à 04:00** | timer `inventaire-restore-test.timer` |
| Purge des archives | à chaque sauvegarde | suppression des archives de plus de **30 jours** |

`Persistent=true` signifie que si le serveur est éteint à 02:00, la sauvegarde
manquée est rattrapée au prochain démarrage.

## 3. Emplacement des copies

Toutes les copies sont stockées sur le serveur de sauvegarde
**`10.20.20.40`** :

```text
/srv/backups/inventaire/
├── inventaire-20261216-020003.tar.gz
├── inventaire-20261216-020003.tar.gz.sha256
├── inventaire-20261217-020004.tar.gz
└── ...
```

- Le dossier appartient à `root`, mode `700`.
- Les archives sont en mode `600`.
- Chaque archive possède une empreinte SHA-256 dans un fichier `.sha256`.
- Nommage : `inventaire-AAAAMMJJ-HHMMSS.tar.gz`.
- Il n'y a **pas** de copie persistante sur SRV-LINUX : l'archive est construite
  dans un dossier temporaire, envoyée au serveur de sauvegarde, puis le dossier
  temporaire est supprimé.

> La copie de sauvegarde est une copie logique (dump + fichiers), pas une image
> disque. Elle permet de remettre l'application et ses données en
> service sur une AlmaLinux réinstallée avec le paquet d'installation.

## 4. Contenu d'une archive

L'archive est un fichier `tar.gz` contenant :

| Élément | Emplacement dans l'archive |
|---|---|
| Dump MariaDB | `database.sql` |
| Métadonnées | `manifest.txt` (date, hôte, base, format) |
| Application et configuration | `var/www/intranet/...`, `var/www/extranet/...` |
| Configurations serveur | `etc/httpd/conf.d/...`, `etc/httpd/conf/httpd.conf`, `etc/php.ini`, `etc/php.d/...`, `etc/my.cnf.d/...`, etc. |
| Certificats et clés | `etc/pki/tls/...`, `etc/pki/ca-trust/...` |
| Identifiants | `root/inventaire-credentials.txt` s'il existe |
| Paquets présents sur le serveur | `root/srv-linux-almalinux/...` et `root/srv-backup-almalinux/...` s'ils existent |
| Configuration réseau | `etc/NetworkManager/system-connections/...`, `etc/hosts`, `etc/hostname` |
| Configuration pare-feu/SELinux | `etc/firewalld/...`, `etc/selinux/config` |

### Documents

Les documents déposés par les utilisateurs sont stockés dans la table
`document` (colonne `contenu` en `LONGBLOB`). Ils sont donc **inclus dans le dump
SQL**, qui est réalisé avec `--hex-blob` pour conserver les octets binaires.
Les dossiers `storage/documents` des deux sites sont également archivés, même
s'ils sont vides dans la version actuelle.

## 5. Rétention

- **30 jours** d'archives quotidiennes.
- La purge est effectuée automatiquement après chaque sauvegarde réussie.
- Pour conserver plus longtemps une sauvegarde (archivage mensuel, copie hors
  site), copier le `.tar.gz` ailleurs avant l'expiration. La copie hors site
  n'est pas automatisée.
- La taille nécessaire dépend des documents en base. Prévoir plusieurs Go
  libres sur `/srv/backups`.

## 6. Cible de test et restauration

Le test automatique du dimanche restaure la **dernière archive** dans :

- une base MariaDB locale de test : `inventaire_restauration_test` ;
- un dossier temporaire `/var/tmp/inventaire-restore-test.XXXXXX`.

Il vérifie l'empreinte SHA-256, extrait l'archive, importe `database.sql`,
contrôle la présence des tables attendues et de données (employés, éléments),
puis **supprime** la base de test et le dossier temporaire. La production
n'est jamais modifiée par ce test.

La procédure de récupération complète sur un serveur de test ou de remplacement
est décrite dans [03-restauration.md](03-restauration.md).

## 7. Sécurité

- Le serveur de sauvegarde se connecte avec une **clé SSH dédiée**, sans phrase
  de passe, conservée en root (`/root/.ssh/inventaire-backup_ed25519`, mode 600).
- Le serveur de sauvegarde n'accepte SSH que depuis PC-ADMIN
  `10.20.10.50` ; son pare-feu n'ouvre aucun autre port entrant.
- Sur SRV-LINUX, la clé publique est limitée par :
  - `from="10.20.20.40"` : seule l'adresse du serveur de sauvegarde peut
    l'utiliser ;
  - `restrict` : pas de tunnel, pas de redirection, pas de terminal ;
  - `command="..."` : seule la commande d'export est exécutée, quelle que soit la
    commande demandée par le client.
- La commande d'export est la seule autorisée par `sudoers` pour le compte
  `inventaire-backup`.
- Le compte `inventaire-backup` a un mot de passe verrouillé.
- Firewalld sur SRV-LINUX autorise SSH depuis `10.20.20.40`.
- Les archives contiennent des secrets (dump, clés TLS, `env.php`,
  identifiants) : elles sont en `root:root` et le dossier est en `700`. L'accès
  au serveur de sauvegarde doit être restreint.
- Le chiffrement des archives n'est pas activé par ce paquet. GPG est recommandé
  pour les données personnelles ; il faut fournir une clé publique et adapter le
  test de restauration.

## 8. Limites

- Le serveur de sauvegarde et SRV-LINUX sont dans deux sous-réseaux différents
  (`10.20.20.0/24` et `10.20.30.0/24`) : le routage inter-VLAN et une passerelle
  sur chaque machine sont nécessaires.
- Si SRV-LINUX est compromise, un attaquant peut lire les données pendant la
  fenêtre de sauvegarde ; le modèle pull limite la possibilité de supprimer les
  copies depuis SRV-LINUX.
- La sauvegarde ne contient pas les comptes Linux (`/etc/passwd`, `/etc/shadow`),
  ni les paquets installés. La remise en service suppose une AlmaLinux de base
  avec Apache, PHP-FPM et MariaDB, puis les fichiers restaurés.
- La copie hors site n'est pas automatique.
- Aucune copie hors site n'est possible sur ce réseau ; c'est une limite à
  mentionner dans l'audit.
