# Conception — L'Inventaire

> Sources : `docs/cdcinventaire.md` (demande client) et les fichiers `docs/*.csv`.
> Version 4 : MCD, MLD, MVC et diagramme de classes, **à jour avec le code livré** (le diagramme de classes reprend les vraies classes et méthodes de `app/models/`).

## 1. MCD (Merise)

Rectangles = entités (identifiant souligné). Ellipses = associations (attribut porté sous le trait). Cardinalités Merise côté entité.

> Images générées par `outils/generer_diagrammes.py` (positions fixées à la main pour éviter les croisements). Pour modifier un diagramme : changer le script puis `python3 outils/generer_diagrammes.py`.

![MCD](diagrammes/mcd.svg)

Lecture des cardinalités :

| Association | Lecture |
|---|---|
| AVOIR | Un employé a **un seul** rôle applicatif (recopié depuis son groupe AD à chaque connexion) ; un rôle concerne 0 à n employés. |
| APPARTENIR | Un employé appartient à **un seul** département (son OU dans l'AD) ; un département compte 0 à n employés. |
| ÊTRE SITUÉ | Un matériel est situé dans **un seul** département ; un département contient 0 à n matériels. |
| ÊTRE ATTRIBUÉ | Un matériel est attribué à **0 ou 1** employé (0 = poste partagé) ; un employé reçoit 0 à n matériels. |
| COMPOSER | Un modèle contient **au moins un** élément ; un élément entre dans 0 à n modèles. `unites_par_boite` dépend du couple (modèle, élément). |
| PASSER | Une commande est passée par **un seul** partenaire (le représentant qui l'a demandée) ; un partenaire passe 0 à n commandes. |
| REPRÉSENTER | Un partenaire (représentant) représente **une seule** organisation ; une organisation a 0 à n représentants. Les droits de l'extranet se donnent **par organisation**. |
| PORTER SUR | Une commande (= une série) porte sur **un seul** modèle de boîte ; un modèle est commandé 0 à n fois. |
| ENGAGER | Dès la demande (réponse du client), une commande réserve des quantités de 0 à n éléments ; un élément est engagé dans 0 à n commandes. `quantite_engagee` dépend du couple (commande, élément). |
| VALIDER | Une commande est validée par **0 ou 1** employé de la coordination (0 = pas encore validée). |
| REMETTRE | Une commande est remise par **0 ou 1** employé de l'accueil (0 = pas encore remise). |
| CONCERNER | Un contrôle porte sur **une seule** commande ; une commande peut avoir 0 à n contrôles (un nouveau contrôle après un échec). |
| RÉALISER | Un contrôle est réalisé par **un seul** employé. |
| ÊTRE JOINT À | Un document est rattaché à **une seule** commande ; une commande a 0 à n documents. |
| DÉCRIRE | Une fiche de fabrication décrit **une seule** commande ; une commande a **0 ou 1** fiche (0 = l'atelier n'a pas encore écrit de consignes). |
| DÉPOSER / TRANSMETTRE | Un document est déposé soit par un employé, soit par un partenaire (exactement un des deux, règle vérifiée en PHP). |

## 2. MLD

Règles de passage appliquées :
- chaque entité devient une table, son identifiant devient la clé primaire ;
- association **(1,1) ou (0,1) — (0,n)** : clé étrangère du côté de la cardinalité max 1, `NULL` autorisé si la cardinalité min est 0 ;
- association **(n) — (n)** : table d'association, clé primaire composée des deux clés étrangères, plus les attributs portés (`composition_modele`, `engagement`).

Notation textuelle (PK en gras, FK précédée de `#`) :

- **role** (**id_role** (PK), code_role, libelle, groupe_ad)
- **departement** (**id_departement** (PK), code_departement, libelle, ou_ad)
- **employe** (**id_employe** (PK), code_employe, prenom, nom, fonction, identifiant, actif, derniere_connexion, #id_departement, #id_role)
- **materiel** (**id_materiel** (PK), code_materiel, type, usage, connecte_reseau, #id_departement, #id_employe)
- **organisation** (**id_organisation** (PK), nom (UNIQUE))
- **partenaire** (**id_partenaire** (PK), identifiant (UNIQUE), prenom, nom, email, mot_de_passe_hash, telephone, actif, cree_le, #id_organisation)
- **modele** (**id_modele** (PK), code_modele, nom)
- **element** (**id_element** (PK), code_element, libelle, unites_en_reserve)
- **composition_modele** (**#id_modele, #id_element** (PK composée), unites_par_boite)
- **commande** (**id_commande** (PK), code_commande, nb_boites_demandees, nb_boites_validees, statut, date_demande, date_validation, date_remise, #id_partenaire, #id_modele, #id_validateur, #id_remettant)
- **engagement** (**#id_commande, #id_element** (PK composée), quantite_engagee)
- **controle** (**id_controle** (PK), date_controle, nb_boites_controlees, nb_boites_conformes, resultat, remarque, #id_commande, #id_employe)
- **fiche_fabrication** (**id_fiche** (PK), consignes, modifie_le, #id_commande (UNIQUE))
- **document** (**id_document** (PK), titre, nom_original, contenu, type_mime, taille, visible_partenaire, depose_le, #id_commande, #id_employe, #id_partenaire)

![MLD](diagrammes/mld.svg)

**Tables techniques** (hors MCD métier) : `journal` (actions critiques, ajout seul ; sert aussi à compter les échecs de connexion pour le blocage après 5 essais), `compte_local` (développement uniquement).

## 3. MVC

![MVC](diagrammes/mvc.svg)

Parcours d'une requête, par exemple « la coordination valide la commande 12 » :

1. Le navigateur envoie `POST index.php?route=commande.valider&id=12` à `public_intranet/index.php`.
2. Le routeur découpe la route en module et action : `switch ($module)` charge `app/controllers/intranet/commande_controller.php`, puis `match ($action)` appelle la fonction `commande_valider()` (qui lit l'id avec `saisie_id($_GET, 'id')`).
3. Le contrôleur vérifie dans l'ordre : `exiger_post()`, `csrf_verifier()`, `require_role([...])`, puis la saisie. Il appelle ensuite `(new CommandeModel())->valider(12, $nbBoites, $idValidateur)`.
4. Le modèle exécute les requêtes préparées (dans une transaction) et renvoie le résultat.
5. Le contrôleur fait `flash()` puis `redirect()` (Post/Redirect/Get). La page suivante est affichée par `render('intranet/commande/show', $donnees)`, qui insère la vue dans un gabarit de `layouts/`.

| Couche | Paradigme | Où |
|---|---|---|
| Routeur | procédural (`switch`) | `public_intranet/index.php`, `public_extranet/index.php` |
| Contrôleur | procédural (fonctions `module_action()`) | `app/controllers/{intranet,extranet}/` |
| **Modèle** | **POO** (classes) | `app/models/` |
| Vue | templates PHP + Tailwind CSS (sources dans `front/`) | `app/views/` |

## 4. Diagramme de classes (UML — couche Modèle)

![Diagramme de classes](diagrammes/classes.svg)

Notions POO à savoir expliquer :

| Notion | Où elle apparaît |
|---|---|
| **Singleton** | `Database` : constructeur et `__clone()` privés, une seule instance PDO dans `self::$instance` (attribut statique, souligné en UML). |
| **Classe abstraite** | `Model` ne s'instancie pas (`new Model()` est impossible) : elle sert de base commune. |
| **Héritage** | Les 13 classes `XxxModel extends Model` récupèrent `findAll`, `findById`, `create`, `update`, `delete`, `count` sans les réécrire. Exemple extrême : `ControleModel` n'a **aucune** méthode propre, `CommandeModel` l'utilise avec le `create()` hérité. |
| **Redéfinition** | `JournalModel` redéfinit `update()` et `delete()` pour lever une exception (journal en ajout seul). |
| **Encapsulation** | `#` protected : `$db`, `query()` et `filtrer()` ne sont utilisables que par `Model` et ses filles. Le contrôleur n'écrit jamais de SQL. `-` private : `construireOrderBy()`, `CommandeModel::verifierStock()`, `ElementModel::sqlStock()`. |
| **Membres statiques et constantes** | `Database::$instance` et `getConnection()` (statiques, soulignés en UML) ; constantes de classe `CommandeModel::STATUTS_ENGAGES`, `ElementModel::QUANTITE_MAX`. |
| **Tables d'association sans classe** | `composition_modele` et `engagement` (clé primaire composée) n'ont pas de classe : elles sont lues et écrites par `ModeleModel` et `CommandeModel`, dans des requêtes avec jointures. |
| **Dépendance** | `Model` utilise `Database::getConnection()` (flèche en pointillé). |

Méthodes métier qui répondent au CDC :
- `ModeleModel::findAllAvecBoitesPossibles()` / `findPiecesAvecBoitesPossibles()` → nombre de boîtes possibles + **pièce limitante**.
- `ElementModel::findAllAvecStock()` (requête `sqlStock()`) → réservé, disponible (= réserve − quantités engagées) et alerte « stock bas ».
- `CommandeModel::creer()` → crée la commande **et** réserve ses pièces dans une même transaction (tout ou rien), avec les pièces verrouillées (`FOR UPDATE`) ; refusée si une pièce manque.
- `CommandeModel::valider()` → confirme le nombre de boîtes et recalcule les engagements à la baisse, dans une transaction.
- `CommandeModel::enregistrerControle()` → enregistre le contrôle (via `ControleModel::create()`) ; conforme → `controlee`, sinon la commande reste en préparation.
- `CommandeModel::remettre()` → remise refusée si la commande n'est pas `controlee` **ou** si son dernier contrôle n'est pas conforme (double vérification, dans une transaction).
- `CommandeModel::findAllDeLOrganisation()` / `findDetailDeLOrganisation()` / `DocumentModel::findPourOrganisation()` → ne renvoient une donnée que si elle appartient à l'**organisation** du représentant connecté (id pris dans la session).

## 5. Choix de conception

| Choix | Lien avec le CDC / justification |
|---|---|
| **COMMANDE = une série d'un seul modèle** | « Les associations doivent pouvoir demander une série. » Une association qui veut deux jeux passe deux commandes. |
| **Table `engagement`** (quantités réservées par commande) | Problème n°2 du CDC : le pion « déjà prévu pour une autre série » n'apparaissait pas dans le relevé. **Disponible = `unites_en_reserve` − somme des `quantite_engagee` des commandes en cours (demandées, validées, en préparation, contrôlées).** Les pièces sont réservées **dès la demande** (réponse n°1 du client), puis la quantité est recalculée à la validation. Elle est figée dans `engagement` : si la composition du modèle change ensuite, la commande en cours n'est pas faussée. |
| **Boîtes réalisables et pièce limitante calculées, pas stockées** | Boîtes possibles = min sur les éléments du modèle de ⌊disponible ÷ `unites_par_boite`⌋. L'élément qui donne ce minimum est la pièce limitante. Une valeur calculée ne peut pas devenir fausse. |
| **Table `controle`** | Problème n°1 : il manquait un dé. Un contrôle enregistre les boîtes contrôlées et conformes. Une commande ne peut être remise qu'après un contrôle « conforme » (règle en PHP). |
| **Bon de retrait et fiche de fabrication générés à la volée** | Ils sont construits à partir de la base, donc n'importe quel poste peut les réimprimer si le poste de préparation tombe en panne (« continuer à travailler »). Seules les **consignes d'assemblage** écrites par l'atelier sont stockées (table `fiche_fabrication`, une fiche au plus par commande : `UNIQUE (id_commande)`) ; l'auteur de chaque modification est dans le journal (`FICHE_MODIFIER`). La table `document` sert aux fichiers déposés (fichiers apportés par le partenaire, pièces internes). |
| **Fichiers stockés dans MySQL** (`document.contenu` en LONGBLOB, 10 Mo max) | L'intranet et l'extranet sont deux sites sur la VM SRV-LINUX, chacun avec **sa copie du code** (`/var/www/intranet`, `/var/www/extranet`) : un dossier local ne serait visible que d'un seul. En base, le fichier est accessible des deux, sauvegardé avec le `mysqldump` et toujours hors du dossier web (servi uniquement par le contrôleur, après vérification des droits). Les listes ne chargent jamais `contenu` : seul `findContenu()` le lit, au téléchargement. |
| **`visible_partenaire`** sur `document` | « Les fiches de fabrication restent internes » ; « le partenaire retrouve les documents de **sa propre** commande ». La requête filtre sur l'**organisation** du représentant qui a passé la commande **et** `visible_partenaire = 1`. |
| `role.groupe_ad` et `departement.ou_ad` | Font le lien avec l'Active Directory : à la connexion, le groupe AD de l'employé donne son rôle et son OU donne son département. OU préfixées par `_` (`OU=_Accueil`, `OU=_Assemblage`, `OU=_Reserve`, `OU=_Admin`). |
| **ROLE séparé du DÉPARTEMENT** | « Quand une personne change d'équipe, ses accès suivent » : groupe AD → `id_role` et OU → `id_departement` sont recopiés à chaque connexion, rien à modifier à la main dans l'application. |
| **PARTENAIRE = un compte par personne, rattaché à une ORGANISATION** | « Chacun doit pouvoir s'identifier avec son propre compte. » Chaque représentant a son compte AD dans l'OU **`_Externe`** (groupe **`GG_externe`**), `partenaire.identifiant` = son login AD. L'organisation est une **table** (et pas un texte répété) : deux représentants de la même organisation voient les mêmes commandes, et un nom mal orthographié ne peut pas créer une « fausse » organisation (3FN). |
| **Séparation intranet / extranet par l'AD** | L'extranet n'accepte qu'un compte de `OU=_Externe` **et** de `GG_externe` ; l'intranet refuse tout compte de cette OU ou de ce groupe. Un employé ne peut donc pas entrer sur l'extranet, ni un représentant sur l'intranet, même avec un mot de passe AD valide. Le groupe est fixé dans `config.php` (`LDAP_GROUPE_EXTERNES`) et l'OU se règle dans l'`env.php` du serveur (`LDAP_OU_EXTERNES`, défaut `OU=_Externe,DC=inventaire,DC=lan`) : c'est une règle de sécurité, pas une donnée modifiable depuis l'application. |
| Clé technique `INT AUTO_INCREMENT` + code métier `UNIQUE` | Le `Model` générique travaille avec un id entier ; les codes du CSV (`EMP-001`, `MOD-01`…) restent uniques et affichés. |
| Table `departement`, `emplacement` supprimé | Dans les CSV, le département se répète sur chaque ligne et `emplacement` vaut toujours son nom (39/39 lignes) : normalisation en 3FN. |
| `usage` conservé sur `materiel` | `individuel` ⇔ `id_employe` renseigné (vérifié sur les données). MySQL 8 refuse un `CHECK` sur une FK en `ON DELETE SET NULL` : règle vérifiée en PHP. |
