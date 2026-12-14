# Instructions pour Claude Code — Projet interdisciplinaire (HEH)

> À copier à la **racine** du nouveau projet. Claude Code lit ce fichier automatiquement à chaque session.

## Qui je suis et comment me parler

- Étudiant à la HEH. Projet interdisciplinaire en équipe de 4, en Scrum : **je suis Scrum Master et je m'occupe du développement**. Les autres membres s'occupent du réseau (switch), de Windows Server (AD) et du serveur Linux.
- **Réponds en français et tutoie-moi.**
- **Explique ce que tu fais de façon pédagogique** : je dois pouvoir défendre chaque ligne devant le jury. Après chaque étape, résume ce qui a été fait et pourquoi.
- Je préfère des fichiers `.md` clairs dans `docs/`.
- L'usage de l'IA doit rester **transparent** vis-à-vis des professeurs : ne m'aide jamais à le cacher.

## Les documents de référence

1. **Le cahier des charges** : le fichier `CDC*.pdf` à la racine. **Lis-le en entier avant toute chose.**
2. **Le PRD** : `docs/PRD.md`. C'est la référence de ce qu'on construit, à rédiger à partir du modèle `PRD-modele.md` du kit.
3. **La conception** : `docs/conception.md`. Il contient **uniquement** les diagrammes MCD, MLD, MVC et le diagramme de classes.

Si le CDC et le PRD se contredisent, **le CDC gagne** : signale-le-moi et mets le PRD à jour.

## Pile technique imposée

- **PHP 8.2+ sans framework**, MySQL 8, **Bootstrap 5** (CDN avec intégrité SRI). Les bibliothèques CSS sont autorisées, les frameworks interdits.
- Local : **MAMP** (Apache sur le port 8888, MySQL sur le port 8889).
  - PHP CLI : `/Applications/MAMP/bin/php/php8.5.2/bin/php`
  - Client MySQL : `/Applications/MAMP/Library/bin/mysql80/bin/mysql -uroot -proot -S /Applications/MAMP/tmp/mysql/mysql.sock`
- Production : **Ubuntu 24.04 + Apache (mod_php) + MySQL 8**. Le code doit aussi tourner en **PHP 8.3** : teste avec `/Applications/MAMP/bin/php/php8.3.30/bin/php`.
- Le shell est **zsh** : `$VAR` n'est pas découpé en plusieurs mots. Écris les arguments explicitement, sinon une commande peut échouer en silence.

## Architecture (validée par le professeur — ne pas la changer)

- **La POO uniquement dans la couche Modèle** :
  - `Database` : singleton PDO (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false`).
  - `Model` : classe **abstraite** avec le CRUD générique (`findAll`, `findById`, `create`, `update`, `delete`, `count`), `query()` préparée, `filtrer()` (liste blanche des colonnes) et `ORDER BY` validé.
  - **Une classe par table** (`XxxModel extends Model`) avec `$table`, `$primaryKey` et `$colonnes`, plus les requêtes propres à la table.
- **Contrôleurs = des FONCTIONS** nommées `module_action()`, un fichier par module dans `app/controllers/intranet/` ou `app/controllers/extranet/`.
- **Routeur = un `switch`** dans `public_intranet/index.php` et `public_extranet/index.php`. **Pas de classe Router.**
  - URL : `index.php?route=module.action&id=N`
  - Actions : `index`, `show`, `create` (GET), `store` (POST), `edit` (GET), `update` (POST), `delete` (POST).
- **Vues** : `render($vue, $donnees, $gabarit)` fait `extract()`, puis `ob_start()`, puis insère la vue dans un gabarit de `app/views/layouts/`. **`e()` autour de tout ce qui est affiché.**
- **Seuls `public_intranet/` et `public_extranet/` sont accessibles** par le navigateur. `.htaccess` à la racine : `Require all denied`.

```
app/config  app/models  app/controllers/{intranet,extranet}  app/helpers
app/views/{layouts,intranet,extranet,erreurs}
public_intranet/  public_extranet/  storage/{documents,logs}/
database/  docs/  deploy/  outils/
```

### Partir du squelette MoviCity (gain de temps énorme)

Le projet MoviCity (`/Applications/MAMP/htdocs/soloprojetinter`) a exactement cette architecture, testée et sécurisée. **Récupère-y le socle générique au lieu de le réécrire**, puis adapte-le au nouveau sujet :

| Fichier(s) MoviCity | Ce qu'il faut adapter |
|---|---|
| `app/models/Database.php`, `app/models/Model.php` | rien |
| `app/helpers/*.php` | les codes de rôle si ils changent |
| `app/config/config.php`, `app/config/env.exemple.php` | nom de la base, noms de session, paramètres AD |
| `app/views/layouts/*`, `app/views/erreurs/erreur.php`, `public_*/assets/css/app.css` | nom, couleurs, menu |
| `public_intranet/index.php`, `public_extranet/index.php` | **vider** les `case` des modules MoviCity |
| `app/controllers/intranet/auth_controller.php`, `app/controllers/intranet/dashboard_controller.php` | auth : rien si AD ; tableau de bord : à refaire |
| `app/controllers/extranet/auth_controller.php` | si l'extranet a des comptes externes |
| `.htaccess`, `public_*/.htaccess`, `deploy/`, `outils/test_ldap.php`, `.gitignore`, `.gitattributes` | noms de domaine, chemins |

**Ne copie pas** les modèles, contrôleurs et vues **métier** de MoviCity (véhicules, plannings…). Ils servent seulement de **modèles d'écriture** pour les nouveaux modules.

## Conception (Merise)

- **MCD** : entités, attributs, associations (des verbes), **cardinalités Merise** (`0,1`, `1,1`, `0,n`, `1,n`). **Jamais de pattes de corbeau**, aucune clé étrangère.
- **MLD** : tables, clés primaires (soulignées ou marquées PK), clés étrangères (marquées FK), **tables d'association pour les liens N-N**. Il s'obtient en appliquant les règles de passage au MCD.
- **Chaque entité a un identifiant.**
- Pièges Mermaid :
  - pour le MLD, utilise `classDiagram` avec des cardinalités entre guillemets (`A "1,1" --> "0,n" B : fk`) ;
  - écris les types **sans parenthèses** (`VARCHAR` et non `VARCHAR(50)`) ;
  - pas de `array|null` ;
  - `<<abstract>>` sur sa propre ligne.
- **Fais valider la conception avant de coder.**

## Base de données

- `database/schema.sql` :
  - `DROP TABLE IF EXISTS`, `CREATE DATABASE IF NOT EXISTS`, InnoDB `utf8mb4` ;
  - contraintes nommées (`pk_`, `fk_`, `uq_`, `ck_`).
  - ⚠️ MySQL 8 **refuse un CHECK sur une colonne de clé étrangère** qui a `ON UPDATE CASCADE` ou `ON DELETE SET NULL` : utilise `ON UPDATE RESTRICT`, ou vérifie la règle en PHP.
- `database/seed.sql` : données de test **réexécutables** (`TRUNCATE` puis `INSERT`), avec dates relatives (`CURDATE()`) pour que le planning soit toujours « actuel ».
- `database/seed_dev_comptes_locaux.sql` : mots de passe de développement, **jamais en production** (exclus de `git archive` par `.gitattributes`).
- `database/donnees_reference.sql` : le strict nécessaire pour la production (rôles, pôles, catégories, premier administrateur).

## Sécurité (obligatoire dans chaque module)

- **Injection SQL** : requêtes préparées uniquement, jamais de concaténation de valeurs.
- **XSS** : `e()` sur tout affichage, plus un en-tête CSP.
- **CSRF** : `csrf_champ()` dans chaque formulaire POST, `csrf_verifier()` dans chaque action POST.
- **Droits** :
  - `exiger_post()` puis `require_role([...])` au début de chaque action sensible ;
  - les droits se vérifient **dans le contrôleur**. Cacher un bouton ne suffit pas.
- **Validation côté serveur** de chaque champ. En cas d'erreur, réafficher le formulaire avec le code 422, les erreurs sous les champs et la saisie conservée.
- **Post/Redirect/Get**, avec message flash.
- **Session** : HttpOnly, SameSite=Strict, Secure en production, `session_regenerate_id` à la connexion, déconnexion après 30 min d'inactivité.
- **Connexion** :
  - blocage après 5 échecs en 15 minutes ;
  - message d'erreur identique que le compte existe ou non ;
  - `password_verify` même quand le compte n'existe pas (temps de réponse constant).
- **Envoi de fichiers** :
  - extension **et** type réel vérifiés (`finfo`) ;
  - nom de stockage aléatoire, rangé hors du dossier web ;
  - téléchargement uniquement via un contrôleur.
- **Journal** des actions critiques, en ajout seul.
- **Erreurs** : détail dans `storage/logs/`, page générique à l'écran en production.

## Authentification

- **Intranet** : Active Directory par **LDAPS**.
  - Bind avec `login@domaine` (UPN), en refusant un mot de passe vide.
  - Groupe AD → rôle, OU → pôle, recopiés dans la fiche à chaque connexion.
  - `AUTH_MODE = local` (table `compte_local`) pour le développement uniquement. **`prod` + `local` doit être refusé** par `config.php`.
- **Extranet** (comptes externes) : e-mail + `password_hash`.

## Git

- **Une branche locale par fonctionnalité** (`feature/xxx`), créée depuis `develop`. On y commit, puis `git merge --no-ff` dans `develop`.
- `main` reçoit `develop` aux étapes stables.
- **JAMAIS de push, de dépôt GitHub ni de pull request**, sauf si je le demande explicitement.
- Messages de commit **en français**.
- **Aucune signature de Claude dans les commits** : pas de ligne `Co-Authored-By: Claude …` ni d'autre mention de l'IA dans les messages. Les commits sont à mon nom uniquement.
- **Petits commits**, un par étape logique (pas tout un module d'un coup).

## Tester avant de dire « fini »

Après chaque module :
1. `php -l` sur les fichiers modifiés.
2. Tests HTTP avec `curl` (cookie de session par rôle) :
   - codes attendus par rôle (200 / 403 / redirection) ;
   - erreurs de validation (422) ;
   - CSRF manquant (403) ;
   - GET sur une action POST (405) ;
   - **zéro erreur PHP** dans les pages (chercher `<b>Warning`, `<b>Fatal`, `<b>Deprecated`).
3. Vérifier l'effet en base avec une requête SQL.
4. **Remettre les données de test** (`seed.sql` + `seed_dev_comptes_locaux.sql`).
5. Dis-moi clairement **ce qui a été testé et ce qui ne l'a pas été**.

## Ordre de travail

1. Lire le CDC, puis rédiger `docs/PRD.md` et **me le faire valider**.
2. Conception (MCD, MLD, MVC, classes) et **validation**.
3. `schema.sql` + `seed.sql`, importés dans MAMP.
4. Socle récupéré de MoviCity, puis `Model` et les classes filles (testées).
5. Connexion, puis modules par ordre de priorité du PRD (une branche chacun).
6. Extranet.
7. Déploiement (`deploy/`), puis documentation, puis audit de sécurité.

Pour une décision qui change le contenu (règle métier floue, choix d'architecture), **demande-moi**. Pour le reste, choisis la solution standard et dis-le-moi.
