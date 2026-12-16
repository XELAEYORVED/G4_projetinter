# Installation sur les serveurs AlmaLinux — fiche pour l'équipe système

But : que la migration MAMP → serveurs se passe **sans surprise**.
Ce document dit **ce dont l'application a besoin** ; la façon de configurer les serveurs reste votre choix.

**Une seule VM AlmaLinux** (SRV-LINUX) porte l'intranet, l'extranet et la base. Elle est dans la DMZ (VLAN 30, port 1/2 du switch) et a **deux adresses IP sur la même carte réseau**, une par site :

| Machine | IP | Rôle pour l'application |
|---|---|---|
| SRV-AD (Windows) | 10.20.20.10 | Connexion des employés (LDAPS, port 636), DNS |
| SRV-LINUX, extranet | 10.20.30.10 | Apache + PHP, dossier `public_extranet/` |
| SRV-LINUX, intranet | 10.20.30.20 | Apache + PHP, dossier `public_intranet/` |
| SRV-LINUX, base | aucune (locale) | **MariaDB**, base `inventaire`, joignable seulement depuis la VM |

---

## 0. La VM : réseau et accès SSH

### Pourquoi deux adresses IP ?

Le switch ne lit pas les adresses web (`intranet.inventaire.lan`) : il filtre seulement sur les **adresses IP**. Pour qu'il laisse les postes des employés aller sur l'intranet sans leur ouvrir l'extranet, et les partenaires sur l'extranet sans leur ouvrir l'intranet, chaque site doit avoir **sa propre IP** :

| Qui | Peut joindre | Règle du switch |
|---|---|---|
| Postes (VLAN 40, 50, 60) | 10.20.30.20, port 443 seulement | `r_postes_intra` |
| Partenaires (VLAN 80) | 10.20.30.10, port 443 seulement | `r_ext_extra` |
| PC-ADMIN (10.20.10.50) | tout, dont SSH | `r_admin` |

Avec une seule IP, le switch devrait ouvrir le même site aux deux publics : un partenaire pourrait voir la page de connexion de l'intranet. Les deux adresses sont sur la **même carte** (`eth0`) : c'est normal, Linux accepte plusieurs adresses par carte. Apache sert ensuite un site différent selon l'adresse contactée (section 2).

### Adresse fixe (pas de DHCP dans la DMZ)

Le VLAN 30 n'a **pas de DHCP**, c'est voulu : un serveur doit garder la même adresse. Si la carte est en `auto`, la VM n'aura **jamais** d'adresse. Chaque commande sur **une seule ligne** :
```bash
nmcli con mod eth0 ipv4.method manual ipv4.addresses "10.20.30.10/24,10.20.30.20/24" ipv4.gateway 10.20.30.1 ipv4.dns 10.20.20.10
nmcli con up eth0
nmcli -g ipv4.method con show eth0      # doit afficher manual
ip -4 addr show eth0                    # doit montrer 10.20.30.10/24 et 10.20.30.20/24
ping -c 3 10.20.30.1                    # la passerelle répond
```
Le ping vers SRV-AD (10.20.20.10) **ne répond pas, c'est normal** : le switch n'autorise vers SRV-AD que le DNS (53), l'heure (123) et LDAPS (636). Tester avec `nslookup intranet.inventaire.lan 10.20.20.10` (paquet `bind-utils`).

### Se connecter en SSH

Deux choses doivent être vraies :

1. **Le switch ne laisse passer le SSH que depuis PC-ADMIN** (10.20.10.50, port 1/3 du switch). Depuis un poste, un partenaire ou le réseau de l'école, la connexion n'aboutit pas : c'est la règle `r_bloque`. Depuis PC-ADMIN : `ssh admin-linux@10.20.30.10`.
2. **AlmaLinux refuse par défaut la connexion de `root` avec un mot de passe en SSH.** Créer un compte administrateur et se connecter avec lui :
```bash
useradd -m -G wheel admin-linux          # wheel = droit d'utiliser sudo
passwd admin-linux
systemctl enable --now sshd
firewall-cmd --list-services             # ssh doit apparaître (c'est le cas par défaut)
```
Sur la VM elle-même, la console Hyper-V suffit pour tout le reste.

---

## ⚠️ Les 9 pièges qui font planter la migration (à lire en premier)

| # | Piège | Symptôme si on l'oublie | Solution |
|---|---|---|---|
| 1 | **HTTPS obligatoire** : en prod, le cookie de session est `Secure` | La connexion « réussit » mais on revient **toujours sur la page de login** | `dnf install mod_ssl` (crée un certificat auto-signé) et accéder en `https://` |
| 2 | `DocumentRoot` sur la **racine du projet** | `app/`, `env.php`, `database/` lisibles depuis le navigateur | `DocumentRoot` = `…/public_intranet` (ou `public_extranet`) |
| 3 | Pas de `app/config/env.php` | L'appli essaie MySQL en `root/root` sur 127.0.0.1:8889 (valeurs MAMP) → erreur 500 | Copier `env.exemple.php` en `env.php` et le remplir |
| 4 | **SELinux** bloque Apache vers MariaDB / l'AD | Erreur 500, `Permission denied` / `SQLSTATE[HY000] [2002]` | `setsebool -P httpd_can_network_connect_db on` (+ `httpd_can_connect_ldap on` : l'AD sert aux deux sites) |
| 5 | `storage/` pas inscriptible | En prod l'erreur est **masquée** et le journal d'erreurs ne s'écrit pas → impossible de déboguer | Propriétaire `apache` + contexte SELinux `httpd_sys_rw_content_t` |
| 6 | Compte MariaDB extranet **sans `LOCK TABLES`** | Tout marche… sauf **« Demander une série »** → 500 (`SELECT with locking clause command denied`) | Voir les droits exacts en section 1 (testé) |
| 7 | Représentants partenaires absents de l'AD, ou flux DMZ → AD fermé | « Identifiant ou mot de passe incorrect » sur l'extranet | Comptes dans `OU=_Externe` + `GG_externe`, `AUTH_MODE = ldap` dans l'`env.php` de l'extranet, migration appliquée (section 4) |
| 8 | Employés AD mal placés | « Identifiants incorrects » alors que le mot de passe AD est bon | Login AD = colonne `identifiant`, membre direct de `GG_acc` / `GG_ass` / `GG_res` / `GG_adm`, rangé dans la bonne OU (section 3) |
| 9 | Limite d'envoi de PHP (**2 Mo** par défaut sur AlmaLinux) | Un document de 3 à 10 Mo est refusé (« fichier trop volumineux ») alors que l'appli accepte 10 Mo | `upload_max_filesize = 10M`, `post_max_size = 12M` (section 2) |

---

## 1. MariaDB (sur la VM)

> **Testé le 15/12 sur MariaDB 10.11** (version d'AlmaLinux 10) : import des 3 scripts sans erreur, données identiques à MySQL,
> puis **45 tests** du site complet (intranet + extranet avec le compte restreint) : tout fonctionne, aucune modification du code.
> L'application parle à MariaDB avec `pdo_mysql`, comme à MySQL : rien à changer côté PHP.

```bash
sudo dnf install mariadb-server
sudo systemctl enable --now mariadb
sudo mariadb-secure-installation        # mot de passe root, supprime les comptes anonymes et la base test
mariadb --version                       # 10.11 attendu
```

**Importer la base** (une seule fois — `schema.sql` **supprime et recrée** les tables, `seed.sql` les **vide**) :
```bash
mariadb -u root -p < schema.sql
mariadb -u root -p inventaire < seed.sql
# JAMAIS seed_dev_comptes_locaux.sql en production (comptes de test, mot de passe connu de tous)
```

**Deux comptes, deux niveaux de droits** (le serveur extranet est en DMZ : s'il est piraté, il ne doit pas pouvoir tout modifier) :
```sql
-- Intranet : lecture / écriture sur la base, pas de DROP ni d'ALTER
CREATE USER 'inventaire_intra'@'localhost' IDENTIFIED BY 'mot_de_passe_long_1';
GRANT SELECT, INSERT, UPDATE, DELETE ON inventaire.* TO 'inventaire_intra'@'localhost';

-- Extranet (DMZ) : uniquement ce dont il a besoin
CREATE USER 'inventaire_extra'@'localhost' IDENTIFIED BY 'mot_de_passe_long_2';
GRANT SELECT ON inventaire.partenaire         TO 'inventaire_extra'@'localhost';
GRANT SELECT ON inventaire.organisation       TO 'inventaire_extra'@'localhost';
GRANT UPDATE (mot_de_passe_hash) ON inventaire.partenaire TO 'inventaire_extra'@'localhost';
GRANT SELECT ON inventaire.modele             TO 'inventaire_extra'@'localhost';
GRANT SELECT ON inventaire.composition_modele TO 'inventaire_extra'@'localhost';
GRANT SELECT ON inventaire.element            TO 'inventaire_extra'@'localhost';
GRANT SELECT ON inventaire.employe            TO 'inventaire_extra'@'localhost';
GRANT SELECT ON inventaire.controle           TO 'inventaire_extra'@'localhost';
GRANT SELECT, INSERT ON inventaire.commande   TO 'inventaire_extra'@'localhost';
GRANT SELECT, INSERT ON inventaire.engagement TO 'inventaire_extra'@'localhost';
GRANT SELECT, INSERT ON inventaire.journal    TO 'inventaire_extra'@'localhost';
GRANT SELECT, INSERT ON inventaire.document   TO 'inventaire_extra'@'localhost';   -- le partenaire envoie / télécharge ses documents
-- Indispensable : la demande d'une série verrouille les pièces (SELECT … FOR UPDATE)
-- pour que deux partenaires ne réservent pas les mêmes. LOCK TABLES autorise le verrou, PAS la modification.
GRANT LOCK TABLES ON inventaire.* TO 'inventaire_extra'@'localhost';
```
> **Testé le 15/12** avec toutes les features (commandes, documents, bon de retrait) : tout fonctionne avec ces droits.
> Le compte extranet ne peut **pas** : modifier le stock ou un statut, lire `compte_local` ni `fiche_fabrication`,
> modifier / supprimer un document, effacer le journal, supprimer une table.
>
> Les documents sont stockés **dans la base** (LONGBLOB, 10 Mo max) : `max_allowed_packet` doit valoir **au moins 16M**.
> MariaDB 10.11 a **16M par défaut** : testé avec un document de 9,9 Mo → OK. Pour garder de la marge, mettre `32M` (voir ci-dessous).

**Réseau** : la base est sur la **même VM** que les deux sites, elle n'a donc **pas besoin d'être sur le réseau**.
- Dans `/etc/my.cnf.d/mariadb-server.cnf`, section `[mysqld]` :
  ```ini
  bind-address       = 127.0.0.1
  max_allowed_packet = 32M
  ```
  puis `sudo systemctl restart mariadb`.
- **Ne pas ouvrir le port 3306** dans le pare-feu. Vérifier : `ss -ltnp | grep 3306` doit montrer `127.0.0.1:3306`, pas `0.0.0.0:3306`.
- Les comptes sont en `@'localhost'` : dans `env.php`, mettre `DB_HOST = localhost` (PHP passe alors par le fichier socket de MariaDB, sans réseau).
- Développé sous MySQL 8.0 (MAMP), installé sous MariaDB 10.11 : le SQL n'utilise **aucune syntaxe propre à MySQL 8**
  (collation `utf8mb4_unicode_ci` et pas `utf8mb4_0900_ai_ci`, pas de `VALUES ROW()`, pas de JSON…), d'où la compatibilité.

---

## 2. Les deux sites (Apache + PHP, sur la même VM)

**Paquets** : `httpd mod_ssl php php-fpm php-mysqlnd php-mbstring php-ldap`. PHP **8.3** (testé en 8.3).
Vérifier : `php -m | grep -E 'pdo_mysql|mbstring|ldap'`.

**Copier le code deux fois**, une copie par site. L'application lit **un seul** `app/config/env.php` : avec une seule copie, l'intranet et l'extranet utiliseraient le même compte MariaDB, et l'extranet aurait les droits complets.
L'archive exclut automatiquement `docs/`, `front/` et `seed_dev_comptes_locaux.sql`. La VM n'a **ni `tar` ni Internet** : on décompresse sur PC-ADMIN et on envoie le dossier.
```bash
# sur PC-ADMIN (seul poste autorisé en SSH vers la VM) :
git archive --format=tar.gz -o inventaire.tar.gz develop
mkdir inventaire && tar -xzf inventaire.tar.gz -C inventaire
scp -r inventaire admin-linux@10.20.30.10:/tmp/
# sur la VM, en root :
mkdir -p /var/www/intranet /var/www/extranet
cp -r /tmp/inventaire/. /var/www/intranet/
cp -r /tmp/inventaire/. /var/www/extranet/
```

**Un VirtualHost par adresse IP**, dans `/etc/httpd/conf.d/inventaire.conf`. C'est l'adresse contactée qui choisit le site, et le switch n'ouvre chaque adresse qu'à son public (section 0) :
```apache
# INTRANET : seulement sur 10.20.30.20 (postes des employés)
<VirtualHost 10.20.30.20:443>
    ServerName intranet.inventaire.lan
    DocumentRoot /var/www/intranet/public_intranet
    SSLEngine on
    SSLCertificateFile    /etc/pki/tls/certs/localhost.crt
    SSLCertificateKeyFile /etc/pki/tls/private/localhost.key
    <Directory /var/www/intranet/public_intranet>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

# EXTRANET : seulement sur 10.20.30.10 (partenaires)
<VirtualHost 10.20.30.10:443>
    ServerName extranet.inventaire.lan
    DocumentRoot /var/www/extranet/public_extranet
    SSLEngine on
    SSLCertificateFile    /etc/pki/tls/certs/localhost.crt
    SSLCertificateKeyFile /etc/pki/tls/private/localhost.key
    <Directory /var/www/extranet/public_extranet>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
(`localhost.crt` = certificat auto-signé créé par `mod_ssl` ; un certificat de l'AD est mieux si vous avez le temps.)
Pas besoin de redirection depuis le port 80 : le switch ne laisse passer que le 443 vers ces deux adresses.

Vérifier :
```bash
sudo apachectl configtest               # Syntax OK
sudo systemctl restart httpd
sudo httpd -S                           # chaque site sur sa propre adresse
curl -k https://10.20.30.20 | head      # page de l'intranet
curl -k https://10.20.30.10 | head      # page de l'extranet
```
Si une adresse renvoie la page de test d'Apache, c'est le site par défaut de `ssl.conf` qui répond : le fichier `inventaire.conf` n'est pas chargé ou l'adresse est mal écrite.

**DNS sur SRV-AD** : `intranet.inventaire.lan` → `10.20.30.20`, `extranet.inventaire.lan` → `10.20.30.10`.

**`app/config/env.php`**, un par copie :
```bash
cd /var/www/intranet/app/config     # puis la même chose dans /var/www/extranet/app/config
sudo cp env.exemple.php env.php && sudo nano env.php     # DB_USER / DB_PASS du bon compte
sudo chown root:apache env.php && sudo chmod 640 env.php
```
- `/var/www/intranet` : `DB_HOST = localhost`, `DB_USER = inventaire_intra`, `AUTH_MODE = ldap`, `APP_ENV = prod`.
- `/var/www/extranet` : `DB_HOST = localhost`, `DB_USER = inventaire_extra`, `APP_ENV = prod` (pas d'AD : la ligne LDAP est ignorée).
- **Ne jamais mettre `APP_ENV = dev` en prod** : les erreurs SQL s'afficheraient aux visiteurs.

**Droits de fichiers + SELinux** :
```bash
for d in /var/www/intranet /var/www/extranet; do
  sudo chown -R root:apache $d
  sudo chown -R apache:apache $d/storage
  sudo semanage fcontext -a -t httpd_sys_rw_content_t "$d/storage(/.*)?"
  sudo restorecon -Rv $d
done
sudo setsebool -P httpd_can_network_connect_db on
sudo setsebool -P httpd_can_connect_ldap on            # l'intranet contacte l'AD
sudo firewall-cmd --permanent --add-service=https && sudo firewall-cmd --reload
sudo systemctl enable --now php-fpm httpd
```

**Limite connue (pour l'audit)** : les deux sites tournent sous le même utilisateur `apache`. Si l'extranet est piraté, l'attaquant peut lire le `env.php` de l'intranet et ses droits complets sur la base. La mesure proposée est de séparer intranet, extranet et base sur des VM distinctes.

**Taille des envois** (documents jusqu'à 10 Mo) :
```bash
printf 'upload_max_filesize = 10M\npost_max_size = 12M\n' | sudo tee /etc/php.d/99-inventaire.ini
sudo systemctl restart php-fpm
php -i | grep -E 'upload_max_filesize|post_max_size'     # doit afficher 10M et 12M
```

**Navigateurs** : tout le front (CSS, JavaScript, police) est servi par le serveur lui-même (`public_*/assets/`) : le site marche **sans accès Internet**. Rien à installer côté serveur pour le front : le CSS est déjà compilé dans le dépôt (pas de Node sur les serveurs).

---

## 3. Active Directory (connexion des employés)

L'application **ne crée pas** les employés : elle vérifie le mot de passe auprès de l'AD, puis cherche la fiche dans la table `employe`.

| Condition | Valeur attendue (AD d'Aurélien) |
|---|---|
| Login AD (sAMAccountName) | = colonne `employe.identifiant` (ex. `nbailly`, `admin.app`) → liste dans `comptes_ad.csv` |
| Groupe global → rôle | `GG_acc` (ACC), `GG_ass` (ATL), `GG_res` (RES), **`GG_adm` (ADM, à créer)** — l'utilisateur doit en être **membre direct** |
| OU → département | `OU=_Accueil`, `OU=_Assemblage`, `OU=_Reserve`, `OU=_Admin` (directement sous `DC=inventaire,DC=lan` ; une sous-OU fonctionne aussi) |
| Groupes locaux `GL_*` | **ignorés par l'appli** (AGDLP : ils servent aux droits sur les partages de fichiers) |
| `admin.app` | rangé dans `OU=_Admin`, membre de `GG_adm` |
| LDAPS | `ldaps://srv-ad.inventaire.lan:636` → le **certificat de l'AC de l'AD** doit être approuvé par la VM, et le nom `srv-ad.inventaire.lan` doit se résoudre (DNS = 10.20.20.10) |

**Base installée avant le renommage des OU** (préfixe `_`, 16/12) : mettre à jour `departement.ou_ad`, sinon les employés sont refusés (« fiche, groupe ou OU de l'application manquant ») :
```bash
mariadb -u root -p inventaire < /var/www/intranet/database/migration_ou_ad_prefixe.sql
```

Installer le certificat de l'AC sur la VM :
```bash
sudo cp ca-inventaire.crt /etc/pki/ca-trust/source/anchors/ && sudo update-ca-trust
echo 'TLS_CACERT /etc/pki/tls/certs/ca-bundle.crt' | sudo tee -a /etc/openldap/ldap.conf
sudo systemctl restart php-fpm
# test hors application :
openssl s_client -connect srv-ad.inventaire.lan:636 -brief </dev/null    # doit dire « Verification: OK »
```
**LDAPS demande un certificat sur le contrôleur de domaine.** Le plus simple : installer le rôle **AD CS** (Services de certificats Active Directory) en **AC d'entreprise racine**. Le contrôleur de domaine reçoit alors automatiquement un certificat (redémarrer SRV-AD, ou `certutil -pulse`). Exporter ensuite le certificat de l'AC pour SRV-LINUX :
```powershell
certutil -ca.cert C:\ca-inventaire.cer          # puis, sous Linux :
# openssl x509 -inform DER -in ca-inventaire.cer -out ca-inventaire.crt
```

Si un employé est refusé, la raison exacte est écrite dans `storage/logs/php_errors.log` : ligne `[auth_ldap]` (refus de l'AD : réseau, certificat, mot de passe) ou ligne `[auth]` (mot de passe bon, mais fiche, groupe ou OU manquant). Voir la section 6.

---

## 4. Active Directory : représentants des partenaires (extranet)

Les représentants des organisations partenaires se connectent **aussi avec un compte AD**, rangé dans une **OU séparée du personnel** :

| Condition | Valeur attendue |
|---|---|
| OU | `OU=_Externe,DC=inventaire,DC=lan` (une sous-OU fonctionne aussi) |
| Groupe | `GG_externe`, membre **direct**. Aucun groupe du personnel (`GG_acc/ass/res/adm`) ni `GL_*` |
| Login AD | = colonne `partenaire.identifiant` : `cverhaegen`, `lfontaine` (Ludothèque du campus), `hlambert` (Les Dés Rieurs), `imoreau` (BDE, désactivée dans l'appli) |
| Mot de passe | « Changer au prochain logon » **décoché** (sinon refus `data 773`) |

L'extranet exige `OU=_Externe` **et** `GG_externe` ; l'intranet refuse tout compte de cette OU ou de ce groupe. L'organisation vient de la base (`partenaire.id_organisation`), pas de l'AD.

**Sur la VM** : l'intranet et l'extranet sont sur la **même VM**, donc le certificat de l'AC, `TLS_CACERT`, la résolution de `srv-ad.inventaire.lan`, `httpd_can_connect_ldap` et l'accès du switch vers SRV-AD en **TCP 636** (section 3) servent **aux deux sites**. Il reste seulement :
1. dans **`/var/www/extranet/app/config/env.php`** : `'AUTH_MODE' => 'ldap'` et la même `LDAP_URI` que l'intranet ;
2. appliquer la migration sur la base (si elle était déjà installée, elle garde les données) :
```bash
mariadb -u root -p inventaire < /var/www/intranet/database/migration_ad_externes.sql
```
Elle crée la table `organisation`, ajoute `partenaire.identifiant` et donne `SELECT` sur `organisation` au compte de l'extranet.

Test : se connecter sur l'extranet avec `cverhaegen`, puis `lfontaine` → les deux voient les mêmes commandes.

---

## 5. Tests après migration (10 minutes)

| # | Test | Résultat attendu |
|---|---|---|
| 1 | `https://` intra → login avec un compte AD (ex. `nbailly`) | Tableau de bord avec son rôle |
| 2 | Rester connecté, cliquer sur **Commandes**, **Stock**, **Modèles** | Pas de retour au login (sinon : piège 1) |
| 3 | `https://…/app/config/env.php` et `https://…/../database/schema.sql` | **404 / 403** (sinon : piège 2) |
| 4 | Extranet → login AD d'un représentant (ex. `cverhaegen`) → **Demander une série** de 1 boîte | Commande créée (sinon : piège 6 ou 7) |
| 4b | Extranet avec `lfontaine` (même organisation) | Voit aussi la commande de Camille ; `hlambert` ne la voit pas (404) |
| 4c | Login employé (`nbailly`) sur l'extranet, login `cverhaegen` sur l'intranet | Refusés tous les deux |
| 5 | Intra en RES → la commande apparaît → **Valider** | Statut « Validée » |
| 5b | Extranet → sur une commande, **envoyer un PDF de ~5 Mo**, puis le télécharger depuis l'intra | Le fichier s'ouvre (sinon : piège 9 ou `max_allowed_packet`) |
| 6 | Mauvais mot de passe 5 fois | Blocage 15 min, ligne `LOGIN_ECHEC` dans le journal |
| 7 | `ls -l /var/www/intranet/storage/logs/ /var/www/extranet/storage/logs/` | `php_errors.log` créé si une erreur a eu lieu (sinon : piège 5) |

---

## 6. Dépannage rapide

| Symptôme | Où regarder | Cause probable |
|---|---|---|
| Page blanche / « Erreur interne » | `storage/logs/php_errors.log`, puis `/var/log/php-fpm/www-error.log` | Message exact de l'erreur |
| `SQLSTATE[HY000] [2002]` | `getsebool httpd_can_network_connect_db`, `DB_HOST` dans `env.php`, `systemctl status mariadb` | SELinux, `DB_HOST` différent de `localhost`, ou MariaDB arrêté |
| `SQLSTATE[HY000] [1045] Access denied` | `env.php`, `SELECT user,host FROM mysql.user` | Mauvais mot de passe, ou compte créé ailleurs qu'en `@'localhost'` |
| `command denied … for table` | droits de la section 1 | Droit manquant pour le compte de ce serveur |
| Login employé refusé, `[auth_ldap] … Can't contact LDAP server (-1)` | `getent hosts srv-ad.inventaire.lan`, `openssl s_client` (section 3) | DNS, port 636 fermé, **pas de certificat sur l'AD (rôle AD CS)** ou AC non approuvée, `httpd_can_connect_ldap` |
| `[auth_ldap] … Invalid credentials (49) … data 52e` | — | Mauvais login ou mot de passe |
| `[auth_ldap] … data 773` | `Get-ADUser <login> -Properties pwdLastSet` | Mot de passe **à changer à la première connexion** (`ChangePasswordAtLogon`) |
| `[auth_ldap] … data 533` / `775` | — | Compte désactivé / verrouillé dans l'AD |
| `[auth] … fiche, groupe ou OU de l'application manquant` | section 3 | Mot de passe AD bon, mais login absent de `employe`, pas membre direct d'un `GG_`, ou hors des 4 OU |
| `[auth] … refusé sur l'extranet : compte hors de OU=_Externe ou du groupe GG_externe` | section 4 | Compte AD d'un employé utilisé sur l'extranet, ou représentant mal rangé / pas dans `GG_externe` |
| `[auth] … refusé sur l'intranet : compte externe` | section 4 | Un représentant essaie l'intranet : refus **normal** |
| `[auth] … aucune fiche partenaire` | section 4 | Compte AD externe correct, mais login absent de `partenaire.identifiant` (migration non appliquée ?) |
| Retour permanent au login | barre d'adresse | Site ouvert en `http://` au lieu de `https://` |
| `AVC denied` | `sudo ausearch -m avc -ts recent` | Règle SELinux manquante |
