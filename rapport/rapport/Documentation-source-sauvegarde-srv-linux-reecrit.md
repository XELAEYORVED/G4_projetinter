# Documentation — accès de sauvegarde ajouté sur SRV-LINUX

**Projet :** L’Inventaire  
**Machine concernée :** SRV-LINUX (`10.20.30.10`)  
**Objet :** éléments ajoutés sur le serveur web pour permettre la sauvegarde de l’intranet et de l’extranet  
**Date :** 18 décembre 2026

---

## 1. Objet du document

Dans ce document, je présente uniquement ce que j’ai ajouté sur **SRV-LINUX** pour que le serveur de sauvegarde (`10.20.20.40`) puisse récupérer les données.

Je ne reviens pas sur l’installation des sites ni sur toute l’architecture du serveur de sauvegarde. J’ai choisi le principe **pull** : c’est le serveur de sauvegarde qui récupère les données par SSH. SRV-LINUX ne se connecte donc pas au serveur de sauvegarde et ne peut pas supprimer les archives.

Je n’ai **pas modifié le code de l’intranet ou de l’extranet**. J’ai seulement ajouté l’accès SSH, la commande d’export et la règle de pare-feu.

---

## 2. Éléments ajoutés sur SRV-LINUX

| Élément | Emplacement | Rôle |
|---|---|---|
| Compte SSH dédié | `inventaire-backup` | Compte utilisé uniquement pour la sauvegarde |
| Clé publique du serveur de sauvegarde | `/home/inventaire-backup/.ssh/authorized_keys` | Authentification SSH par clé |
| Commande d’export | `/usr/local/sbin/inventaire-backup-export` | Produit l’archive des deux sites et de la base |
| Règle `sudoers` | `/etc/sudoers.d/inventaire-backup` | Autorise uniquement la commande d’export |
| Règle firewalld | zone par défaut | Ajoute une autorisation SSH depuis `10.20.20.40` |
| Journal d’installation | `/var/log/inventaire-backup-source-install.log` | Trace l’exécution du script de préparation |
| Contexte SELinux | fichiers ajoutés | Contextes restaurés avec `restorecon` |

Pour préparer SRV-LINUX, j’ai utilisé le script `install-backup-source.sh`.

---

## 3. Compte SSH dédié

Avec le script, j’ai créé le compte local suivant :

```text
inventaire-backup
```

Je lui ai donné les caractéristiques suivantes :

- compte local Linux ;
- dossier personnel : `/home/inventaire-backup` ;
- shell : `/bin/bash` ;
- mot de passe verrouillé par `passwd -l` ;
- aucune connexion interactive n’est possible par SSH, car la clé impose une commande forcée.

Je n’ai pas donné les droits administrateur à ce compte. Je l’ai limité à la commande d’export autorisée dans `sudoers`.

### Vérification

```bash
id inventaire-backup
getent passwd inventaire-backup
```

---

## 4. Clé SSH et autorisation

### 4.1 Où se trouvent les clés

| Clé | Machine | Chemin |
|---|---|---|
| Clé privée | Serveur de sauvegarde | `/root/.ssh/inventaire-backup_ed25519` |
| Clé publique | SRV-LINUX | `/home/inventaire-backup/.ssh/authorized_keys` |

J’ai gardé la clé privée uniquement sur le serveur de sauvegarde : **je ne dois jamais la copier sur SRV-LINUX**. Sur le serveur web, je n’ai placé que la clé publique.

### 4.2 Ligne installée dans `authorized_keys`

J’ai configuré le script pour installer une seule ligne de cette forme :

```text
from="10.20.20.40",restrict,command="/usr/bin/sudo -n /usr/local/sbin/inventaire-backup-export" ssh-ed25519 AAAA... inventaire-backup@...
```

J’ai utilisé ces options pour les raisons suivantes :

- `from="10.20.20.40"` : la clé n’est utilisable que depuis l’adresse du serveur de sauvegarde ;
- `restrict` : désactive les fonctionnalités supplémentaires de la clé (tunnel, redirection, agent, etc.) ;
- `command="..."` : toute connexion SSH avec cette clé exécute uniquement la commande d’export ; aucun shell interactif n’est fourni.

Le script que j’ai utilisé réécrit proprement le fichier `authorized_keys` du compte de sauvegarde.

### 4.3 Droits attendus

```text
/home/inventaire-backup                 700  inventaire-backup:inventaire-backup
/home/inventaire-backup/.ssh            700  inventaire-backup:inventaire-backup
/home/inventaire-backup/.ssh/authorized_keys  600  inventaire-backup:inventaire-backup
```

### 4.4 Vérifications

Sur SRV-LINUX :

```bash
ls -ld /home/inventaire-backup /home/inventaire-backup/.ssh
ls -l /home/inventaire-backup/.ssh/authorized_keys
cat /home/inventaire-backup/.ssh/authorized_keys
```

Comparer l’empreinte de la clé :

```bash
ssh-keygen -lf /home/inventaire-backup/.ssh/authorized_keys
```

Sur le serveur de sauvegarde :

```bash
ssh-keygen -y -f /root/.ssh/inventaire-backup_ed25519
ssh-keygen -lf /root/inventaire-backup-public.key
```

Je dois obtenir la même empreinte des deux côtés.

### 4.5 Vérifier la politique SSH

```bash
sshd -T | grep -Ei 'pubkeyauthentication|passwordauthentication|allowusers|allowgroups|authorizedkeysfile'
```

Si `AllowUsers` ou `AllowGroups` est défini, le compte `inventaire-backup` doit être autorisé. J’ai prévu cette vérification dans le script avant toute modification du serveur.

---

## 5. Commande d’export et règle `sudoers`

### 5.1 Commande installée

J’ai installé le script d’export ici :

```text
/usr/local/sbin/inventaire-backup-export
```

Droits : `750`, propriétaire `root:root`.

Il est exécuté par SSH via la commande forcée, puis par `sudo`, depuis le compte `inventaire-backup`.

### 5.2 Règle `sudoers`

Fichier :

```text
/etc/sudoers.d/inventaire-backup
```

Contenu :

```text
inventaire-backup ALL=(root) NOPASSWD: /usr/local/sbin/inventaire-backup-export
```

Droits : `440`, propriétaire `root:root`.

Avec cette règle, j’autorise le compte à exécuter **uniquement** cette commande sans mot de passe, sans lui donner de shell root.

### 5.3 Vérifications

```bash
ls -l /usr/local/sbin/inventaire-backup-export
sudo -l -U inventaire-backup
sudo cat /etc/sudoers.d/inventaire-backup
visudo -cf /etc/sudoers.d/inventaire-backup
```

---

## 6. Ce que l’export sauvegarde pour l’intranet et l’extranet

La commande d’export est exécutée sous le compte root via `sudo`. Elle produit une archive `tar.gz` envoyée sur la sortie standard vers le serveur de sauvegarde.

### 6.1 Base de données

- base sauvegardée : `inventaire` ;
- dump `mariadb-dump` avec :
  - `--single-transaction` ;
  - `--quick` ;
  - `--routines` ;
  - `--triggers` ;
  - `--events` ;
  - `--hex-blob` ;
  - `--default-character-set=utf8mb4`.
- le dump est placé temporairement dans `/var/tmp` sur SRV-LINUX pendant la création de l’archive, puis supprimé par le script.

### 6.2 Contenu de l’archive

| Élément | Détail |
|---|---|
| `database.sql` | Dump complet de la base `inventaire` |
| `manifest.txt` | Date, nom d’hôte, nom de la base, chemins des applications |
| Application intranet | `/var/www/intranet` |
| Application extranet | `/var/www/extranet` |
| Configuration Apache | `/etc/httpd/conf/httpd.conf`, `/etc/httpd/conf.d` |
| Configuration PHP | `/etc/php.ini`, `/etc/php.d` |
| Configuration MariaDB | `/etc/my.cnf`, `/etc/my.cnf.d` |
| Configuration SSH | `/etc/ssh/sshd_config`, `/etc/ssh/sshd_config.d` |
| Sécurité système | `fail2ban`, `audit`, `firewalld`, `selinux/config`, `sysctl.d` |
| Journalisation | `journald`, `rsyslog`, `logrotate` |
| Réseau | profils NetworkManager, `/etc/hosts`, `/etc/hostname` |
| Certificats | `/etc/pki/tls`, certificat de l’AC AD |
| Accès de sauvegarde | script d’export, règle `sudoers`, dossier `home/inventaire-backup` |
| Identifiants | `/root/inventaire-credentials.txt` s’il existe |

### 6.3 Points spécifiques aux deux sites

- les deux sites doivent être présents avec leur fichier `app/config/env.php` ;
- si l’un des deux est absent, l’export s’arrête ;
- les journaux applicatifs sont exclus :
  - `/var/www/intranet/storage/logs/*` ;
  - `/var/www/extranet/storage/logs/*` ;
- les documents et fichiers stockés dans les sites sont inclus via les répertoires complets ;
- les documents stockés en base sont inclus via le dump.

### 6.4 Manifest

Le fichier `manifest.txt` contient notamment :

```text
date=...
hostname=...
db_name=inventaire
app_dirs=var/www/intranet,var/www/extranet
format=1
```

---

## 7. Règle firewalld ajoutée

J’ai prévu l’ajout de cette règle dans la zone par défaut de firewalld :

```text
rule family="ipv4" source address="10.20.20.40" service name="ssh" accept
```

Je l’ai ajoutée en permanent **et** en runtime. J’ai évité `firewall-cmd --reload` pour ne pas effacer les règles runtime déjà ajoutées par l’administrateur.

### Vérifications

```bash
firewall-cmd --get-default-zone
firewall-cmd --list-rich-rules
firewall-cmd --permanent --list-rich-rules
```

Je dois retrouver cette règle dans les deux listes.

---

## 8. Vérifications après installation

### 8.1 Sur SRV-LINUX

```bash
id inventaire-backup
ls -l /home/inventaire-backup/.ssh/authorized_keys
ls -l /usr/local/sbin/inventaire-backup-export
sudo cat /etc/sudoers.d/inventaire-backup
firewall-cmd --list-rich-rules

# Vérifier que l'export fonctionne localement
sudo /usr/local/sbin/inventaire-backup-export > /tmp/export-test.tar.gz
tar -tzf /tmp/export-test.tar.gz | head
tar -tzf /tmp/export-test.tar.gz | grep '^database.sql$'
rm -f /tmp/export-test.tar.gz
```

### 8.2 Depuis le serveur de sauvegarde

```bash
ssh -i /root/.ssh/inventaire-backup_ed25519 \
    -o IdentitiesOnly=yes \
    inventaire-backup@10.20.30.10 > /tmp/test-backup.tar.gz

tar -tzf /tmp/test-backup.tar.gz | head
```

Je ne peux pas ouvrir de shell interactif avec ce compte : je récupère directement l’archive dans la sortie standard.

### 8.3 Journaux utiles

Sur SRV-LINUX :

```bash
journalctl -u sshd --since "10 minutes ago" --no-pager
tail -n 50 /var/log/secure
```

Sur le serveur de sauvegarde :

```bash
journalctl -u inventaire-backup.service -n 80 --no-pager
```

---

## 9. Sécurité et portée réelle

### Ce qui est protégé

- la clé privée reste sur le serveur de sauvegarde ;
- le serveur web ne peut que fournir une archive, pas supprimer les copies ;
- le compte de sauvegarde n’a pas d’accès shell interactif via SSH ;
- seule la commande d’export est autorisée via `sudo` ;
- la clé n’est utilisable que depuis `10.20.20.40` ;
- le script ajoute une autorisation SSH spécifique pour cette adresse, sans supprimer les règles existantes ;
- les fichiers sont relus avec les contextes SELinux restaurés ;
- aucune modification n’est faite dans le code ou les données des sites.

### Limites à connaître

- l’archive contient des secrets (fichiers de configuration, certificats, éventuels identifiants) ;
- l’archive n’est pas chiffrée par GPG ;
- le dump est écrit temporairement sur SRV-LINUX pendant l’export ;
- aucune copie hors site n’est prévue ;
- l’accès SSH de sauvegarde doit être supprimé si le serveur de sauvegarde est retiré ou remplacé.

---

## 10. Retrait de l’accès de sauvegarde

Si je dois retirer l’accès de sauvegarde sur SRV-LINUX, je procède comme suit :

1. supprimer la règle firewalld autorisant `10.20.20.40` ;
2. supprimer `/etc/sudoers.d/inventaire-backup` ;
3. supprimer `/usr/local/sbin/inventaire-backup-export` ;
4. supprimer le compte et son dossier :

```bash
userdel -r inventaire-backup
```

5. vérifier que la règle SSH n’existe plus :

```bash
firewall-cmd --list-rich-rules
firewall-cmd --permanent --list-rich-rules
```

---

## 11. Fichiers de référence

| Fichier | Rôle |
|---|---|
| `install-backup-source.sh` | Script d’installation de l’accès de sauvegarde sur SRV-LINUX |
| `inventaire-backup-export.sh` | Script d’export installé sous `/usr/local/sbin/inventaire-backup-export` |
| `/var/log/inventaire-backup-source-install.log` | Journal de l’installation de l’accès de sauvegarde |
| `/home/inventaire-backup/.ssh/authorized_keys` | Clé publique et restrictions SSH |
| `/etc/sudoers.d/inventaire-backup` | Autorisation de la commande d’export |
| `/usr/local/sbin/inventaire-backup-export` | Commande d’export |
