# 05 — Partitionnement du serveur de sauvegarde (30 Go)

Le serveur de sauvegarde est une machine physique AlmaLinux avec un disque de
**30 Go**. Le plan ci-dessous réserve l'essentiel de l'espace aux archives,
tout en séparant la base de test locale et les fichiers temporaires.

| Volume | Type | Taille | Point de montage | Options |
|---|---|---:|---|---|
| `/boot/efi` | vfat, hors LVM | 600 Mio | `/boot/efi` | par défaut |
| `/boot` | ext4, hors LVM | 1 Gio | `/boot` | par défaut |
| swap | LVM | 2 Gio | swap | — |
| racine | LVM XFS | 8 Gio | `/` | par défaut |
| var | LVM XFS | 1 Gio | `/var` | `nosuid,nodev` |
| base de test | LVM XFS | 3 Gio | `/var/lib/mysql` | `noexec,nosuid,nodev` |
| archives | LVM XFS | 9 Gio | `/srv/backups` | `noexec,nosuid,nodev` |
| home | LVM ext4 | 1 Gio | `/home` | `nosuid,nodev` |
| temp | LVM XFS | 1 Gio | `/tmp` | `noexec,nosuid,nodev` |

Total : environ 26,6 Gio, ce qui laisse de la marge sur un disque de 30 Go.

## Points importants

- Le disque est petit pour **30 jours d'archives** : surveiller l'occupation de
  `/srv/backups`. Si la base grossit, il faudra agrandir le disque ou le volume
  `/srv/backups` (LVM).
- `/var/lib/mysql` sert uniquement à la base de test
  `inventaire_restauration_test` ; elle est supprimée après chaque test.
  Prévoir tout de même la place d'importer une archive complète.
- `/srv/backups` doit rester un point de montage séparé avec
  `noexec,nosuid,nodev` : aucune archive ne doit pouvoir être exécutée.
- `/tmp` séparé est utile pour les fichiers temporaires de MariaDB et pour
  appliquer `noexec`.
- Sur la machine, vérifier les montages avec :

  ```bash
  lsblk -f
  findmnt /srv/backups -o TARGET,SOURCE,FSTYPE,OPTIONS
  findmnt /var/lib/mysql -o TARGET,SOURCE,FSTYPE,OPTIONS
  findmnt /tmp -o TARGET,SOURCE,FSTYPE,OPTIONS
  ```

## Installation en deux phases

La machine est d'abord branchée sur le réseau de l'école (DHCP, accès
Internet) pour installer les paquets. Elle est ensuite branchée sur le port
1/4 du switch, où l'Internet n'est plus disponible.

### Phase 1 — préparation avec Internet

```bash
cd /root/srv-backup-almalinux
bash prepare-backup-server.sh
```

Le script installe les paquets nécessaires (OpenSSH, MariaDB, firewalld,
chrony, GnuPG, logrotate), crée la clé SSH, prépare `/srv/backups/inventaire`,
installe les timers et les services sans les activer, et masque les cibles de
veille.

### Phase 2 — finalisation sur le réseau définitif

Une fois la machine branchée sur le réseau définitif et connectée en console :

```bash
cd /root/srv-backup-almalinux
bash finalize-backup-server-network.sh
```

Le script configure l'adresse `10.20.20.40/24`, la passerelle `10.20.20.1`, le
DNS `10.20.20.10`, l'heure via `10.20.20.10`, le pare-feu (SSH uniquement
depuis `10.20.10.50`) et active les timers.

Après cette phase, SSH n'est accessible que depuis **PC-ADMIN
`10.20.10.50`**. Toute autre session SSH est coupée au rechargement du
pare-feu.

## Chiffrement GPG (amélioration)

Les archives ne sont pas chiffrées par défaut. Comme la base contient des
données personnelles, GPG est recommandé. Pour l'activer, il faut fournir une
clé publique GPG et l'identifiant du destinataire ; le chiffrement devra être
ajouté au mécanisme de récupération et le test de restauration devra déchiffrer
l'archive.

Il n'y a pas de copie hors site possible sur ce réseau ; c'est une limite à
mentionner dans l'audit.
