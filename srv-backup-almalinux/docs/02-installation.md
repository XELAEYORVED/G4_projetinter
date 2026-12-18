# 02 — Installation du serveur de sauvegarde

## 1. Prérequis

- Une **machine physique AlmaLinux** avec un disque de **30 Go**, partitionné
  selon [05-partitionnement-serveur-sauvegarde.md](05-partitionnement-serveur-sauvegarde.md).
- Une carte réseau Ethernet.
- Un accès à Internet pendant la **phase 1** (réseau de l'école en DHCP).
- Un accès root en console.
- Le serveur web réel : **SRV-LINUX `10.20.30.10`**, avec les deux sites dans
  `/var/www/intranet` et `/var/www/extranet` et MariaDB locale.
- Le switch autorise :
  - `10.20.20.40` → `10.20.30.10` en TCP 22 ;
  - `10.20.20.40` → `10.20.20.10` en TCP/UDP 53 et UDP 123 ;
  - `10.20.10.50` → `10.20.20.40` pour tout.
- Le réseau final n'a **pas Internet** : il faut tout installer en phase 1.

## 2. Phase 1 — sur le réseau de l'école, avec Internet

Copier le paquet `srv-backup-almalinux` sur la machine, par exemple dans
`/root/`, puis exécuter en root :

```bash
cd /root/srv-backup-almalinux
bash prepare-backup-server.sh
```

La phase 1 :

- met à jour AlmaLinux et installe `openssh-clients`, `openssh-server`,
  `mariadb-server`, `mariadb`, `firewalld`, `chrony`, `gnupg2`, `logrotate`,
  `tar` et `gzip` ;
- active `sshd`, MariaDB et chrony ;
- crée `/srv/backups/inventaire` et vérifie les montages ;
- génère la clé SSH `/root/.ssh/inventaire-backup_ed25519` et sa clé publique
  `/root/inventaire-backup-public.key` (copie lisible dans
  `/tmp/inventaire-backup-public.key`) ;
- installe les scripts de sauvegarde et de test, ainsi que les timers, mais
  **sans les activer** ;
- désactive la veille (`sleep`, `suspend`, `hibernate`, `hybrid-sleep`) ;
- ne modifie **pas** le réseau, le pare-feu ni l'heure.

Le script affiche la clé publique. Il faut la copier sur SRV-LINUX, avec le
paquet `srv-backup-almalinux`. Le transfert ne peut pas encore se faire depuis
le serveur de sauvegarde vers SRV-LINUX (la règle SSH de SRV-LINUX ne sera
ajoutée qu'à l'étape source) : passer par PC-ADMIN ou la console.

## 3. Préparer SRV-LINUX (`10.20.30.10`)

Sur SRV-LINUX, en root, après avoir copié la clé publique et le paquet :

```bash
cd /root/srv-backup-almalinux
BACKUP_IP=10.20.20.40 \
PUBKEY_FILE=/root/inventaire-backup-public.key \
bash install-backup-source.sh
```

Le script :

- vérifie la présence de `/var/www/intranet/app/config/env.php` et de
  `/var/www/extranet/app/config/env.php` ;
- crée le compte `inventaire-backup` ;
- installe la commande `/usr/local/sbin/inventaire-backup-export` ;
- autorise uniquement cette commande dans `sudoers` ;
- installe la clé publique avec `from="10.20.20.40"`, `restrict` et une
  commande forcée ;
- ajoute la règle firewalld pour SSH depuis `10.20.20.40` ;
- réalise un export de test.

> Ne pas relancer le paquet `srv-linux-almalinux` sur SRV-LINUX : le serveur
> réel est déjà installé. Ce script ne touche qu'à l'accès de sauvegarde.

## 4. Phase 2 — sur le réseau définitif

Brancher la machine sur le port 1/4 du switch, puis, depuis la **console** :

```bash
cd /root/srv-backup-almalinux
bash finalize-backup-server-network.sh
```

Le script configure :

- `10.20.20.40/24` ;
- passerelle `10.20.20.1` ;
- DNS `10.20.20.10` ;
- NTP `10.20.20.10` ;
- firewalld : SSH uniquement depuis `10.20.10.50`, aucun autre port entrant ;
- activation des timers de sauvegarde (02:00) et de test (dimanche 04:00).

Après le rechargement du pare-feu, seul PC-ADMIN `10.20.10.50` peut se
connecter en SSH. Toute autre session SSH est coupée.

## 5. Premier test depuis PC-ADMIN

Depuis PC-ADMIN (`10.20.10.50`) :

```bash
ssh root@10.20.20.40
systemctl start inventaire-backup.service
journalctl -u inventaire-backup.service -n 80
systemctl start inventaire-restore-test.service
journalctl -u inventaire-restore-test.service -n 120
cat /var/log/inventaire-restore-test.log
```

Le test de restauration doit indiquer la date, importer la base et terminer par
« Restauration de test réussie ». Conserver ce résultat pour l'évaluation.

## 6. Utilisation courante

| Action | Commande (sur `10.20.20.40`) |
|---|---|
| Sauvegarde immédiate | `systemctl start inventaire-backup.service` |
| Test de restauration immédiat | `systemctl start inventaire-restore-test.service` |
| Voir les sauvegardes | `ls -lh /srv/backups/inventaire/` |
| Voir le journal d'une sauvegarde | `journalctl -u inventaire-backup.service -n 100` |
| Voir le journal d'un test | `journalctl -u inventaire-restore-test.service -n 100` |
| Voir le rapport de test | `cat /var/log/inventaire-restore-test.log` |
| Voir les timers | `systemctl list-timers 'inventaire-*'` |

## 7. Notes

- Les archives ne sont pas chiffrées par défaut. GPG est recommandé pour les
  données personnelles ; il faut fournir une clé publique et adapter le test de
  restauration pour déchiffrer.
- Aucune copie hors site n'est possible sur le réseau final.
- Le disque de 30 Go est limité pour 30 jours d'archives ; surveiller
  `/srv/backups`.
