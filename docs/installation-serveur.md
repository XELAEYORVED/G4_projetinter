# Installation sur les serveurs AlmaLinux — fiche pour l'équipe système

But : que la migration MAMP → serveurs se passe **sans surprise**.
Ce document dit **ce dont l'application a besoin** ; la façon de configurer les serveurs reste votre choix.

| Serveur | IP | Rôle pour l'application |
|---|---|---|
| SRV-AD | 10.20.20.10 | Connexion des employés (LDAPS, port 636) |
| SRV-DB | 10.20.20.20 | **MariaDB**, base `inventaire` |
| SRV-INTRA | 10.20.20.30 | Apache + PHP, dossier `public_intranet/` |
| SRV-EXTRA (DMZ) | 10.20.30.10 | Apache + PHP, dossier `public_extranet/` |

---

## ⚠️ Les 9 pièges qui font planter la migration (à lire en premier)

| # | Piège | Symptôme si on l'oublie | Solution |
|---|---|---|---|
| 1 | **HTTPS obligatoire** : en prod, le cookie de session est `Secure` | La connexion « réussit » mais on revient **toujours sur la page de login** | `dnf install mod_ssl` (crée un certificat auto-signé) et accéder en `https://` |
| 2 | `DocumentRoot` sur la **racine du projet** | `app/`, `env.php`, `database/` lisibles depuis le navigateur | `DocumentRoot` = `…/public_intranet` (ou `public_extranet`) |
| 3 | Pas de `app/config/env.php` | L'appli essaie MySQL en `root/root` sur 127.0.0.1:8889 (valeurs MAMP) → erreur 500 | Copier `env.exemple.php` en `env.php` et le remplir |
| 4 | **SELinux** bloque Apache vers MariaDB / l'AD | Erreur 500, `Permission denied` / `SQLSTATE[HY000] [2002]` | `setsebool -P httpd_can_network_connect_db on` (+ `httpd_can_connect_ldap on` sur l'intra **et** l'extra) |
| 5 | `storage/` pas inscriptible | En prod l'erreur est **masquée** et le journal d'erreurs ne s'écrit pas → impossible de déboguer | Propriétaire `apache` + contexte SELinux `httpd_sys_rw_content_t` |
| 6 | Compte MariaDB extranet **sans `LOCK TABLES`** | Tout marche… sauf **« Demander une série »** → 500 (`SELECT with locking clause command denied`) | Voir les droits exacts en section 1 (testé) |
| 7 | Représentants partenaires absents de l'AD, ou flux DMZ → AD fermé | « Identifiant ou mot de passe incorrect » sur l'extranet | Comptes dans `OU=Externe` + `GG_externe`, pare-feu SRV-EXTRA → SRV-AD en TCP 636, certificat de l'AC sur SRV-EXTRA (section 4) |
| 8 | Employés AD mal placés | « Identifiants incorrects » alors que le mot de passe AD est bon | Login AD = colonne `identifiant`, membre direct de `GG_acc` / `GG_ass` / `GG_res` / `GG_adm`, rangé dans la bonne OU (section 3) |
| 9 | Limite d'envoi de PHP (**2 Mo** par défaut sur AlmaLinux) | Un document de 3 à 10 Mo est refusé (« fichier trop volumineux ») alors que l'appli accepte 10 Mo | `upload_max_filesize = 10M`, `post_max_size = 12M` (section 2) |

---

## 1. SRV-DB (MariaDB)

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
CREATE USER 'inventaire_intra'@'10.20.20.30' IDENTIFIED BY 'mot_de_passe_long_1';
GRANT SELECT, INSERT, UPDATE, DELETE ON inventaire.* TO 'inventaire_intra'@'10.20.20.30';

-- Extranet (DMZ) : uniquement ce dont il a besoin
CREATE USER 'inventaire_extra'@'10.20.30.10' IDENTIFIED BY 'mot_de_passe_long_2';
GRANT SELECT ON inventaire.partenaire         TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT ON inventaire.organisation       TO 'inventaire_extra'@'10.20.30.10';
GRANT UPDATE (mot_de_passe_hash) ON inventaire.partenaire TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT ON inventaire.modele             TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT ON inventaire.composition_modele TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT ON inventaire.element            TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT ON inventaire.employe            TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT ON inventaire.controle           TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT, INSERT ON inventaire.commande   TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT, INSERT ON inventaire.engagement TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT, INSERT ON inventaire.journal    TO 'inventaire_extra'@'10.20.30.10';
GRANT SELECT, INSERT ON inventaire.document   TO 'inventaire_extra'@'10.20.30.10';   -- le partenaire envoie / télécharge ses documents
-- Indispensable : la demande d'une série verrouille les pièces (SELECT … FOR UPDATE)
-- pour que deux partenaires ne réservent pas les mêmes. LOCK TABLES autorise le verrou, PAS la modification.
GRANT LOCK TABLES ON inventaire.* TO 'inventaire_extra'@'10.20.30.10';
```
> **Testé le 15/12** avec toutes les features (commandes, documents, bon de retrait) : tout fonctionne avec ces droits.
> Le compte extranet ne peut **pas** : modifier le stock ou un statut, lire `compte_local` ni `fiche_fabrication`,
> modifier / supprimer un document, effacer le journal, supprimer une table.
>
> Les documents sont stockés **dans la base** (LONGBLOB, 10 Mo max) : `max_allowed_packet` doit valoir **au moins 16M**.
> MariaDB 10.11 a **16M par défaut** : testé avec un document de 9,9 Mo → OK. Pour garder de la marge, mettre `32M` (voir ci-dessous).

**Réseau** :
- MariaDB doit écouter sur le réseau. Dans `/etc/my.cnf.d/mariadb-server.cnf`, section `[mysqld]` :
  ```ini
  bind-address       = 0.0.0.0
  max_allowed_packet = 32M
  ```
  puis `sudo systemctl restart mariadb`.
- Pare-feu : le port **3306 ouvert seulement** pour 10.20.20.30 et 10.20.30.10 :
```bash
firewall-cmd --permanent --add-rich-rule='rule family="ipv4" source address="10.20.20.30" port port="3306" protocol="tcp" accept'
firewall-cmd --permanent --add-rich-rule='rule family="ipv4" source address="10.20.30.10" port port="3306" protocol="tcp" accept'
firewall-cmd --reload
```
- Développé sous MySQL 8.0 (MAMP), installé sous MariaDB 10.11 : le SQL n'utilise **aucune syntaxe propre à MySQL 8**
  (collation `utf8mb4_unicode_ci` et pas `utf8mb4_0900_ai_ci`, pas de `VALUES ROW()`, pas de JSON…), d'où la compatibilité.

---

## 2. SRV-INTRA et SRV-EXTRA (Apache + PHP)

**Paquets** : `httpd mod_ssl php php-fpm php-mysqlnd php-mbstring` + **`php-ldap` sur l'intra**. PHP **8.3** (testé en 8.3).
Vérifier : `php -m | grep -E 'pdo_mysql|mbstring|ldap'`.

**Copier le code** (depuis un poste avec le dépôt) — l'archive exclut automatiquement `docs/` et `seed_dev_comptes_locaux.sql` :
```bash
git archive --format=tar.gz -o inventaire.tar.gz develop
# sur le serveur :
sudo mkdir -p /var/www/inventaire && sudo tar -xzf inventaire.tar.gz -C /var/www/inventaire
```

**VirtualHost HTTPS** (exemple intra ; extra = même chose avec `public_extranet`) :
```apache
<VirtualHost *:443>
    ServerName intranet.inventaire.lan
    DocumentRoot /var/www/inventaire/public_intranet
    SSLEngine on
    SSLCertificateFile    /etc/pki/tls/certs/localhost.crt
    SSLCertificateKeyFile /etc/pki/tls/private/localhost.key
    <Directory /var/www/inventaire/public_intranet>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
<VirtualHost *:80>
    ServerName intranet.inventaire.lan
    Redirect permanent / https://intranet.inventaire.lan/
</VirtualHost>
```
(`localhost.crt` = certificat auto-signé créé par `mod_ssl` ; un certificat de l'AD est mieux si vous avez le temps.)

**`app/config/env.php`** (une copie différente par serveur) :
```bash
cd /var/www/inventaire/app/config
sudo cp env.exemple.php env.php && sudo nano env.php     # DB_USER / DB_PASS du bon compte
sudo chown root:apache env.php && sudo chmod 640 env.php
```
- Intra : `DB_USER = inventaire_intra`, `AUTH_MODE = ldap`, `APP_ENV = prod`.
- Extra : `DB_USER = inventaire_extra`, `APP_ENV = prod` (pas d'AD : la ligne LDAP est ignorée).
- **Ne jamais mettre `APP_ENV = dev` en prod** : les erreurs SQL s'afficheraient aux visiteurs.

**Droits de fichiers + SELinux** :
```bash
sudo chown -R root:apache /var/www/inventaire
sudo chown -R apache:apache /var/www/inventaire/storage
sudo semanage fcontext -a -t httpd_sys_rw_content_t '/var/www/inventaire/storage(/.*)?'
sudo restorecon -Rv /var/www/inventaire
sudo setsebool -P httpd_can_network_connect_db on      # les deux serveurs
sudo setsebool -P httpd_can_connect_ldap on            # SRV-INTRA seulement
sudo firewall-cmd --permanent --add-service=http --add-service=https && sudo firewall-cmd --reload
sudo systemctl enable --now php-fpm httpd
```

**Taille des envois** (documents jusqu'à 10 Mo) — sur les deux serveurs :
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
| OU → département | `OU=Accueil`, `OU=Assemblage`, `OU=Reserve`, `OU=Admin` (directement sous `DC=inventaire,DC=lan` ; une sous-OU fonctionne aussi) |
| Groupes locaux `GL_*` | **ignorés par l'appli** (AGDLP : ils servent aux droits sur les partages de fichiers) |
| `admin.app` | rangé dans `OU=Admin`, membre de `GG_adm` |
| LDAPS | `ldaps://srv-ad.inventaire.lan:636` → le **certificat de l'AC de l'AD** doit être approuvé par SRV-INTRA, et le nom `srv-ad.inventaire.lan` doit se résoudre (DNS = 10.20.20.10) |

Installer le certificat de l'AC sur SRV-INTRA :
```bash
sudo cp ca-inventaire.crt /etc/pki/ca-trust/source/anchors/ && sudo update-ca-trust
echo 'TLS_CACERT /etc/pki/tls/certs/ca-bundle.crt' | sudo tee -a /etc/openldap/ldap.conf
sudo systemctl restart php-fpm
# test hors application :
openssl s_client -connect srv-ad.inventaire.lan:636 -brief </dev/null    # doit dire « Verification: OK »
```
**LDAPS demande un certificat sur le contrôleur de domaine.** Le plus simple : installer le rôle **AD CS** (Services de certificats Active Directory) en **AC d'entreprise racine**. Le contrôleur de domaine reçoit alors automatiquement un certificat (redémarrer SRV-AD, ou `certutil -pulse`). Exporter ensuite le certificat de l'AC pour SRV-INTRA :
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
| OU | `OU=Externe,DC=inventaire,DC=lan` (une sous-OU fonctionne aussi) |
| Groupe | `GG_externe`, membre **direct**. Aucun groupe du personnel (`GG_acc/ass/res/adm`) ni `GL_*` |
| Login AD | = colonne `partenaire.identifiant` : `cverhaegen`, `lfontaine` (Ludothèque du campus), `hlambert` (Les Dés Rieurs), `imoreau` (BDE, désactivée dans l'appli) |
| Mot de passe | « Changer au prochain logon » **décoché** (sinon refus `data 773`) |

L'extranet exige `OU=Externe` **et** `GG_externe` ; l'intranet refuse tout compte de cette OU ou de ce groupe. L'organisation vient de la base (`partenaire.id_organisation`), pas de l'AD.

**Sur SRV-EXTRA (DMZ)**, comme sur SRV-INTRA (section 3) :
1. pare-feu : **uniquement** SRV-EXTRA (10.20.30.10) → SRV-AD (10.20.20.10) en **TCP 636** ; rien d'autre de la DMZ vers le LAN ;
2. certificat de l'AC installé (`update-ca-trust`) et `TLS_CACERT` dans `/etc/openldap/ldap.conf` ;
3. `srv-ad.inventaire.lan` résolu : `getent hosts srv-ad.inventaire.lan` ;
4. `setsebool -P httpd_can_connect_ldap on` ;
5. `env.php` : `AUTH_MODE => 'ldap'` et `LDAP_URI` comme sur l'intra.

Test : `openssl s_client -connect srv-ad.inventaire.lan:636 -verify_hostname srv-ad.inventaire.lan -brief </dev/null` → « Verification: OK ».

**Base déjà installée** : appliquer la migration (garde les données) :
```bash
mysql -u root -p inventaire < database/migration_ad_externes.sql
```
Elle crée la table `organisation`, ajoute `partenaire.identifiant` et donne `SELECT` sur `organisation` au compte de l'extranet.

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
| 7 | `ls -l /var/www/inventaire/storage/logs/` | `php_errors.log` créé si une erreur a eu lieu (sinon : piège 5) |

---

## 6. Dépannage rapide

| Symptôme | Où regarder | Cause probable |
|---|---|---|
| Page blanche / « Erreur interne » | `storage/logs/php_errors.log`, puis `/var/log/php-fpm/www-error.log` | Message exact de l'erreur |
| `SQLSTATE[HY000] [2002]` | `getsebool httpd_can_network_connect_db`, pare-feu SRV-DB | SELinux ou port 3306 fermé |
| `SQLSTATE[HY000] [1045] Access denied` | `env.php`, `SELECT user,host FROM mysql.user` | Mauvais mot de passe ou mauvaise IP dans `'user'@'IP'` |
| `command denied … for table` | droits de la section 1 | Droit manquant pour le compte de ce serveur |
| Login employé refusé, `[auth_ldap] … Can't contact LDAP server (-1)` | `getent hosts srv-ad.inventaire.lan`, `openssl s_client` (section 3) | DNS, port 636 fermé, **pas de certificat sur l'AD (rôle AD CS)** ou AC non approuvée, `httpd_can_connect_ldap` |
| `[auth_ldap] … Invalid credentials (49) … data 52e` | — | Mauvais login ou mot de passe |
| `[auth_ldap] … data 773` | `Get-ADUser <login> -Properties pwdLastSet` | Mot de passe **à changer à la première connexion** (`ChangePasswordAtLogon`) |
| `[auth_ldap] … data 533` / `775` | — | Compte désactivé / verrouillé dans l'AD |
| `[auth] … fiche, groupe ou OU de l'application manquant` | section 3 | Mot de passe AD bon, mais login absent de `employe`, pas membre direct d'un `GG_`, ou hors des 4 OU |
| `[auth] … refusé sur l'extranet : compte hors de OU=Externe ou du groupe GG_externe` | section 4 | Compte AD d'un employé utilisé sur l'extranet, ou représentant mal rangé / pas dans `GG_externe` |
| `[auth] … refusé sur l'intranet : compte externe` | section 4 | Un représentant essaie l'intranet : refus **normal** |
| `[auth] … aucune fiche partenaire` | section 4 | Compte AD externe correct, mais login absent de `partenaire.identifiant` (migration non appliquée ?) |
| Retour permanent au login | barre d'adresse | Site ouvert en `http://` au lieu de `https://` |
| `AVC denied` | `sudo ausearch -m avc -ts recent` | Règle SELinux manquante |
