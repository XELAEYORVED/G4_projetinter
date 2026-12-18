# Journal de bord — Alexandre Devroye

> **Projet** : L'Inventaire, intranet + extranet PHP (HEH, BAC2, groupe 4)
> **Équipe** : Devroye Alexandre, Nauts Nicolas, Keyaert Aurélien, Degand Edouard, Huvenne Tom
> **Mon rôle** : développement de la base de données, architecture de l'application, gestion du dépôt GitHub et développement PHP
> **Période** : du lundi 14 au vendredi 18 décembre 2026

Ce journal retrace, jour par jour, **ce que j'ai fait, pourquoi je l'ai fait et comment je l'ai vérifié**.
Il est construit à partir de l'historique Git du projet. Mon usage de l'IA est détaillé à part, dans `JournalA/JournalIA_Devroye.md`.

---

## Ma part dans le projet en chiffres

| | |
|---|---|
| **Commits** (hors fusions) | **81** sur la semaine |
| **Fusions de branches** dans `develop` | **40**, une branche par sujet |
| **Base de données** | **15 des 16 tables** conçues par moi (MCD → MLD → SQL), plus les données de test et la migration AD |
| **Fichiers PHP du back-end** | **28 sur 39** créés par moi : tout le socle (connexion à la base, modèles, helpers, configuration) et la majorité des contrôleurs |
| **Lignes de code** | **≈ 3 800** lignes de PHP et de SQL dans les fichiers que j'ai créés |

Pour situer mon travail : Nicolas a fait le switch, les vues en Tailwind et les modules journal, parc, documents et fiche de fabrication ; Aurélien a fait le Windows Server et l'Active Directory.

---

## Vue d'ensemble de la semaine

| Jour | Thème principal | Commits |
|---|---|:---:|
| Lundi 14/12 | Conception, base de données, socle de l'application, module commandes | 39 |
| Mardi 15/12 | Extranet, stock, tableau de bord, modèles de jeux, installation serveur, AD | 29 |
| Mercredi 16/12 | Partenaires dans l'AD (organisations), UML et README à jour | 13 |
| Jeudi 17/12 | Évaluation : compréhension du code et de l'architecture | — |
| Vendredi 18/12 | Présentation au client et remise du dossier | — |

---

## Lundi 14/12 — Conception, base de données et socle

🕘 **≈ 10 h 50 → 16 h 50** · 39 commits

Le lundi matin, il n'existait **rien** : pas de dépôt, pas de base, pas de code. Le soir, l'application tournait, avec la connexion et le cycle complet d'une commande.

### 1. Mise en place du dépôt GitHub
- Création de l'arborescence du projet : `app/` (le code), `public_intranet/` et `public_extranet/` (les deux sites), `database/`, `docs/`.
- `.gitignore` pour ne jamais envoyer de secrets ni de fichiers inutiles sur GitHub.
- Règle de travail pour toute la semaine : **une branche `feature/xxx` par sujet**, de petits commits, fusion dans `develop` avec `--no-ff`. L'historique montre ainsi clairement qui a fait quoi et quand.

### 2. Conception (avant d'écrire la moindre ligne de code)
- **MCD** (modèle conceptuel, notation Merise) : les entités du métier (commande, pièce, modèle de jeu, partenaire, employé…) et leurs liens, avec les cardinalités.
- **MLD** (modèle logique) : la traduction en tables, avec clés primaires et clés étrangères.
- **Schéma MVC** et **diagramme de classes** : comment le code est découpé (Modèle = accès à la base, Vue = affichage, Contrôleur = logique de la page).
- **Matrice des droits** : pour chaque page, quel rôle (accueil, atelier, réserve, admin, partenaire) peut la voir ou agir.
- Tout est justifié dans `docs/conception.md` et `docs/navigation.md`.

> **Pourquoi la conception d'abord ?** Si la base est mal pensée, il faut tout refaire ensuite. La valider avant de coder évite de perdre des heures.

### 3. Base de données
- `schema.sql` : les tables avec leurs **contraintes nommées** (clés étrangères, unicité, valeurs autorisées). La base refuse elle-même les données incohérentes.
- `seed.sql` : les **données réelles du client** (fichiers CSV des pièces et des jeux), plus des partenaires et des commandes fictives pour tester. Le fichier peut être relancé autant de fois que nécessaire.
- `seed_dev_comptes_locaux.sql` : les comptes de test, **séparés** pour ne jamais partir en production.

### 4. Socle de l'application (le « moteur » sur lequel tout le reste repose)
| Élément | Rôle |
|---|---|
| `config.php` | réglages différents en développement (MAMP sur mon Mac) et en production (serveur AlmaLinux) |
| `Database.php` | **une seule** connexion à la base par page (patron *singleton*), avec PDO |
| `Model.php` | classe mère de tous les modèles : lire, ajouter, modifier, supprimer, sans réécrire le SQL à chaque fois |
| Helpers | outils communs : sessions sécurisées, jeton **CSRF**, affichage des vues, validation des formulaires, contrôle des droits, journal des actions |
| Routeurs | `public_intranet/index.php` et `public_extranet/index.php` envoient chaque URL vers le bon contrôleur |
| Connexion | par l'**Active Directory** en production, par un compte local en développement |

### 5. Module commandes (le cœur du métier)
Une commande suit un cycle : **demandée → validée → en préparation → contrôlée → remise** (ou annulée).
J'ai codé chaque étape :
- la **réserve** valide la demande, dans une *transaction* : soit tout est enregistré, soit rien ;
- l'**atelier** passe la commande en préparation, puis fait le **contrôle qualité** (conforme, ou retour en préparation) ;
- l'**accueil** remet le lot au partenaire et les pièces **sortent du stock** ;
- une **annulation** libère les pièces réservées.

### Décision importante
- **Réponse n° 1 du client** : les pièces doivent être réservées **dès la demande**, pas à la validation. J'ai adapté la création, la validation et la fiche de commande en conséquence.

### Vérifications
- `php -l` sur les fichiers PHP : aucune erreur de syntaxe.
- Parcours complet d'une commande, de la demande à la remise.
- Contrôle en base : stock, quantité réservée et quantité libre restent cohérents.

---

## Mardi 15/12 — Modules métier, extranet et serveur

🕘 **≈ 8 h 20 → 17 h 00** · 29 commits · *évaluation de l'infrastructure ce jour-là*

### 1. Extranet (le site des partenaires)
- Un partenaire peut **demander une série de boîtes de jeu**. L'application calcule combien de boîtes sont possibles avec le stock et indique la **pièce limitante** (celle qui manque en premier).
- Il suit l'**état de ses commandes**.
- Les pièces sont **réservées automatiquement** à la demande.

### 2. Gestion du stock
- `ElementModel` calcule pour chaque pièce : stock total, quantité réservée, quantité **libre**.
- **Alerte de stock bas** quand une pièce passe sous son seuil.
- Fiche d'une pièce, **entrée de stock** (réception) et **correction après inventaire**.

### 3. Tableau de bord par rôle
Chaque employé voit en arrivant **ce qu'il doit traiter en premier** : la réserve voit les demandes à valider, l'atelier les lots à assembler, l'accueil les lots à remettre, et chacun voit le stock bas.

### 4. Modèles de jeux
- Liste des jeux avec le nombre de boîtes possibles.
- Fiche d'un jeu : sa composition (quelles pièces, combien) et un **simulateur** (« si je veux 20 boîtes, que me manque-t-il ? »).

### 5. Commandes
- **Recherche** par code de commande ou par organisation.
- **Réponse n° 4 du client** : seul l'atelier peut faire le contrôle qualité. J'ai modifié les droits dans le code et dans la matrice des droits.

### 6. Organisation du travail à deux sur le code
- J'ai écrit `docs/collaboration.md` : comment installer le projet, l'architecture à respecter et **qui code quelle feature**. Nicolas et moi avons pu coder en même temps sans nous gêner.

### 7. Serveur et Active Directory
- **Fiche d'installation serveur** : ce dont l'application a besoin (PHP, extensions, droits sur les dossiers, limite d'envoi de fichiers) et les **droits MySQL minimaux**, testés.
- Passage et test sous **MariaDB 10.11**, la base installée sur le serveur AlmaLinux.
- Branchement sur l'**AD réel d'Aurélien** : le groupe (`GG_acc`, `GG_ass`, `GG_res`, `GG_adm`) donne le rôle dans l'application, l'OU donne le département.
- **Raison des refus de l'AD** enregistrée dans le journal (jamais le mot de passe), pour pouvoir diagnostiquer.

### Problème rencontré
- **La connexion LDAPS était refusée par l'AD.** Cause : il manquait le rôle AD CS, qui fournit le certificat nécessaire au chiffrement. J'ai documenté la solution et les codes d'erreur de l'AD.

### Documentation
- **README** du projet : fonctionnalités, architecture, installation, sécurité.
- Diagramme de classes **mis à jour pour correspondre exactement au code livré**.

### Vérifications
- Connexion avec un compte de test pour chaque rôle.
- Un rôle qui ouvre une page interdite reçoit bien une erreur **403**.
- Installation testée sous MariaDB.

---

## Mercredi 16/12 — Partenaires dans l'AD et finitions

🕘 **≈ 8 h 15 → 15 h 10** · 13 commits · *évaluation intermédiaire des configurations serveur ce jour-là*

### 1. Les organisations partenaires
Une même association peut avoir plusieurs représentants. J'ai donc :
- créé la table **`organisation`** et relié chaque représentant à son organisation ;
- écrit un **script de migration** pour mettre à jour une base déjà installée sans tout recréer ;
- fait en sorte qu'un représentant voie **toutes les commandes et tous les documents de son organisation**, et **seulement** ceux-là ;
- affiché **qui a passé chaque commande**.

### 2. Connexion des partenaires par l'Active Directory
- Les représentants se connectent maintenant aussi par l'AD (`OU=_Externe`, groupe `GG_externe`), comme les employés.
- Noms corrigés pour correspondre exactement à l'AD réel.

### 3. Documentation à jour
- MCD, MLD et diagramme de classes mis à jour avec l'organisation.
- Schéma MVC conforme au code réel.
- README : équipe, fiche technique, commandes d'installation.
- Journal IA des 14 et 15 décembre.

### 4. Gestion du dépôt
- Fusion du travail de l'équipe dans `develop` (OU avec préfixe `_`, installation sur une seule VM Linux).

### Vérifications
- Connexion d'un représentant externe.
- Un partenaire **ne voit que les données de son organisation**.

---

## Jeudi 17/12 — Évaluation du code et de l'architecture

### Préparation
- Relecture de l'architecture MVC et du chemin d'une requête : **routeur → contrôleur → modèle → vue**.
- Lien entre le MLD et les classes modèles.
- Révision des protections de sécurité : requêtes préparées (injection SQL), jeton CSRF, contrôle des droits sur chaque page, échappement des affichages (XSS).

---

## Vendredi 18/12 — Présentation client et remise du dossier

### Programme
- Démonstration d'un parcours complet : demande d'un partenaire → validation → préparation → contrôle → remise.
- Remise du dossier de projet sur Moodle avant 17 h.

---

## Bilan

| | |
|---|---|
| ✅ **Ce qui a bien marché** | conception validée avant de coder · une branche par feature et un historique Git propre · `collaboration.md` pour coder en parallèle avec Nicolas |
| ⚠️ **Difficultés** | mise en place du LDAPS avec l'AD · règles métier modifiées en cours de semaine par les réponses du client, à reporter dans la base, le code et la documentation |
| 📚 **Ce que j'ai appris** | concevoir une base complète avec Merise · structurer une application PHP en MVC sans framework · gérer un dépôt Git à plusieurs · relier une application web à un Active Directory |
