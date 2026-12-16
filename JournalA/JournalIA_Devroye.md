# Journal IA — Alexandre Devroye (développement, Scrum Master)

| | |
|---|---|
| Projet | L'Inventaire — intranet + extranet PHP (HEH, BAC2, groupe 4) |
| Outil | Claude Code (modèle Claude Opus 5.5), en ligne de commande sur mon Mac |
| Période | du 14/12/2026 au 18/12/2026 |
| Règle | l'IA est une aide : je relis, je teste et je dois pouvoir expliquer chaque ligne (consignes, section 3) |

Ce journal contient :
1. comment j'ai **cadré l'IA avant le projet** : le fichier `CLAUDE.md` et le modèle de PRD que j'avais préparés ;
2. comment je l'ai utilisée pendant la semaine ;
3. **mes décisions et ce que j'ai vérifié** ;
4. la **liste de mes prompts**, dans l'ordre.

---

## 1. Le cadrage préparé avant la semaine

Avant le lundi, j'ai préparé un **kit** (`kit-semaine-projet/`) pour ne pas partir de zéro :

| Fichier du kit | À quoi il sert |
|---|---|
| `CLAUDE.md` | les **instructions permanentes** que Claude Code lit automatiquement à chaque session |
| `PRD-modele.md` | un **modèle de PRD** à remplir à partir du cahier des charges |
| `points-cles.md` | ma check-list personnelle : demandes dans l'ordre, pièges, tests |

### 1.1 Le fichier `CLAUDE.md` : expliqué

**Ce que c'est.** Un fichier texte placé dans le projet. Claude Code le lit **au début de chaque conversation**, comme un règlement. Au lieu de répéter mes exigences à chaque prompt, je les écris une seule fois. Il est gardé **en local** (il est dans `.gitignore`) : c'est un outil de travail personnel, pas une partie de l'application.

**Ce qu'il contient, partie par partie :**

| Partie | Ce que j'y impose | Pourquoi |
|---|---|---|
| Qui je suis | réponses en français, tutoiement, **explications pédagogiques** après chaque étape | je dois pouvoir **défendre le code au jury du jeudi** |
| Transparence | « ne m'aide jamais à cacher l'usage de l'IA » | les consignes autorisent l'IA mais exigent la transparence |
| Documents de référence | lire le cahier des charges en entier ; si le CDC et le PRD se contredisent, **le CDC gagne** | le client a toujours raison sur le besoin |
| Pile technique | PHP 8.2+ **sans framework**, MySQL 8, MAMP en local, test en PHP 8.3 | les consignes interdisent les frameworks ; le serveur tourne en PHP 8.3 |
| Architecture | **POO uniquement dans les modèles** (`Database` singleton, `Model` abstrait, une classe par table), contrôleurs en **fonctions** `module_action()`, routeur en `switch`, vues avec `e()` | architecture **validée par le professeur** : l'IA ne doit pas « améliorer » vers autre chose |
| Conception Merise | MCD avec cardinalités Merise (`0,n`…), jamais de « pattes de corbeau » ; MLD avec PK/FK ; **valider avant de coder** | c'est la notation vue au cours |
| Base de données | `schema.sql` (structure), `seed.sql` (données de test réexécutables), `seed_dev_comptes_locaux.sql` **jamais en production** | séparer structure, données et secrets de développement |
| Sécurité | requêtes préparées, `e()` + CSP, jeton CSRF sur chaque POST, `require_role` dans **chaque** contrôleur, validation serveur avec code 422, PRG, sessions sécurisées, blocage après 5 échecs, envoi de fichiers vérifié par `finfo`, journal en ajout seul | c'est la liste des points évalués dans l'audit de sécurité |
| Authentification | intranet par **Active Directory (LDAPS)** : groupe AD → rôle, OU → département ; mode `local` seulement en développement, **refusé en production** | le CDC demande l'AD ; on doit pouvoir coder avant que le serveur Windows soit prêt |
| Git | une branche `feature/xxx` par sujet, petits commits en français, `merge --no-ff` dans `develop`, **jamais de push sans mon accord**, **aucune signature de l'IA dans les commits** | l'historique doit refléter le travail de la semaine, et c'est moi qui décide de ce qui part sur GitHub |
| Tester avant de dire « fini » | `php -l`, tests HTTP par rôle (200/403/405/422), vérification en base, remise des données, et **dire ce qui n'a pas été testé** | éviter qu'on me dise « c'est fini » sans preuve |
| Ordre de travail | CDC → PRD → conception validée → base → socle → modules par priorité → extranet → déploiement → doc → audit | suivre la méthode, pas coder dans le désordre |

**Ce que j'ai ajouté pendant la semaine** (par rapport à la version du kit) :
- « Aucune signature de Claude dans les commits » ;
- « Petits commits, un par étape logique ».

### 1.2 Le PRD : expliqué

**Ce que c'est.** PRD = *Product Requirements Document* : **ce qu'on construit, pour qui, et comment on sait que c'est fini.** J'avais préparé un modèle (`PRD-modele.md`) à remplir le lundi à partir du cahier des charges.

**Ses parties :**

| # | Partie | Rôle |
|---|---|---|
| 1 | Contexte et objectif | l'entreprise, le problème, l'objectif en une phrase |
| 2 | Utilisateurs et droits | qui se connecte où, et la **matrice des droits** (chaque « E » devient un `require_role` dans le contrôleur) |
| 3 | Exigences fonctionnelles | une ligne par exigence, priorité **MoSCoW** (Must, Should, Could, Won't), avec un **critère d'acceptation testable** ; plus les règles métier |
| 4 | Exigences non fonctionnelles | sécurité, HTTPS, LDAPS, journal, sauvegarde, avec **comment on le prouve** |
| 5 | Données | les entités principales (le détail est dans `conception.md`) |
| 6 | Architecture et **contrats d'interface** | les valeurs que les autres membres fixent : domaine AD, OU et groupes, plan IP, flux réseau |
| 7 | Livrables | la check-list des remises |
| 8 | Hors périmètre | ce qu'on ne fait pas, et pourquoi |
| 9 | Questions ouvertes | les points flous du CDC et l'hypothèse retenue |
| 10 | Planning | l'objectif de chaque jour |
| 11 | Risques | risque, probabilité, impact, parade |
| 12 | Définition de « terminé » | testé avec preuve, noté, vérifié par un autre membre, documenté |

**Ce qui s'est passé réellement (honnêtement).** Je n'ai **pas rempli un fichier `docs/PRD.md` séparé**. Le contenu du PRD a été réparti dans des documents du projet, au fur et à mesure :

| Partie du PRD | Où elle se trouve dans le projet |
|---|---|
| Contexte, besoins (1, 3) | `docs/cdcinventaire.md` (le cahier des charges) |
| Questions au client (9) | `docs/reponses_client.md` (ex. réponse 4 : le contrôle qualité est réservé à l'atelier) |
| Utilisateurs et matrice des droits (2) | `docs/navigation.md` |
| Données (5) | `docs/conception.md` + `docs/diagrammes/` (MCD, MLD, MVC, classes) |
| Contrats d'interface (6) | `docs/plan_adressage.md`, noms des groupes/OU de l'AD d'Aurélien |
| Répartition et avancement (7, 10) | `docs/collaboration.md` |
| Exigences non fonctionnelles (4) | `docs/installation-serveur.md` (HTTPS, LDAPS, droits MariaDB minimaux) |

---

## 2. Comment j'ai utilisé l'IA pendant la semaine

| Domaine | Ce que l'IA a fait | Ce que j'ai fait / vérifié |
|---|---|---|
| Conception | MCD, MLD, MVC, diagramme de classes, schéma de navigation à partir des CSV | relu, demandé des corrections (flèches du MLD, UML pour la POO) |
| Code | socle, commandes, validation, réservation, extranet, stock, tableau de bord, modèles + simulateur, journal des refus AD | testé dans le navigateur avec chaque rôle, demandé des ajustements (contrôle réservé à l'atelier) |
| Tests | tests HTTP par rôle, tests de droits SQL minimaux, test de compatibilité MariaDB | lu les résultats ; un vrai bug trouvé (droit `LOCK TABLES` manquant pour l'extranet) |
| Infrastructure | guide d'installation AlmaLinux/MariaDB, script de diagnostic, vérification de l'AD d'Aurélien | transmis à l'équipe Linux et à Aurélien ; un problème trouvé (login `cnoël` avec tréma) |
| Explications | fichier personnel `points-cles.md` (non versionné) mis à jour après chaque étape | relu pour préparer l'évaluation du jeudi |

Règles que j'ai imposées pendant la semaine : pas de push sans mon accord, pas de co-auteur IA dans les commits, une branche par fonctionnalité, et des secrets (mots de passe des serveurs) **jamais** donnés à l'IA, ni sur Discord ou GitHub.

---

## 3. Mes décisions et ce que j'ai vérifié

> L'IA a produit du code et des documents ; **les décisions ci-dessous sont les miennes**. Pour chacune : ce que j'ai décidé, pourquoi, et comment je l'ai vérifié.

### 3.1 Architecture de l'application (MVC imposé)

```
Navigateur ──► public_intranet/index.php  (routeur : switch sur le module, match sur l'action)
                    │
                    ├─► contrôleur = FONCTION  commande_valider()     app/controllers/intranet/
                    │        │  exiger_post → csrf_verifier → require_role → validation
                    │        ▼
                    ├─► modèle = CLASSE        CommandeModel extends Model   app/models/
                    │        │  requêtes préparées via Database (singleton PDO)
                    │        ▼
                    └─► vue = PHP + e()        render('intranet/commande/show', $donnees)
```

| Décision | Pourquoi | Vérification |
|---|---|---|
| **POO uniquement dans les modèles** : `Database` (singleton PDO), `Model` (classe abstraite avec le CRUD générique), une classe fille par table | architecture validée par le professeur ; la POO est utile là où il y a de l'héritage (le CRUD est écrit une seule fois) | diagramme de classes dans `docs/diagrammes/classes.svg` |
| **Contrôleurs en fonctions** `module_action()` et routeur en `switch` | simple à lire et à défendre : une URL `?route=commande.valider` = une fonction `commande_valider()` | route inconnue → 404 |
| **Deux points d'entrée** `public_intranet/` et `public_extranet/`, le reste du code hors du dossier web | un partenaire ne peut pas atteindre une page interne, même en tapant l'URL | `app/config/config.php`, `database/schema.sql`, `storage/logs/` demandés dans le navigateur → 403 |
| **Vues avec `render()`** : `extract()` + `ob_start()` + gabarit, et `e()` sur chaque affichage | séparer l'affichage de la logique ; `e()` empêche le XSS | `<script>` tapé dans la recherche → affiché comme du texte |
| **Configuration dans `env.php`** (non versionné) | le même code tourne sur MAMP et sur AlmaLinux ; les mots de passe ne vont jamais sur GitHub | `prod` + connexion locale → l'application refuse de démarrer |

### 3.2 Règles métier

| Décision | Pourquoi | Vérification |
|---|---|---|
| Cycle d'une commande : `demandee → validee → en_preparation → controlee → remise` (ou `annulee`) | suit le travail réel : le partenaire demande, la réserve valide, l'atelier assemble et contrôle, l'accueil remet | chaque transition testée avec le bon rôle, et refusée (403) avec un autre |
| **Pièces réservées dès la demande**, dans **une transaction** avec `SELECT … FOR UPDATE` | réponse du client ; deux demandes en même temps ne peuvent pas réserver la même pièce | stock disponible recalculé après chaque demande |
| Une commande annulée **garde son historique**, mais ses pièces sont libérées | on ne perd pas la trace, et le stock redevient disponible | stock disponible = stock − pièces des commandes en cours uniquement |
| **Contrôle qualité réservé à l'atelier** (et à l'admin) | réponse n° 4 du client (`docs/reponses_client.md`) | testé dans le navigateur avec `nbailly` (réserve) : formulaire absent, et POST forcé → 403 |
| Alerte de stock sous **5 boîtes** possibles, simulateur « combien de boîtes puis-je faire ? » | aider la réserve à anticiper | 30 boîtes demandées → la page liste exactement les pièces manquantes |

### 3.3 Sécurité

| Mesure | Où | Vérification |
|---|---|---|
| Requêtes **préparées** partout (`EMULATE_PREPARES = false`) | `Model::query()` | `' OR 1=1 --` dans la recherche → aucun résultat |
| Jeton **CSRF** sur chaque formulaire POST | `csrf_champ()` / `csrf_verifier()` (`hash_equals`) | POST sans jeton → 403 |
| **Droits vérifiés dans le contrôleur**, pas seulement en cachant le bouton | `require_role([...])` | URL interdite tapée à la main → 403 |
| GET sur une action qui modifie → refusé | `exiger_post()` | → 405 |
| Validation serveur, formulaire réaffiché avec les erreurs | chaque action POST | saisie invalide → 422 |
| Sessions : HttpOnly, SameSite=Strict, Secure en prod, nouvel identifiant à la connexion, 30 min d'inactivité | `helpers/session.php` | déconnexion automatique |
| Blocage après **5 échecs en 15 min**, même message et même temps de réponse que le compte existe ou non | `auth_controller.php` | ligne `LOGIN_ECHEC` dans le journal |
| **Moindre privilège en base** : le compte de l'extranet ne peut ni modifier le stock, ni lire les comptes | droits MariaDB | test : `UPDATE element` avec le compte extranet → refusé |

### 3.4 Intégration avec l'équipe

| Décision | Pourquoi | Vérification |
|---|---|---|
| **Groupe AD → rôle, OU → département**, stockés **en base** (pas dans le code) | si Aurélien renomme un groupe, on change une donnée, pas le code | noms réels de son AD (`GG_acc`, `GG_ass`, `GG_res`, `GG_adm`) ; 10 cas simulés, dont des refus |
| Comparaison de ses 36 comptes AD avec la base | une seule lettre différente bloque la connexion | trouvé `cnoël` (tréma) au lieu de `cnoel` → corrigé par Aurélien |
| Connexion à l'AD en **LDAPS** (port 636) et raison des refus écrite dans le journal | mots de passe chiffrés sur le réseau ; dépannage rapide le jour de la migration | test avec un serveur injoignable : raison notée, mot de passe jamais écrit |
| Base en **MariaDB** sur le serveur (MySQL en local) | choix de l'équipe Linux | import et application testés sous MariaDB 10.11 avant la migration |
| Guide d'installation + script de diagnostic pour l'équipe Linux | une migration avec le moins de surprises possible | `docs/installation-serveur.md` |

### 3.5 Méthode de travail

- **Une branche par fonctionnalité** (`feature/commandes`, `feature/stock`, `feature/dashboard`…), de petits commits, fusion dans `develop` ; **rien n'est poussé sans mon accord**.
- Avant de fusionner le travail d'un coéquipier (features de Nicolas, refonte du front), **tests de toutes les pages avec les 4 rôles**.
- Quand l'IA s'est trompée, je l'ai vu par les tests : par exemple, une hypothèse fausse sur l'annulation (les lignes de réservation restent, mais ne comptent plus dans le stock).

---

## 4. Historique de mes prompts

Les prompts viennent de l'historique de Claude Code, dans l'ordre, avec leur date et leur heure.

> **Version reformulée (orthographe).**

Autres modifications :
- le mot de passe de test est **masqué** (consignes : préserver les secrets) ;
- les prénoms des coéquipiers du Linux sont remplacés par « équipe Linux » ;
- le dossier personnel est remplacé par `~` ;
- les images collées et les messages automatiques de l'outil ne sont pas reproduits.

Les réponses complètes de l'IA sont dans l'export de la conversation. Le code produit est visible dans l'historique Git (branches `feature/*`, fusionnées dans `develop`).


### 14/12/2026

**1. 11:44**

````text
À partir des fichiers CSV fournis par le client, crée le MCD et le MLD de la base (notation Merise, cardinalités 0,n / 1,n, tables d'association pour les relations N-N).
````

**2. 11:46**

````text
Ne commite pas encore. Quand tu commiteras, les commits doivent être à mon nom uniquement, sans co-auteur.
````

**3. 11:51**

````text
J'ai ajouté dans docs/ le PDF des consignes et le cahier des charges (cdcinventaire.md) : base-toi dessus pour la conception.
````

**4. 11:57**

````text
Génère aussi le MLD sous forme de diagramme, en organisant les tables pour que les relations soient lisibles (moins de flèches qui se croisent).
````

**5. 12:04**

````text
Fais maintenant le schéma MVC. Rappel : seule la couche Modèle est en POO, donc il me faut aussi le diagramme de classes UML (Database, Model abstraite, une classe par table).
````

**6. 12:14**

````text
Avant de coder, je veux un schéma de navigation : pages de l'intranet et de l'extranet, et quels rôles accèdent à quoi.
````

**7. 13:49**

````text
As-tu encore des points flous sur la conception à me faire valider avant qu'on passe au code
````

**8. 13:55**

````text
Côté PHP, de quoi ai-je besoin pour développer en local puis migrer sur le serveur Linux (Apache) sans réécrire de code
````

**9. 14:15**

````text
Contexte infrastructure : le serveur web est sous AlmaLinux, le domaine Active Directory est inventaire.lan (Windows Server).
````

**10. 14:26**

````text
Version : AlmaLinux 10. Le plan d'adressage est dans docs/plan_adressage.md.
````

**11. 14:34**

````text
Mon plan : développer tout le site en local sur MAMP, puis faire la migration vers les serveurs Linux une fois qu'ils sont prêts.
````

**12. 14:36**

````text
Comment tester le socle sur Linux Le serveur est encore en configuration et pas encore branché sur le switch.
````

**13. 14:39**

````text
Je ne veux pas monter de VM sur UTM pour l'instant : on teste sur MAMP et on se concentre sur le code.
````

**14. 14:46**

````text
Vas-y pour le socle. Rappel : aucun commit cosigné par l'IA.
````

**15. 14:49**

````text
Ajoute cette règle dans le CLAUDE.md : les commits ne sont jamais attribués à l'IA.
````

**16. 14:53**

````text
Crée le seed : des données de test réalistes reexecutables.
````

**17. 14:56**

````text
Résume-moi ce que contient exactement le socle (config, Database, Model, helpers, routeur, gabarits).
````

**18. 15:02**

````text
Vérification : les fonctionnalités partenaires du socle correspondent-elles bien au cahier des charges de l'Inventair et pas à autre chos
````

**19. 15:04**

````text
Liste-moi ce qu'il reste à faire dans l'ordre des priorités
````

**20. 15:39**

````text
On commence le module commandes. En parallèle, tiens à jour un fichier d'explications personnel (docs/points-cles.md) ignoré par Git, qui m'explique chaque étape pour que je puisse la défendre
````

**21. 15:52**

````text
Sur GitHub, la branche develop ne contient pas encore de code : il faut pousser le travail fait
````

**22. 15:53**

````text
Pousse develop sur GitHub
````

**23. 15:56**

````text
On attaque la validation des commandes par la réserve.
````

**24. 15:58**

````text
Le CLAUDE.md ne doit pas être versionné : retire-le du dépôt et ajoute-le au .gitignore.
````

**25. 16:02**

````text
Je tiendrai moi-même l'historique de mes prompts (journalDevroye.md), mis à jour en fin de journée.
````

**26. 16:03**

````text
Crée une branche journalDevroye pour ce journal.
````

**27. 16:04**

````text
Crée seulement la branche : c'est moi qui la remplirai au fil de la semaine.
````

**28. 16:06**

````text
Termine la feature commandes et fusionne-la dans develop (merge --no-ff).
````

**29. 16:17**

````text
Je veux tester le site de la branche develop dans le navigateur.
````

**30. 16:28**

````text
Tests OK : pousse develop.
````

**31. 16:30**

````text
Feature suivante : la réservation des pièces dès la demande (règle du client).
````

**32. 16:33**

````text
Pousse develop.
````

**33. 16:35**

````text
Qu'est-ce que je dois tester exactement avant d'avancer ?
````

**34. 16:44**

````text
Fais les tests de ton côté et montre-moi les résultats, je veux comprendre la procédure.
````

**35. 16:48**

````text
[capture d'écran] Les disponibilités ne s'affichent pas sur cette page : pourquoi ?
````

**36. 16:50**

````text
Précision : j'avais annulé cette commande avant, ça peut expliquer ce que je vois.
````

**37. 16:50**

````text
Remets les données de test à zéro.
````

**38. 17:10**

````text
Donne-moi le scénario de test étape par étape à partir de la page de connexion de l'intranet.
````


### 15/12/2026

**39. 08:17**

````text
[capture d'écran] Voici ce que j'obtiens en ouvrant la commande : est-ce le comportement attendu ?
````

**40. 08:22**

````text
Intranet validé. On passe à l'extranet.
````

**41. 08:29**

````text
Quelles fonctionnalités du cahier des charges restent à faire ?
````

**42. 08:31**

````text
Nicolas prend la moitié des fonctionnalités. Rédige un document commun (docs/collaboration.md) qui décrit le projet, l'architecture et la répartition, pour que nous travaillions de façon cohérente.
````

**43. 08:33**

````text
Pousse develop.
````

**44. 08:40**

````text
Génère l'arborescence du projet dans un .md 
````

**45. 08:42**

````text
Quelles fonctionnalités me reviennent dans la repartition ? 
````

**46. 08:45**

````text
Si je développe mes fonctionnalités avant celles de Nicolas, puis-je les tester sans dépendre de son code ni empiéter sur son travail ?
````

**47. 08:45**

````text
Commence la branche feature/stock.
````

**48. 08:50**

````text
Pousse develop.
````

**49. 08:51**

````text
Quel est le scénario de test du stock ?
````

**50. 08:56**

````text
Stock validé. On passe au tableau de bord.
````

**51. 09:07**

````text
Pousse develop.
````

**52. 09:09**

````text
Rappelle-moi les fonctionnalités de Nicolas.
````

**53. 09:12**

````text
Feature modèles : explique-moi d'abord ce que tu vas faire (calcul des boîtes possibles, pièce limitante), je valide avant que tu codes.
````

**54. 09:16**

````text
Validé, avec le simulateur « puis-je produire N boîtes ? ».
````

**55. 09:21**

````text
Pousse develop.
````

**56. 09:24**

````text
Applique la réponse du client : le contrôle qualité est réservé à l'atelier (droits dans le contrôleur et formulaire masqué pour les autres rôles).
````

**57. 09:30**

````text
Je suis connecté avec nbailly (réserve) : comment vérifier que le formulaire de contrôle m'est bien refusé ?
````

**58. 09:32**

````text
[capture d'écran] Résultat avec nbailly : le formulaire de contrôle n'apparaît pas.
````

**59. 09:39**

````text
Est-ce que toutes mes fonctionnalités sont terminées ?
````

**60. 09:40**

````text
Pousse develop.
````

**61. 09:44**

````text
L'équipe Linux est en train de configurer AlmaLinux.
````

**62. 09:48**

````text
Rédige la fiche d'installation serveur pour que la migration se passe avec le moins de problèmes possible (HTTPS, SELinux, droits de la base, env.php).
````

**63. 09:52**

````text
Lance le test des droits minimaux de la base.
````

**64. 09:53**

````text
Les fonctionnalités de Nicolas ont normalement été poussées sur develop : vérifie.
````

**65. 09:57**

````text
Change le mot de passe de développement de tous les comptes de test ([mot de passe de test masqué]).
````

**66. 09:58**

````text
Pousse develop.
````

**67. 10:40**

````text
Explique-moi le fonctionnement cible : le site hébergé sur Linux, et les employés qui se connectent avec leurs identifiants de l'Active Directory.
````

**68. 10:48**

````text
Ne modifie rien pour l'instant : j'aide l'équipe Linux sur la configuration.
````

**69. 10:50**

````text
L'équipe Linux demande de séparer l'intranet et l'extranet.
````

**70. 11:07**

````text
Cette séparation demande-t-elle une modification de mon code, ou c'est de la configuration serveur ?
````

**71. 11:14**

````text
À quoi servirait de faire deux paquets séparés ?
````

**72. 11:17**

````text
Génère un .zip du projet.
````

**73. 11:18**

````text
Place le zip dans mes Téléchargements, en dehors du dépôt Git.
````

**74. 11:22**

````text
Je transmets les scripts à l'équipe Linux : prépare un dossier prêt à partager sur Discord.
````

**75. 11:25**

````text
Pour les droits de la base, quel mot de passe faut-il mettre dans le script ?
````

**76. 11:26**

````text
L'équipe Linux utilise MariaDB alors que je développe sous MySQL : y a-t-il des incompatibilités ?
````

**77. 11:28**

````text
Teste l'import et l'application complète sous MariaDB.
````

**78. 11:33**

````text
Je veux connaître toute la configuration des machines de l'équipe Linux, pour que leurs serveurs correspondent à l'application.
````

**79. 11:37**

````text
Combien de VM Linux pour les serveurs ?
````

**80. 11:39**

````text
Comment l'équipe Linux doit-elle récupérer le code ?
````

**81. 11:41**

````text
Prépare un guide pour que l'équipe Linux ait tout dans un seul dossier.
````

**82. 11:46**

````text
Pour l'Active Directory, dois-je modifier quelque chose dans mon code ?
````

**83. 12:02**

````text
Voici la structure de l'AD envoyée par Aurélien (Windows Server) : adapte la correspondance groupes → rôles et OU → départements.

UO
Accueil
Assemblage
Reserve
Groups > GG, GL

Groupes globaux
GG_acc
GG_ass
GG_res

Groupes locaux
GL_acc_r
GL_ass_rw 
````

**84. 12:04**

````text
Voici la version finale de l'arborescence de l'AD :

inventaire.lan
├── Accueil (UO)
├── Assemblage (UO)
├── Reserve (UO)
├── Admin (UO)
└── Groups (UO)
    ├── Groupes globaux (GG)
    │   ├── GG_acc
    │   ├── GG_ass
    │   └── GG_res
    └── Groupes locaux (GL)
        ├── GL_acc_r
        └── GL_ass_rw

Voilà ce qu'il m'a dit.
````

**85. 12:09**

````text
Pour l'administrateur, Aurélien a donné les droits directement au compte au lieu de passer par un groupe : est-ce compatible avec l'application ?
````

**86. 13:25**

````text
Donne-moi la commande pour corriger le login de cet utilisateur :
Set-ADUser -Identity 'cnoël' -SamAccountName 'cnoel' -UserPrincipalName 'cnoel@inventaire.lan'
````

**87. 13:30**

````text
Résultat après correction :

Name       SamAccountName UserPrincipalName
----       -------------- -----------------
Colin Noël cnoel          cnoel@inventaire.lan
````

**88. 13:31**

````text
Pousse develop.
````

**89. 13:36**

````text
Reste-t-il quelque chose à vérifier côté Windows Server et côté code ?
````

**90. 13:48**

````text
Crée la branche feature/log-ldap (raison des refus de l'AD dans le journal). Et le Windows Server doit-il installer un rôle pour le LDAPS ?
````

**91. 13:53**

````text
Dans les documents, parle de « l'équipe Linux », sans prénom.
````

**92. 14:42**

````text
Pousse develop.
````

**93. 14:43**

````text
Aurélien a installé le rôle.
````

**94. 14:46**

````text
Tout est fait, mais cette commande n'affiche rien : (Get-ADUser -Filter 'pwdLastSet -eq 0').Count
````

**95. 14:56**

````text
Fusionne la branche develop.
````

