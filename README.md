# L'Inventaire

Application web de **gestion du stock de pièces de jeux de société et des commandes de séries** :
un **intranet** pour les employés (accueil, atelier d'assemblage, réserve, administration)
et un **extranet** pour les partenaires (associations, équipes du campus) qui demandent des boîtes.

Projet interdisciplinaire BAC2 HEH, groupe 4, décembre 2026 :
Devroye Alexandre, Nauts Nicolas, Keyaert Aurélien, Degand Edouard, Huvenne Tom.

| | |
|---|---|
| **Langage** | PHP 8.3, sans framework, architecture MVC |
| **Base de données** | MariaDB 10.11 (MySQL 8 en local) |
| **Authentification** | Active Directory `inventaire.lan` par LDAPS |
| **Serveur** | AlmaLinux 10, Apache, HTTPS |
| **Front** | Tailwind CSS compilé, servi en local |

---

## Sommaire

1. [Fonctionnalités](#1-fonctionnalités)
2. [Rôles et droits](#2-rôles-et-droits)
3. [Architecture](#3-architecture)
4. [Arborescence](#4-arborescence)
5. [Installation en local (MAMP)](#5-installation-en-local-mamp)
6. [Mise en production](#6-mise-en-production)
7. [Sécurité](#7-sécurité)
8. [Front](#8-front)
9. [Méthode de travail (Git)](#9-méthode-de-travail-git)
10. [Documentation](#10-documentation)
11. [Équipe](#11-équipe)

---

## 1. Fonctionnalités

### Intranet (employés, connexion par l'Active Directory)

| Module | Ce qu'il permet |
|---|---|
| **Tableau de bord** | ce que chaque rôle doit traiter en premier : demandes à valider, lots à assembler, contrôles à faire, lots à remettre, stock bas, dernières actions |
| **Commandes** | liste filtrable par statut, recherche par code ou par organisation, fiche détaillée |
| **Cycle d'une commande** | `demandée → validée → en préparation → contrôlée → remise` (ou `annulée`) |
| **Contrôle qualité** | conforme / non conforme, réservé à l'atelier |
| **Stock** | pièces, stock en réserve, réservé, disponible ; entrées et corrections |
| **Modèles** | composition d'un jeu, nombre de boîtes réalisables, **pièce limitante**, simulateur « puis-je faire N boîtes ? » |
| **Fiche de fabrication** | consignes d'assemblage d'une commande |
| **Bon de retrait** | document imprimable pour la remise du lot |
| **Documents** | envoi et téléchargement de fichiers liés à une commande |
| **Journal** | historique des connexions et des actions critiques (admin) |
| **Parc informatique** | inventaire du matériel en lecture seule (admin) |

### Extranet (représentants des partenaires, compte AD externe)

Chaque représentant voit les commandes de **son organisation** (passées par lui ou par un collègue).

| Module | Ce qu'il permet |
|---|---|
| **Accueil** | modèles disponibles et nombre de boîtes possibles |
| **Demander une série** | choix du modèle et du nombre de boîtes ; les pièces sont **réservées immédiatement** |
| **Mes commandes** | suivi de l'avancement, documents partagés, bon de retrait |

### Règles métier principales

- Les pièces sont **réservées dès la demande**, dans une transaction (`SELECT … FOR UPDATE`) : deux demandes simultanées ne peuvent pas réserver les mêmes pièces.
- **Stock disponible** = stock en réserve − pièces réservées par les commandes en cours (demandée, validée, en préparation, contrôlée).
- Une commande annulée garde son historique, mais ses pièces sont libérées.
- **Alerte** quand un modèle ne peut plus être produit qu'en moins de **5 boîtes**.
- Un lot n'est remis que si son **dernier contrôle est conforme** ; un contrôle non conforme le renvoie en préparation.

---

## 2. Rôles et droits

| Rôle | Qui | Connexion |
|---|---|---|
| `ACC` | Accueil et remises | AD, groupe `GG_acc`, OU `_Accueil` |
| `ATL` | Atelier d'assemblage | AD, groupe `GG_ass`, OU `_Assemblage` |
| `RES` | Réserve et coordination | AD, groupe `GG_res`, OU `_Reserve` |
| `ADM` | Administrateur de l'application | AD, groupe `GG_adm`, OU `_Admin` |
| `PAR` | Partenaire | extranet : compte AD dans `OU=_Externe`, groupe `GG_externe` |

| Action | ACC | ATL | RES | ADM | PAR |
|---|:-:|:-:|:-:|:-:|:-:|
| Voir les commandes | ✔ | ✔ | ✔ | ✔ | les siennes |
| Demander une série | | | | | ✔ |
| Valider une commande | | | ✔ | ✔ | |
| Passer en préparation / contrôler | | ✔ | | ✔ | |
| Modifier la fiche de fabrication | | ✔ | | ✔ | |
| Remettre le lot | ✔ | | | ✔ | |
| Bon de retrait | ✔ | | ✔ | ✔ | les siennes |
| Annuler | | | ✔ | ✔ | |
| Stock : entrées et corrections | | | ✔ | ✔ | |
| Journal, parc informatique | | | | ✔ | |

Matrice complète : `docs/navigation.md`. Les droits sont vérifiés **dans chaque contrôleur** (`require_role`), pas seulement en cachant les boutons.

---

## 3. Architecture

**PHP 8.3 sans framework**, MariaDB / MySQL, architecture **MVC** :

```
Navigateur
   │  index.php?route=commande.valider&id=5
   ▼
public_intranet/index.php ── routeur : switch (module) + match (action)
   │
   ▼
Contrôleur = FONCTION        commande_valider()          app/controllers/intranet/
   │  exiger_post → csrf_verifier → require_role → validation (422) → PRG
   ▼
Modèle = CLASSE              CommandeModel extends Model  app/models/
   │  requêtes préparées via Database (singleton PDO)
   ▼
Vue                          render('intranet/commande/show', $donnees)   app/views/
      extract() + ob_start() + gabarit ; e() sur tout affichage
```

| Couche | Choix |
|---|---|
| **Modèles** (seule couche en POO) | `Database` : singleton PDO. `Model` : classe **abstraite** avec le CRUD générique (`findAll`, `findById`, `create`, `update`, `delete`, `count`). Une classe fille par table (`CommandeModel`, `ElementModel`…). Chargement par `spl_autoload_register`. |
| **Contrôleurs** | fonctions `module_action()`, un fichier par module et par site |
| **Routeur** | un `switch` dans chaque `index.php` ; URL `?route=module.action&id=N` ; action inconnue → 404 |
| **Vues** | PHP + gabarits (`app/views/layouts/`) ; `e()` = `htmlspecialchars` |
| **Configuration** | `app/config/config.php` lit `app/config/env.php` (propre à chaque machine, **jamais sur Git**) |

### Infrastructure cible

| Serveur | IP | Rôle |
|---|---|---|
| SRV-AD (VLAN 20) | 10.20.20.10 | Windows Server : AD `inventaire.lan`, DNS, DHCP, LDAPS (AD CS) |
| SRV-LINUX (VLAN 30, DMZ) | 10.20.30.10 | Apache + PHP 8.3 — **extranet** |
| | 10.20.30.20 | Apache + PHP 8.3 — **intranet** |
| | locale | MariaDB 10.11, joignable seulement depuis la VM (`127.0.0.1`) |
| PC-ADMIN (VLAN 10) | 10.20.10.50 | Administration et copie des sauvegardes |

Une seule VM AlmaLinux porte les deux sites et la base. Chaque site a **sa propre adresse IP** : le switch filtre par adresse, il ouvre l'intranet aux postes des employés (VLAN 40, 50, 60) et l'extranet aux partenaires (VLAN 80).

Plan d'adressage complet : `docs/switch/plan_adressage.md`.

---

## 4. Arborescence

```
app/
  config/          config.php, env.exemple.php (env.php : local, non versionné)
  models/          Database, Model + une classe par table
  controllers/     intranet/ et extranet/ : fonctions module_action()
  helpers/         auth, csrf, session, view, form, journal, upload
  views/           layouts/, partials/, intranet/, extranet/, impression/, erreurs/
public_intranet/   DocumentRoot de l'intranet : index.php + assets/
public_extranet/   DocumentRoot de l'extranet : index.php + assets/
database/          schema.sql, seed.sql, seed_dev_comptes_locaux.sql (dev uniquement),
                   migration_*.sql (bases déjà installées sur le serveur)
storage/logs/      journal d'erreurs PHP (non versionné)
front/             sources Tailwind (compilées dans public_*/assets/)
docs/              conception, diagrammes, guides
```

Seuls `public_intranet/` et `public_extranet/` sont accessibles par le navigateur ; un `.htaccess` à la racine bloque le reste (`Require all denied`).

---

## 5. Installation en local (MAMP)

**Prérequis** : MAMP (Apache 8888, MySQL 8889), PHP 8.3.

1. Cloner le dépôt dans `/Applications/MAMP/htdocs/` et passer sur `develop` :
   ```bash
   git clone <url-du-dépôt> G4_projetinter && cd G4_projetinter && git checkout develop
   ```
2. Créer la base et les données de test :
   ```bash
   my() { /Applications/MAMP/Library/bin/mysql80/bin/mysql -uroot -proot -S /Applications/MAMP/tmp/mysql/mysql.sock "$@"; }
   my < database/schema.sql
   my < database/seed.sql
   my < database/seed_dev_comptes_locaux.sql
   ```
   (une fonction plutôt qu'une variable : zsh ne découpe pas `$MYSQL` en plusieurs mots)
3. Pas besoin d'`env.php` en local : les valeurs par défaut de `config.php` correspondent à MAMP (`dev`, connexion `local`, base `inventaire`, root/root).
4. Ouvrir :
   - intranet : <http://localhost:8888/G4_projetinter/public_intranet/>
   - extranet : <http://localhost:8888/G4_projetinter/public_extranet/>

**Comptes de test** (mot de passe indiqué en tête de `database/seed_dev_comptes_locaux.sql`) :

| Login | Rôle |
|---|---|
| `ccollet` | Accueil |
| `jrolin` | Atelier |
| `nbailly` | Réserve |
| `admin.app` | Administrateur |
| `cverhaegen`, `lfontaine` | Partenaires de la Ludothèque du campus (extranet) |
| `hlambert` | Partenaire des Dés Rieurs (extranet) |

Pour remettre les données à zéro : relancer `seed.sql` puis `seed_dev_comptes_locaux.sql`.

---

## 6. Mise en production

Guide complet, testé sous AlmaLinux 10 / MariaDB 10.11 : **`docs/installation-serveur.md`**.

En résumé :
1. **Paquet** : `git archive --format=zip --prefix=inventaire/ -o inventaire.zip develop`. `.gitattributes` exclut automatiquement `docs/`, `front/`, `seed_dev_comptes_locaux.sql` et les fichiers de développement.
2. **Base (sur SRV-LINUX)** : MariaDB limité à `127.0.0.1`, importer `schema.sql` puis `seed.sql` (**jamais** `seed_dev`), créer deux comptes `@'localhost'` à droits minimaux (`inventaire_intra`, `inventaire_extra`).
3. **Sites web (sur SRV-LINUX)** : **deux copies du code**, `/var/www/intranet` et `/var/www/extranet`, chacune avec son `env.php` (son compte MariaDB). Un VirtualHost par adresse IP : `10.20.30.20` → `public_intranet/`, `10.20.30.10` → `public_extranet/`. **HTTPS obligatoire**, `APP_ENV=prod`, `AUTH_MODE=ldap`, `DB_HOST=localhost`, SELinux (`httpd_can_network_connect_db`, `httpd_can_connect_ldap`), `storage/` accessible en écriture.
4. **AD** : OU `OU=_Accueil`, `OU=_Assemblage`, `OU=_Reserve`, `OU=_Admin` (départements) et `OU=_Externe` (partenaires, réglable par `LDAP_OU_EXTERNES` dans `env.php`), comptes membres **directs** des groupes `GG_*`, logins identiques à `employe.identifiant`, certificat de l'AC installé sur SRV-LINUX pour le LDAPS.
5. **Tests après migration** : section 5 du guide.

En production, `APP_ENV=prod` + `AUTH_MODE=local` est **refusé** au démarrage, les erreurs ne sont jamais affichées (elles vont dans `storage/logs/php_errors.log`).

---

## 7. Sécurité

| Risque | Protection |
|---|---|
| Injection SQL | requêtes **préparées** partout (`EMULATE_PREPARES = false`), liste blanche pour `ORDER BY`, `%` et `_` échappés dans les recherches |
| XSS | `e()` sur tout affichage + en-tête **Content-Security-Policy** |
| CSRF | jeton aléatoire dans chaque formulaire POST, vérifié par `hash_equals` ; cookie `SameSite=Strict` |
| Accès non autorisé | `require_role()` dans chaque contrôleur (403), `exiger_post()` sur les actions qui modifient (405) |
| Saisie invalide | validation serveur, formulaire réaffiché avec les erreurs (422) |
| Vol de session | cookie HttpOnly, Secure en prod, nouvel identifiant à la connexion, déconnexion après 30 min d'inactivité |
| Force brute | blocage après 5 échecs en 15 min ; même message et même temps de réponse que le compte existe ou non |
| Mots de passe | AD par **LDAPS** (intranet et extranet) ; mot de passe vide refusé (bind anonyme) ; `password_hash` uniquement en développement |
| Séparation intranet / extranet | l'extranet n'accepte que `OU=_Externe` + `GG_externe`, l'intranet refuse ces comptes ; données filtrées par **organisation** dans la requête SQL (404 sinon) |
| Fichiers envoyés | taille limitée, extension **et** type réel (`finfo`) vérifiés, téléchargement via un contrôleur uniquement |
| Traçabilité | journal des connexions et actions critiques, en ajout seul ; raison des refus de l'AD notée sans le mot de passe |
| Compromission de l'extranet (DMZ) | compte MariaDB à **droits minimaux** : ni modification du stock, ni lecture des comptes, aucune suppression |
| Fuite de secrets | `env.php` hors Git ; aucun mot de passe de serveur dans le dépôt |

---

## 8. Front

- **Tailwind CSS** (bibliothèque CSS), mode clair / sombre, police Inter, logo SVG.
- Tout est servi par le serveur lui-même (`public_*/assets/`) : le site fonctionne **sans accès Internet**.
- Le CSS compilé est **commité** : pas de Node.js sur les serveurs.
- Pour modifier le style (développement uniquement) :
  ```bash
  npm install
  npm run build      # ou : npm run dev (recompilation automatique)
  ```

---

## 9. Méthode de travail (Git)

- `main` : versions stables. `develop` : intégration.
- **Une branche par fonctionnalité** (`feature/commandes`, `feature/stock`, `feature/dashboard`…), créée depuis `develop`, fusionnée avec `git merge --no-ff`.
- Petits commits, messages **en français**.
- Avant chaque fusion : `php -l` sur les fichiers modifiés, tests de toutes les pages avec chaque rôle, aucune erreur PHP.
- Jamais de `push --force` : en cas de refus, fusionner d'abord `origin/develop`.

---

## 10. Documentation

| Fichier | Contenu |
|---|---|
| `docs/cdcinventaire.md` | cahier des charges du client |
| `docs/reponses_client.md` | réponses du client aux questions de l'équipe |
| `docs/conception.md` + `docs/diagrammes/` | MCD, MLD, MVC, diagramme de classes, navigation |
| `docs/navigation.md` | rôles, pages, matrice complète des droits |
| `docs/collaboration.md` | répartition des fonctionnalités et avancement |
| `docs/installation-serveur.md` | mise en production, pièges, tests, dépannage |
| `docs/ windowserv/` | Windows Server / AD : configuration, organigramme, script de création des comptes (`create_user.ps1`) |
| `docs/switch/` | configuration du switch, plan d'adressage, schéma réseau, tests, cahier de bord |
| `docs/csv/` | données de départ fournies par le client (pièces, modèles, employés, matériel) |
| `docs/journal_ia_nicolas.md` | journal d'utilisation de l'IA de Nicolas (switch et site web) |

---

## 11. Équipe

| Membre | Domaine | Responsabilité |
|---|---|---|
| **Devroye Alexandre** | Développement | intranet, extranet, base de données, intégration |
| **Nauts Nicolas** | Développement, réseau | journal, parc, documents, fiche de fabrication, bon de retrait ; switch, VLAN, plan d'adressage |
| **Keyaert Aurélien** | Windows Server | Active Directory, DNS, AD CS (LDAPS) |
| **Degand Edouard** | Linux | serveur AlmaLinux (intranet, extranet, base de données) |
| **Huvenne Tom** | Linux | serveur AlmaLinux (intranet, extranet, base de données) |
