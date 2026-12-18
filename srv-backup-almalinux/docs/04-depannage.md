# 04 — Dépannage de la sauvegarde

## 1. Commandes de diagnostic

Sur le serveur de sauvegarde (`10.20.20.40`) :

```bash
systemctl status inventaire-backup.service --no-pager
systemctl status inventaire-backup.timer --no-pager
systemctl status inventaire-restore-test.service --no-pager
systemctl list-timers 'inventaire-*' --all

journalctl -u inventaire-backup.service -n 100 --no-pager
journalctl -u inventaire-restore-test.service -n 100 --no-pager

ls -lah /srv/backups/inventaire/
df -h /srv
```

Sur SRV-LINUX :

```bash
ip route
ip route get 10.20.20.40
firewall-cmd --list-rich-rules
firewall-cmd --list-services
journalctl -u sshd -n 50 --no-pager
tail -n 50 /var/log/secure

ls -l /home/inventaire-backup/.ssh/authorized_keys
cat /etc/sudoers.d/inventaire-backup
visudo -c
```

## 2. Tester l'accès SSH et la commande forcée

Depuis le serveur de sauvegarde, sans passer par le timer :

```bash
ssh -i /root/.ssh/inventaire-backup_ed25519 \
    -o IdentitiesOnly=yes \
    inventaire-backup@10.20.30.10 > /tmp/test-sauvegarde.tar.gz
echo "code=$?"
ls -lh /tmp/test-sauvegarde.tar.gz
tar -tzf /tmp/test-sauvegarde.tar.gz | head
```

La commande demandée n'a pas d'importance : la clé impose la commande forcée
`sudo -n /usr/local/sbin/inventaire-backup-export`. La sortie standard est
l'archive ; les messages de progression sont sur la sortie d'erreur.

Si cette commande fonctionne, le problème vient du timer, de la clé ou de la
configuration du script de récupération, pas de SRV-LINUX.

Après une réinstallation de SRV-LINUX, sa clé d'hôte SSH change. Le serveur de
sauvegarde refuse alors la connexion (`Host key verification failed`). Supprimer
l'ancienne clé connue depuis le serveur de sauvegarde :

```bash
ssh-keygen -R 10.20.30.10
```

Tester aussi l'export localement sur SRV-LINUX, en root :

```bash
/usr/local/sbin/inventaire-backup-export > /tmp/export-local.tar.gz
echo "code=$?"
tar -tzf /tmp/export-local.tar.gz | head
```

Si cette commande échoue, consulter l'erreur affichée sur `stderr` :
`mariadb-dump` et les fichiers critiques (certificats, `env.php`,
`/root/inventaire-credentials.txt`).

## 3. Erreurs courantes

### `Permission denied (publickey)`

Depuis le serveur de sauvegarde :

- vérifier que la clé publique copiée sur SRV-LINUX est bien la bonne :
  ```bash
  ssh-keygen -y -f /root/.ssh/inventaire-backup_ed25519
  ```
  comparer avec la clé présente dans
  `/home/inventaire-backup/.ssh/authorized_keys` ;
- vérifier que la source de la connexion est bien `10.20.20.40` (l'option
  `from=` de la clé limite l'adresse) ;
- vérifier que firewalld sur SRV-LINUX autorise SSH depuis `10.20.20.40` :

  ```bash
  firewall-cmd --list-rich-rules
  # doit contenir : source address="10.20.20.40" service name="ssh" accept
  ```

- vérifier les droits :
  ```bash
  ls -ld /home/inventaire-backup /home/inventaire-backup/.ssh
  ls -l /home/inventaire-backup/.ssh/authorized_keys
  ```
  Le compte et les fichiers ne doivent pas être accessibles en écriture au
  groupe ou aux autres.

### `sudo: a password is required` ou `command not allowed`

La commande forcée de `authorized_keys` doit appeler exactement :

```text
/usr/bin/sudo -n /usr/local/sbin/inventaire-backup-export
```

et le fichier `/etc/sudoers.d/inventaire-backup` doit contenir :

```text
inventaire-backup ALL=(root) NOPASSWD: /usr/local/sbin/inventaire-backup-export
```

Vérifier avec `visudo -c`. Toute différence de chemin fait échouer `sudo`.

### `Connection timed out` / `Network is unreachable`

Les machines sont dans deux réseaux différents :

- SRV-LINUX doit avoir une route vers `10.20.20.0/24` ;
- le serveur de sauvegarde doit avoir une route vers `10.20.30.0/24` ;
- les deux passerelles doivent elle-même router entre les deux VLAN ;
- à défaut de route, ajouter la passerelle sur chaque machine.

Vérifier :

```bash
ip route
ip route get 10.20.30.10     # depuis 10.20.20.40
ip route get 10.20.20.40     # depuis SRV-LINUX
```

Le script d'installation du serveur source avertit si la route vers
`10.20.20.40` est absente.

### `mariadb-dump` échoue sur SRV-LINUX

Le script d'export utilise le compte root MariaDB via le socket Unix. Vérifier :

```bash
mariadb -uroot -e 'SELECT 1'
mariadb -uroot -e 'SHOW DATABASES;'
```

Si un mot de passe root MariaDB a été défini, l'export non interactif échoue.
Pour ce projet, le compte root reste en authentification socket (pas de mot de
passe). Sinon, configurer un fichier `/root/.my.cnf` lisible par root et adapté,
ou revoir l'authentification MariaDB.

### L'archive est invalide ou incomplète

- vérifier l'espace disque sur SRV-LINUX (`/var/tmp`, `/var/lib/mysql`) et sur
  le serveur de sauvegarde (`/srv`) ;
- relancer l'export local pour voir le message d'erreur exact ;
- vérifier la présence de
  `/var/www/intranet/app/config/env.php` et
  `/var/www/extranet/app/config/env.php` sur SRV-LINUX.

Le script de récupération refuse une archive si `database.sql`, `manifest.txt`
ou `var/www/inventaire/app/config/env.php` manquent.

### Le test de restauration échoue sur `inventaire_restauration_test`

- vérifier que MariaDB locale est active et accessible en root via le socket :

  ```bash
  systemctl status mariadb
  mariadb -uroot -e 'SELECT 1'
  ```

- vérifier qu'il existe au moins une archive dans
  `/srv/backups/inventaire` ;
- vérifier l'empreinte :

  ```bash
  cd /srv/backups/inventaire
  sha256sum -c inventaire-XXXX.tar.gz.sha256
  ```

- vérifier la base de test :
  ```bash
  mariadb -uroot -e 'SHOW DATABASES;'
  ```
  Si le test précédent a été interrompu, la base
  `inventaire_restauration_test` peut subsister ; elle sera recréée au prochain
  test. Le script la supprime normalement à la fin.

### Les timers ne se déclenchent pas

```bash
systemctl list-timers 'inventaire-*' --all
systemctl is-enabled inventaire-backup.timer inventaire-restore-test.timer
journalctl -u systemd-timers -n 50
```

Vérifier l'heure et le fuseau de la VM (`timedatectl`). Les timers sont prévus
pour 02:00 et 04:00 **heure locale de la VM**. Si la VM était éteinte à 02:00, le
timer `Persistent=true` rattrape l'exécution au démarrage.

### Le serveur de sauvegarde ne peut pas écrire

```bash
ls -ld /srv /srv/backups /srv/backups/inventaire
df -h /srv
```

Le dossier doit appartenir à `root:root` en mode `700`. Le script de récupération
échoue si une archive partielle ne peut pas être déplacée ou si le SHA-256 ne
peut pas être écrit.

## 4. Vérification de la sécurité des accès

- La clé privée `/root/.ssh/inventaire-backup_ed25519` ne doit jamais être
  copiée sur SRV-LINUX.
- La clé publique sur SRV-LINUX doit comporter les options
  `from="10.20.20.40"`, `restrict` et `command="..."`.
- Le compte `inventaire-backup` doit être verrouillé côté mot de passe
  (`passwd -S inventaire-backup`).
- Ne pas accorder de shell interactif ni de droits supplémentaires à ce compte.
- Les archives contiennent des secrets ; ne pas les laisser lisibles par
  d'autres utilisateurs.
