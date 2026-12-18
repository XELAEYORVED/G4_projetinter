# 03 — Restauration et test de restauration

Deux niveaux sont prévus :

1. **test automatique non destructif** sur le serveur de sauvegarde (tous les
   dimanches à 04:00) : restauration de la base et des fichiers dans une cible de
   test locale ;
2. **procédure de récupération complète** sur une VM de test ou de remplacement,
   à partir de la dernière archive.

## 1. Test automatique sur le serveur de sauvegarde

### Cible de test

Le test s'exécute sur le serveur de sauvegarde lui-même, dans une cible isolée de
la production :

- base MariaDB locale : **`inventaire_restauration_test`** ;
- dossier temporaire : `/var/tmp/inventaire-restore-test.XXXXXX`.

La base de test et le dossier sont supprimés à la fin du test, qu'il réussisse
ou échoue. SRV-LINUX n'est pas modifié.

### Ce que fait `inventaire-restore-test`

1. prend la dernière archive `inventaire-*.tar.gz` dans
   `/srv/backups/inventaire` ;
2. vérifie l'empreinte SHA-256 avec le fichier `.sha256` ;
3. extrait l'archive dans le dossier temporaire ;
4. vérifie la présence des fichiers indispensables (`database.sql`,
   `manifest.txt`, `/var/www/intranet/app/config/env.php` et
   `/var/www/extranet/app/config/env.php`) ;
5. crée la base `inventaire_restauration_test`, y importe `database.sql` ;
6. vérifie que les tables sont lisibles et que les tables `employe` et `element`
   ne sont pas vides ;
7. supprime la base de test et le dossier temporaire.

### Lancer le test à la main

Sur `10.20.20.40`, en root :

```bash
systemctl start inventaire-restore-test.service
journalctl -u inventaire-restore-test.service -n 120 --no-pager
cat /var/log/inventaire-restore-test.log
```

Le journal doit contenir une ligne du type :

```text
[inventaire-restore-test] Restauration de test réussie ...
```

Le timer `inventaire-restore-test.timer` lance ce test chaque dimanche à 04:00.
Les résultats sont dans le journal systemd :

```bash
journalctl -u inventaire-restore-test.service --since "7 days ago"
```

## 2. Procédure de récupération complète

Cette procédure remet en service les données et la configuration de
l'application sur une **VM de test** ou une **VM de remplacement**. Elle est
manuelle et doit être réalisée sur une cible de test, jamais directement sur la
production en fonctionnement.

> La cible doit être une AlmaLinux avec Apache, PHP-FPM et MariaDB, et de
> préférence une copie du serveur réel. Le serveur web réel n'est pas construit
> par le paquet `srv-linux-almalinux`. Ne pas démarrer une cible avec les adresses
> `10.20.30.10`/`10.20.30.20` pendant que SRV-LINUX de production est encore
> connecté au même réseau : utiliser un réseau isolé ou arrêter la production.

### 2.1 Récupérer l'archive

Sur le serveur de sauvegarde, repérer la dernière archive et vérifier son
empreinte :

```bash
ARCHIVE="$(ls -1t /srv/backups/inventaire/inventaire-*.tar.gz | head -n 1)"
echo "$ARCHIVE"
( cd /srv/backups/inventaire && sha256sum -c "$(basename "$ARCHIVE").sha256" )
```

Copier l'archive vers la cible de test (adapter l'utilisateur et l'adresse) :

```bash
scp "$ARCHIVE" admin@<ip-de-la-cible>:/tmp/
```

### 2.2 Sur la VM de test

Se connecter en root (ou avec `sudo -i`).

```bash
# Remplacer par le nom réel de l'archive copiée dans /tmp
ARCHIVE="/tmp/inventaire-AAAAMMJJ-HHMMSS.tar.gz"
sha256sum "$ARCHIVE"
mkdir -p /root/restauration
tar -xzf "$ARCHIVE" -C /root/restauration
```

### 2.3 Arrêter les services et restaurer les fichiers

```bash
systemctl stop httpd php-fpm mariadb

# Restaure l'application, les certificats et les configurations.
# On exclut le dump (importé séparément), les fichiers réseau de la cible
# et les fichiers propres à l'agent de sauvegarde.
tar -xzf "$ARCHIVE" -C / \
    --exclude='database.sql' \
    --exclude='manifest.txt' \
    --exclude='etc/NetworkManager/*' \
    --exclude='etc/hostname' \
    --exclude='etc/hosts' \
    --exclude='home/inventaire-backup/*' \
    --exclude='etc/sudoers.d/inventaire-backup' \
    --exclude='usr/local/sbin/inventaire-backup-export'

restorecon -R /var/www/intranet /var/www/extranet /etc/httpd/conf.d /etc/pki/tls 2>/dev/null || true
```

> Les fichiers `app/config/env.php` restaurés contiennent les paramètres MariaDB
> de chaque site. L'étape suivante recrée les comptes MariaDB correspondants.

### 2.4 Restaurer la base

Lire les comptes MariaDB dans les deux `env.php`, recréer les comptes et
importer le dump :

```bash
mariadb -uroot -e "DROP DATABASE IF EXISTS inventaire; CREATE DATABASE inventaire CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

for envfile in \
    /var/www/intranet/app/config/env.php \
    /var/www/extranet/app/config/env.php; do
    DB_USER="$(sed -n "s/.*'DB_USER'[[:space:]]*=>[[:space:]]*'\([^']*\)'.*/\1/p" "$envfile" | head -n 1)"
    DB_PASS="$(sed -n "s/.*'DB_PASS'[[:space:]]*=>[[:space:]]*'\([^']*\)'.*/\1/p" "$envfile" | head -n 1)"
    test -n "$DB_USER" && test -n "$DB_PASS" || { echo "Compte DB introuvable dans $envfile"; exit 1; }
    mariadb -uroot <<SQL
CREATE USER IF NOT EXISTS '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
GRANT SELECT, INSERT, UPDATE, DELETE ON inventaire.* TO '$DB_USER'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
done

mariadb -uroot --default-character-set=utf8mb4 inventaire < /root/restauration/database.sql
```

> Adapter si les deux sites utilisent des noms de base différents ; dans le
> projet, les deux utilisent `inventaire`. Les comptes doivent être créés après
> la création de la base.

### 2.5 Redémarrer et vérifier

```bash
systemctl daemon-reload
systemctl restart mariadb php-fpm httpd
systemctl status mariadb php-fpm httpd --no-pager
```

Vérifier les sites depuis un poste du réseau de test :

```bash
curl -k https://10.20.30.10/
curl -k https://10.20.30.20/
```

Puis, dans le navigateur :

- se connecter à l'intranet et à l'extranet avec des comptes AD de test ;
- vérifier une commande, un document et une page de stock ;
- vérifier que le certificat correspond bien aux deux adresses.

### 2.6 Remarques sur la cible

- La restauration complète suppose que la cible utilise les mêmes adresses
  `10.20.30.10`/`10.20.30.20` (les VirtualHosts et le certificat sont liés à ces
  adresses). Pour une cible avec d'autres IP, il faut adapter la configuration
  Apache des VirtualHosts et régénérer le certificat.
- Si la cible ne doit pas recevoir les configurations réseau/firewall de
  production, les exclusions ci-dessus conservent sa configuration réseau.
- Le compte Linux et l'accès de sauvegarde de SRV-LINUX ne sont pas restaurés par
  cette procédure ; pour réactiver la sauvegarde de la cible, réexécuter
  `install-backup-source.sh` sur celle-ci avec la clé publique du serveur de
  sauvegarde.
- En cas de restauration réelle d'un serveur de production, refaire un test de
  restauration après la remise en service et vérifier les journaux.

## 3. Fréquence et objectifs

| Élément | Valeur |
|---|---|
| Dernière sauvegarde disponible (RPO) | au maximum 24 h (02:00) |
| Test de restauration | chaque dimanche à 04:00 |
| Rétention | 30 jours |
| Cible de test automatique | base MariaDB locale + dossier temporaire sur `10.20.20.40` |
| Cible de test complète | VM AlmaLinux isolée, procédure ci-dessus |
