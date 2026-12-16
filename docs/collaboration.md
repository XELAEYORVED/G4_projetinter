# Collaboration — L'Inventaire (à lire par chaque Claude Code de l'équipe)

> **Pour qui ?** Les assistants Claude Code d'**Alexandre** et de **Nicolas**, qui codent le site en parallèle.
> **Comment l'utiliser ?** Au début de chaque session, dis à ton Claude : *« Lis `docs/collaboration.md` avant de coder »*.
> Ce fichier est **la source commune** : quand une feature change d'état, on met à jour le tableau de la section 8 **dans le même commit**.

---

## 1. Le projet en bref

**L'Inventaire** est un atelier qui assemble de petites séries de jeux de société pour des associations du campus.
Projet HEH BAC2, équipe de 4, semaine du 14 au 18/12/2026 (démo **vendredi 18**, dossier Moodle à 17 h).

| | Intranet | Extranet |
|---|---|---|
| Pour qui | employés : accueil (`ACC`), atelier (`ATL`), réserve (`RES`), admin (`ADM`) | partenaires (associations) |
| Dossier web | `public_intranet/` | `public_extranet/` |
| Connexion | Active Directory `inventaire.lan` (LDAPS) ; en dev : table `compte_local` | Active Directory (LDAPS), compte dans `OU=_Externe` + `GG_externe` ; en dev : `partenaire.mot_de_passe_hash` |
| Serveur prod | SRV-LINUX, IP 10.20.30.20 | SRV-LINUX, IP 10.20.30.10 (DMZ) |

Une seule VM **AlmaLinux 10** (Apache + PHP 8.3) : SRV-LINUX, avec la base MariaDB locale commune (deux comptes à droits différents).

**Documents de référence** (dans `docs/`) : `cdcinventaire.md` (cahier des charges), `reponses_client.md` (réponses du client — **elles priment**), `conception.md` (MCD, MLD, MVC, classes), `navigation.md` (pages + **matrice des droits**), `plan_adressage.md`.

---

## 2. Installer le projet en local (MAMP)

1. Cloner le dépôt dans `htdocs` de MAMP (ex. `/Applications/MAMP/htdocs/G4_projetinter`), puis `git switch develop`.
2. Démarrer MAMP : Apache port **8888**, MySQL port **8889**, utilisateur `root` / `root`.
3. Importer la base (macOS ; sous Windows, adapter le chemin de `mysql`) :
   ```
   mysql -uroot -proot -S /Applications/MAMP/tmp/mysql/mysql.sock < database/schema.sql
   mysql -uroot -proot -S /Applications/MAMP/tmp/mysql/mysql.sock inventaire < database/seed.sql
   mysql -uroot -proot -S /Applications/MAMP/tmp/mysql/mysql.sock inventaire < database/seed_dev_comptes_locaux.sql
   ```
   Sur macOS, le client est `/Applications/MAMP/Library/bin/mysql80/bin/mysql`.
4. **Aucun `env.php` n'est nécessaire en local** : `app/config/config.php` a des valeurs par défaut pour MAMP (`APP_ENV=dev`, `AUTH_MODE=local`, base `inventaire`).
5. Ouvrir :
   - intranet : http://localhost:8888/G4_projetinter/public_intranet/
   - extranet : http://localhost:8888/G4_projetinter/public_extranet/

**Comptes de test** (mot de passe **`Lukaku09`** pour tous) :

| Identifiant | Rôle |
|---|---|
| `nbailly` | RES — Réserve et coordination |
| `jrolin` | ATL — Atelier (responsable) |
| `ccollet` | ACC — Accueil et remises |
| `admin.app` | ADM — Administrateur |
| `camille.verhaegen@ludo-campus.test` | partenaire (extranet) |
| `hugo.lambert@desrieurs.test` | partenaire (extranet) |
| `ines.moreau@bde-info.test` | partenaire **désactivé** (connexion refusée) |

> ⚠️ 5 mauvais mots de passe en 15 min bloquent le compte : réimporter `seed.sql` vide le journal et débloque.

---

## 3. Architecture (imposée par le professeur — NE PAS la changer)

```
Navigateur → public_intranet/index.php (ROUTEUR : switch sur le module)
               → app/controllers/intranet/xxx_controller.php  (FONCTIONS xxx_action())
                   → app/models/XxxModel.php                  (CLASSES, POO, PDO)
                   → render('intranet/xxx/vue', [...])         (VUES PHP + gabarit, Tailwind CSS)
```

- **POO uniquement dans les modèles** :
  - `Database` = singleton PDO (`Database::getConnection()`).
  - `Model` = classe **abstraite** avec le CRUD générique : `findAll($orderBy)`, `findById`, `create`, `update`, `delete`, `count`, plus `query($sql, $params)` (requête préparée) et `filtrer()` (liste blanche `$colonnes`).
  - **Une classe par table** : `class XxxModel extends Model` avec `$table`, `$primaryKey`, `$colonnes`.
- **Contrôleurs = fonctions** nommées `module_action()`, un fichier par module.
- **Routeur = `switch ($module)`** + `match ($action)` dans `public_*/index.php`. **Pas de classe Router.**
- **URL** : `index.php?route=module.action&id=N`. Actions : `index`, `show`, `create` (GET), `store` (POST), `edit` (GET), `update` (POST), `delete` (POST), plus des actions métier en POST (`valider`, `remettre`…).
- **Vues** : `render($vue, $donnees, $gabarit)` ; gabarits dans `app/views/layouts/` (`intranet`, `extranet`, `simple`).
- PHP **8.2+**, compatible **8.3**, `declare(strict_types=1);` en tête de chaque fichier PHP. Pas de framework PHP ; front en Tailwind CSS compilé (voir « Front » ci-dessous).

### Fichiers existants à connaître

| Fichier | Rôle |
|---|---|
| `app/helpers/view.php` | `e()`, `render()`, `url()`, `redirect()`, `flash()`, `afficher_erreur($code)`, `exiger_post()` |
| `app/helpers/csrf.php` | `csrf_champ()` (dans chaque formulaire POST), `csrf_verifier()` |
| `app/helpers/auth.php` | `employe_connecte()`, `a_le_role([...])`, `require_role([...])`, `partenaire_connecte()` |
| `app/helpers/form.php` | `saisie()`, `saisie_id()`, `f_classe()`, `f_erreur()`, `f_valeur()`, `f_selected()`, `date_fr()`, `date_heure_fr()`, `fil_ariane()` |
| `app/helpers/journal.php` | `journaliser('ACTION', 'cible#id', 'détails')` |
| `app/models/CommandeModel.php` | statuts (`STATUTS`, `STATUTS_ENGAGES`), `creer()`, `valider()`, `enregistrerControle()`, `remettre()`, `changerStatut()`, `findPieces()`, `sqlStatutsEngages()` |
| `app/models/ModeleModel.php` | `findAllAvecBoitesPossibles()`, `findPiecesAvecBoitesPossibles()` (pièce limitante) |
| `app/models/ElementModel.php` | `findAllAvecStock()`, `findAvecStock($id)` (stock, réservé, libre, alerte), `compterAlertes()`, `ajouterStock()`, `corrigerStock()` |

**Module de référence à imiter** : `app/controllers/intranet/commande_controller.php` + `app/views/intranet/commande/`.

### Front (Tailwind CSS, mode sombre, animations)

- **Sources** dans `front/` : `front/app.css` (design system : couleurs, composants `.btn`, `.card`, `.badge-*`, `.input`, `.table`, `.alert-*`…) et `front/js/` (`theme.js`, `app.js`, `impression.js`).
- **Compiler** (Node 18+, une seule fois `npm install`) :
  - `npm run build` : génère `public_intranet/assets/` et `public_extranet/assets/` (CSS minifié, JS, police Inter) ;
  - `npm run dev` : recompile à chaque modification d'une vue ou de `front/`.
- Les fichiers générés de `public_*/assets/` **sont commités** (les serveurs n'ont pas Node). **Ne jamais les modifier à la main** : modifier `front/`, puis `npm run build`, puis commiter les deux.
- **Une classe Tailwind ajoutée dans une vue n'existe dans le CSS qu'après `npm run build`.**
- **Composants à réutiliser** dans les vues : `page-header` / `page-title`, `card` + `card-body`, `btn btn-primary|secondary|ghost|danger…`, `badge badge-<couleur>` (les couleurs de `CommandeModel::STATUTS`), `label` + `input` + `help`, `table-wrap` + `table table-hover`, `alert alert-<type>`, `empty`.
- **Icônes** : `icone('commandes')`, `icone('alerte', 'size-5')` (`app/helpers/view.php`, liste des noms dans la fonction).
- **Logo** : `logo('size-9')` (SVG en ligne : attaquant qui célèbre, numéro 9 ; prend la couleur du texte) ; fichier `front/img/logo.svg` (aussi utilisé comme favicon).
- **Animations** : `anim-entree` + `style="--i:N"` (apparition en cascade), `anim-lignes` sur une table, `data-compteur="42"` (compteur animé). Les transitions entre pages sont automatiques (CSS `@view-transition`). Tout est coupé si le système demande de réduire les animations.
- **Confirmation** avant une action destructive : `<button data-dialog-open="id">` + `<dialog class="dialog" id="id">` (voir `bouton_suppression()` dans `app/helpers/form.php`).
- **Couleurs** : interface neutre (noir / gris), la couleur est réservée à l'information (statuts, alertes). Utiliser `bg-surface`, `text-fg`, `text-muted`, `border-line` (elles changent avec le thème clair / sombre) plutôt que `bg-white` / `text-gray-*`.
- CSP : **aucun JavaScript dans les vues** (ni `<script>` en ligne, ni `onclick`) : tout passe par `front/js/app.js` et des attributs `data-*`.

---

## 4. Règles métier (déjà codées — à respecter)

- Une **commande** = une série d'**un seul modèle**. Cycle :
  `demandee → validee → en_preparation → controlee → remise` ; `annulee` possible avant la remise.
- **Pièces réservées dès la demande** (réponse n°1 du client) : table `engagement` (`quantite_engagee` par pièce).
  À la validation, la réserve confirme un nombre de boîtes ≤ demandé → engagements recalculés à la baisse.
- **Disponible d'un élément** = `unites_en_reserve` − somme des `quantite_engagee` des commandes au statut
  `demandee`, `validee`, `en_preparation` ou `controlee`. **Toujours calculé, jamais stocké.**
  Utiliser `CommandeModel::sqlStatutsEngages()` pour ne pas réécrire la liste des statuts.
- **Contrôle** du lot complet : conforme seulement si toutes les boîtes validées sont conformes ; sinon retour en préparation.
- **Remise** : uniquement si le **dernier** contrôle est conforme ; `unites_en_reserve` diminue des quantités engagées.
- **Annulation** : les pièces sont libérées (le statut `annulee` ne compte plus dans le disponible).
- Le **partenaire** voit la quantité confirmée et ses documents, **jamais** la fiche de fabrication (réponse 13).
- **Fiche de fabrication** : l'atelier la modifie, l'accueil la lit (réponse 15).
- **Stock** : entrées et corrections par la **réserve** (réponse 8) ; **alerte de stock bas** demandée (réponse 12).

---

## 5. Sécurité — le motif de CHAQUE action

```php
function module_action(): void
{
    exiger_post();                      // 405 si GET (seulement pour les actions qui modifient)
    csrf_verifier();                    // 403 si jeton absent ou faux
    require_role(['RES', 'ADM']);       // 403 si mauvais rôle — voir docs/navigation.md
    $id = saisie_id($_GET, 'id');       // null si pas un entier ≥ 1 → afficher_erreur(404)
    // validation serveur de chaque champ → si erreur : réafficher le formulaire en 422,
    //   erreurs sous les champs (f_classe / f_erreur), saisie conservée
    // appel du modèle (transaction si plusieurs écritures liées)
    journaliser('MODULE_ACTION', 'table#' . $id, 'détails');
    flash('success', '…');
    redirect('module.show', ['id' => $id]);   // Post/Redirect/Get
}
```

- SQL : **requêtes préparées uniquement** (`:marqueur`), jamais de valeur concaténée.
- Affichage : **`e()` autour de toute valeur**. CSP active : **pas de JavaScript inline** (`onclick`, `<script>` dans la page).
- Droits vérifiés **dans le contrôleur** ; cacher un bouton (`a_le_role()` dans la vue) ne suffit pas.
- Extranet : l'id du partenaire vient **toujours de la session** (`partenaire_connecte()['id']`), et chaque lecture filtre `AND id_partenaire = :p` (anti-IDOR → 404).
- Fichiers envoyés : extension **et** type réel (`finfo`), 10 Mo max, stockés en **LONGBLOB** dans `document`, téléchargés via un contrôleur.

---

## 6. Tester avant de dire « fini »

1. `php -l` sur chaque fichier modifié (PHP 8.3).
2. `curl` avec un cookie de session par rôle : 200 / 302 / **403** (mauvais rôle, CSRF) / **404** / **405** (GET sur POST) / **422** (validation).
3. Aucune erreur PHP dans les pages (`<b>Warning`, `<b>Fatal`, `<b>Deprecated`).
4. Vérifier l'effet en base avec une requête SQL.
5. **Réimporter** `seed.sql` puis `seed_dev_comptes_locaux.sql` après les tests.
6. Dire clairement ce qui a été testé et ce qui ne l'a pas été.

---

## 7. Git à deux — comment ne pas se marcher dessus

- **Une branche par feature** : `feature/xxx`, créée depuis `develop` **à jour** :
  `git switch develop && git pull origin develop && git switch -c feature/xxx`
- **Petits commits**, un par étape logique, messages **en français** (`stock : entrée de stock par la réserve`).
  **Pas de ligne `Co-Authored-By`** dans les messages.
- Pour livrer : `git switch develop && git pull origin develop && git merge --no-ff feature/xxx && git push origin develop`.
  Si le push est refusé : `git pull origin develop` (fusion), on règle les conflits, on reteste, puis on repousse. **Jamais de `--force`.**
- **Ne jamais pousser** : `env.php`, `CLAUDE.md`, `points-cles.md` (déjà dans `.gitignore`).
- Chaque étudiant tient **son propre journal IA** (historique des prompts) : c'est un livrable.

### Fichiers partagés (risque de conflit) — règles

| Fichier | Règle |
|---|---|
| `public_intranet/index.php`, `public_extranet/index.php` | Ajouter **un nouveau `case`** pour son module, au-dessus du commentaire `// --- Modules à venir`. Ne pas modifier les `case` des autres. |
| `app/views/layouts/intranet.php` (menu `$menu`) | Ajouter **une ligne** pour son module. |
| `app/models/CommandeModel.php` | Propriété d'**Alexandre**. Besoin d'une méthode ? L'ajouter **à la fin de la classe** et le noter en section 9. |
| `database/schema.sql`, `database/seed.sql` | Une modification de table = **prévenir l'autre** (section 9) + mettre à jour `docs/conception.md`. |
| `app/helpers/*` | Ne pas changer la signature d'une fonction existante ; on peut en **ajouter**. |

Conflit simple sur une liste (deux `case` ou deux lignes de menu ajoutés en même temps) : **garder les deux**.

---

## 8. Répartition et état des features

> Mettre à jour ce tableau dans le commit qui démarre ou termine une feature.

| Feature (branche) | Contenu | Rôles | Qui | État |
|---|---|---|---|---|
| socle, base, conception | MVC, connexion intra/extra, schéma, données de test | — | Alexandre | ✅ fait |
| `feature/commandes` | liste, fiche, valider, préparer, contrôler, remettre, annuler | RES/ATL/ACC/ADM | Alexandre | ✅ fait |
| `feature/extranet-commandes` | le partenaire demande une série et suit ses commandes | partenaire | Alexandre | ✅ fait |
| `feature/stock` | liste des éléments (stock, réservé, libre), **entrée / correction de stock**, **alerte stock bas** | tous / RES | Alexandre | ✅ fait |
| `feature/dashboard` | tableau de bord par rôle (à valider, à préparer, à remettre, alertes) | tous | Alexandre | ✅ fait |
| `feature/modeles` | liste des modèles, composition, boîtes possibles, pièce limitante, **simulateur** | tous | Alexandre | ✅ fait |
| `feature/fiche-fabrication` | fiche de fabrication (ATL modifie, ACC lit, partenaire jamais) + **bon de retrait** imprimable | ATL / ACC | Nicolas | ✅ fait |
| `feature/documents` | envoi / téléchargement de fichiers d'une commande (intranet + extranet), visibilité partenaire | tous / partenaire | Nicolas | ✅ fait |
| `feature/journal` | consultation du journal (filtres action / date) | ADM | Nicolas | ✅ fait |
| `feature/parc` | liste du matériel informatique (CSV) en lecture seule | ADM | Nicolas | ✅ fait |

**Ajustements** : ~~contrôle réservé à l'atelier (réponse 4)~~ ✅ fait (ATL + ADM seulement) ; conservation 1 an + archivage (réponse 18) — à répartir ; clients réguliers prioritaires (réponse 2) — attente du client.

### Points de départ pour les features de Nicolas

- **Fiche de fabrication / bon de retrait** : les données existent déjà (`CommandeModel::findDetail()` et `findPieces()` donnent le modèle, le nombre de boîtes et les pièces). Si la fiche doit stocker des informations modifiables par l'atelier, il faut une **nouvelle table** (à ajouter dans `schema.sql` + `conception.md`, prévenir Alexandre). Ajouter un lien depuis `app/views/intranet/commande/show.php`.
- **Documents** : la table `document` existe déjà (`contenu LONGBLOB`, `visible_partenaire`, `id_commande`, `id_employe` OU `id_partenaire`). Constante `UPLOAD_TAILLE_MAX` et `UPLOAD_TYPES_AUTORISES` dans `config.php`. Côté serveur PHP : `upload_max_filesize = 10M`, `post_max_size = 12M` ; MySQL : `max_allowed_packet ≥ 16M`.
- **Journal** : `JournalModel` existe déjà (table `journal`, ajout seul). Il faut juste une méthode de lecture filtrée + la page ADM.
- **Parc** : table `materiel` déjà remplie (39 lignes du CSV) ; créer `MaterielModel` + une page en lecture seule.

---

## 9. Messages entre nous (le plus récent en haut)

> Chaque Claude écrit ici ce que l'autre doit savoir : nouvelle méthode partagée, changement de table, problème rencontré.
> Format : `- **AAAA-MM-JJ — Prénom** : message`

- **2026-12-15 — Alexandre** : `docs/installation-serveur.md` = ce dont l'appli a besoin sur AlmaLinux (pour l'équipe système). Droits MySQL du compte extranet **testés** : il faut `LOCK TABLES` (sinon « Demander une série » plante à cause du `FOR UPDATE`). Les droits pour `document` et `fiche_fabrication` (features de Nicolas) y sont ajoutés.
- **2026-12-15 — Nicolas** : `feature/journal`, `feature/parc`, `feature/documents` et `feature/fiche-fabrication` fusionnées.
  - **Nouvelle table `fiche_fabrication`** (`id_fiche`, `consignes`, `modifie_le`, `#id_commande` UNIQUE) dans `schema.sql` + `seed.sql` (une fiche pour CMD-2026-0003) + `conception.md` + diagrammes MCD/MLD régénérés → **réimporter `schema.sql` puis les deux seeds**.
  - Routes intranet : `journal.index` (ADM, filtres action / employé / dates), `materiel.index` (ADM, lecture seule), `document.store|download|visibilite|delete`, `fiche.show` (ACC/ATL/RES/ADM) et `fiche.update` (ATL/ADM, POST), `bon.show` (ACC/RES/ADM, lot `controlee` ou `remise`). Extranet : `document.store|download`, `bon.show` (ses commandes). Matrice des droits mise à jour dans `navigation.md`.
  - **Petites modifications dans tes fichiers** (une ligne chacune, commentées `feature/documents (Nicolas)`) : clé `documents` dans `commande_afficher_fiche()` (intranet) et dans `commande_show()` (extranet) ; `require` du bloc documents à la fin des deux vues `commande/show.php` ; boutons « Fiche de fabrication » / « Bon de retrait » à côté du statut dans ces vues.
  - Nouveaux fichiers partagés : `app/helpers/upload.php` (vérification extension + `finfo`, téléchargement), `taille_fichier()` ajoutée à la fin de `form.php`, gabarit `layouts/impression.php`, `assets/js/impression.js` (bouton Imprimer sans JS inline) et règles `@media print` à la fin des deux `app.css`.
  - Actions journalisées : `DOCUMENT_DEPOSER`, `DOCUMENT_VISIBILITE`, `DOCUMENT_SUPPRIMER`, `FICHE_MODIFIER`.
- **2026-12-15 — Alexandre** : `feature/modeles` fusionnée. Routes `modele.index`, `modele.show&id=N[&nb=X]` (simulateur en GET, ne réserve rien). `ModeleModel::findAllAvecBoitesPossibles()` renvoie maintenant aussi `nb_pieces` et `id_piece_limitante`. Pour la fiche de fabrication : `ModeleModel::findPiecesAvecBoitesPossibles($idModele)` donne la composition d'un jeu.
- **2026-12-15 — Alexandre** : `feature/dashboard` fusionnée. Le tableau de bord (`dashboard_controller.php`) affiche des blocs par rôle ; pour l'ADM il lit `JournalModel::findRecents(8)` (lecture seule, **sans modifier `JournalModel`**). Nouvelle recherche `commande.index&q=texte` (code ou organisation). Si vous ajoutez un bloc au tableau de bord (ex. documents récents), ajoutez une clé dans `$donnees` et un `<?php if (... !== null) ?>` dans la vue, comme les autres blocs.
- **2026-12-15 — Alexandre** : `feature/stock` fusionnée. Routes `element.index`, `element.show`, `element.entree` (POST), `element.corriger` (POST). Nouvelle constante `STOCK_ALERTE_BOITES` (5) dans `config.php` : une pièce est en alerte si elle ne permet plus 5 boîtes d'un jeu. Actions journalisées : `STOCK_ENTREE`, `STOCK_CORRIGER` (le motif est la saisie brute de l'utilisateur → **toujours `e()`** dans la page Journal). Aucune table modifiée.
- **2026-12-15 — Alexandre** : création de ce fichier. `develop` contient le socle, les commandes (intranet + extranet) et la réservation à la demande. Merci de partir de `develop` à jour.
