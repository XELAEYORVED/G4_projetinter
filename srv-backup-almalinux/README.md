# Serveur de sauvegarde — L'Inventaire

Ce paquet prépare le serveur de sauvegarde AlmaLinux de L'Inventaire, une
machine physique en **`10.20.20.40/24`**. Il sauvegarde **SRV-LINUX**
(`10.20.30.10`), le serveur AlmaLinux 10.3 qui héberge les deux sites AD.

## Principe

```text
        SRV-LINUX 10.20.30.10                     Serveur de sauvegarde 10.20.20.40
        +--------------------------+                +---------------------------------+
        | compte inventaire-backup |  SSH 22 (clé)  | timer quotidien 02:00            |
        | commande forcée sudo     | <------------- | inventaire-backup-pull          |
        | export base + fichiers   |   archive      | /srv/backups/inventaire          |
        +--------------------------+                | test restauration dimanche 04:00 |
                                                   +---------------------------------+
```

- Le serveur de sauvegarde **tire** les données : il initie la connexion SSH
  vers `10.20.30.10` (le switch bloque `10.20.30.20`, mais c'est la même VM).
- Sur SRV-LINUX, le compte dédié `inventaire-backup` ne peut exécuter qu'une
  commande, via une clé SSH et une commande forcée :
  `sudo -n /usr/local/sbin/inventaire-backup-export`.
- Le pare-feu du serveur de sauvegarde n'ouvre SSH que depuis PC-ADMIN
  **`10.20.10.50`**. Aucun autre port entrant n'est ouvert.
- Le réseau final n'a pas Internet : tous les paquets sont installés en
  phase 1, sur le réseau de l'école.

## Ce qui est sauvegardé

- la base MariaDB `inventaire` (documents joints `LONGBLOB` inclus) ;
- les deux copies réelles de l'application : `/var/www/intranet` et
  `/var/www/extranet`, chacune avec son `app/config/env.php` ;
- la configuration Apache, PHP, MariaDB, SSH, firewalld, chrony, auditd,
  journald, rsyslog, logrotate et NetworkManager ;
- les certificats et clés TLS, ainsi que le certificat de l'AC AD
  `/etc/pki/ca-trust/source/anchors/inventaire-ca.crt` ;
- les fichiers propres au compte de sauvegarde et, s'il existe, le fichier
  d'identifiants.

Les journaux applicatifs (`storage/logs`) ne sont pas archivés.

## Installation en deux phases

### Phase 1 — sur le réseau de l'école, avec Internet

```bash
cd /root/srv-backup-almalinux
bash prepare-backup-server.sh
```

La phase 1 installe tous les paquets nécessaires (OpenSSH, MariaDB, firewalld,
chrony, GnuPG, logrotate), crée la clé SSH, prépare `/srv/backups/inventaire`,
installe les services et les timers sans les activer, et désactive la veille.
Elle ne modifie ni le réseau, ni le pare-feu, ni l'heure finale.

Le script affiche la clé publique à copier sur SRV-LINUX.

### Phase 2 — après branchement sur le port 1/4

Depuis la console du serveur de sauvegarde :

```bash
cd /root/srv-backup-almalinux
bash finalize-backup-server-network.sh
```

Cette phase configure `10.20.20.40/24`, la passerelle `10.20.20.1`, le DNS
`10.20.20.10`, l'heure via `10.20.20.10`, le pare-feu (SSH uniquement depuis
`10.20.10.50`) et active les timers.

## Préparation de SRV-LINUX

Sur SRV-LINUX, le paquet peut être envoyé en entier ou dans une arborescence
minimale contenant :

```text
install-backup-source.sh
source/inventaire-backup-export.sh
inventaire-backup-public.key
```

Le script accepte `inventaire-backup-export.sh` dans `source/` ou à côté de
`install-backup-source.sh`. Copie la clé publique dans
`/root/inventaire-backup-public.key`, puis exécute en root :

```bash
cd /root/srv-backup-almalinux
BACKUP_IP=10.20.20.40 PUBKEY_FILE=/root/inventaire-backup-public.key \
  bash install-backup-source.sh
```

Le script vérifie `tar`, `gzip`, MariaDB et les restrictions SSH avant de
modifier le serveur, crée le compte `inventaire-backup`, installe la commande
d'export et la règle `sudoers`, autorise la clé et ajoute la règle firewalld
pour SSH depuis `10.20.20.40`. Il effectue ensuite un export de test.

> Ne pas relancer le paquet `srv-linux-almalinux` sur SRV-LINUX : le serveur
> réel est déjà installé. Ce script ne touche qu'à l'accès de sauvegarde.

## Documentation

- [docs/README.md](docs/README.md) — index de la documentation ;
- [docs/02-installation.md](docs/02-installation.md) — installation en deux phases ;
- [docs/03-restauration.md](docs/03-restauration.md) — test et récupération ;
- [docs/04-depannage.md](docs/04-depannage.md) — diagnostic ;
- [docs/05-partitionnement-serveur-sauvegarde.md](docs/05-partitionnement-serveur-sauvegarde.md) — partitionnement 30 Go.

## Limites

- Les archives ne sont pas chiffrées par défaut. GPG est recommandé pour les
  données personnelles ; il faut fournir une clé publique et adapter le test de
  restauration.
- Aucune copie hors site n'est possible sur ce réseau.
- Le disque de 30 Go est limité pour 30 jours d'archives : surveiller
  `/srv/backups`.
