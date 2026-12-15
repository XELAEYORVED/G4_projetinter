# Navigation — L'Inventaire

> Schéma généré par `outils/generer_diagrammes.py` (comme les diagrammes de `conception.md`).
> À valider avec le client avant de coder : les rôles et l'inscription des partenaires sont encore des hypothèses (voir la fin).

![Schéma de navigation](diagrammes/navigation.svg)

## 1. Rôles

| Code | Qui | Source |
|---|---|---|
| `ACC` | Accueil et remises | groupe AD → `role`, OU `ACC` → `departement` |
| `ATL` | Atelier (assemblage) | groupe AD, OU `ATL` |
| `RES` | Réserve et coordination | groupe AD, OU `RES` |
| `ADM` | Administrateur de l'application | groupe AD dédié |
| `PAR` | Partenaire (association, équipe du campus) | compte extranet : e-mail + `password_hash` |

Un employé qui change d'équipe change de groupe AD : son rôle est recopié à la connexion suivante, et ses accès suivent sans aucune modification dans l'application.

## 2. Tableau de bord selon le rôle

| Rôle | Ce qu'il voit en premier |
|---|---|
| `ACC` | Champ « retrouver un lot » (code commande) + lots **contrôlés, prêts à remettre** |
| `ATL` | Commandes **validées / en préparation** à assembler + contrôles à faire |
| `RES` | Commandes **demandées** à valider + éléments dont le disponible est bas |
| `ADM` | Tout ce qui précède + dernières lignes du journal |

## 3. Matrice des droits (vérifiée dans chaque contrôleur avec `require_role()`)

| Action (route) | ACC | ATL | RES | ADM | PAR |
|---|:-:|:-:|:-:|:-:|:-:|
| Voir les commandes (`commande.index`, `commande.show`) | ✔ | ✔ | ✔ | ✔ | ses commandes |
| Demander une série (`commande.create/store`) | | | | | ✔ |
| Valider (confirmer le nombre de boîtes) (`commande.valider`) | | | ✔ | ✔ | |
| Passer en préparation (`commande.preparer`) | | ✔ | | ✔ | |
| Fiche de fabrication : lire (`fiche.show`) — réponse 15 | ✔ | ✔ | ✔ | ✔ | ✘ interne |
| Fiche de fabrication : modifier les consignes (`fiche.update`) | | ✔ | | ✔ | |
| Enregistrer un contrôle (`commande.controler`) — responsable qualité de l'atelier (réponse 4) | | ✔ | | ✔ | |
| Bon de retrait (`bon.show`) — lot contrôlé ou remis | ✔ | | ✔ | ✔ | ses commandes |
| Remettre le lot (`commande.remettre`) — si dernier contrôle conforme | ✔ | | | ✔ | |
| Annuler (`commande.annuler`) — tant que non remise | | | ✔ | ✔ | |
| Documents : déposer / télécharger (`document.store`, `document.download`) | ✔ | ✔ | ✔ | ✔ | visibles de ses commandes |
| Documents : montrer au partenaire / supprimer (`document.visibilite`, `document.delete`) | auteur | auteur | ✔ | ✔ | |
| Voir modèles + boîtes réalisables (`modele.index/show`) | ✔ | ✔ | ✔ | ✔ | via la demande |
| Créer / modifier un modèle (`modele.create/edit`) | | | ✔ | ✔ | |
| Voir le stock (`element.index`) | ✔ | ✔ | ✔ | ✔ | |
| Ajuster la réserve / nouvel élément (`element.*`) | | | ✔ | ✔ | |
| Journal (`journal.index`) | | | | ✔ | |
| Parc informatique, lecture seule (`materiel.index`) | | | | ✔ | |

## 4. Cycle de vie d'une commande

`demandee` (pièces réservées dès la demande) → (RES valide, engagements recalculés) → `validee` → (ATL) → `en_preparation` → (contrôle conforme) → `controlee` → (ACC remet, stock diminué) → `remise`.

- Contrôle **non conforme** → retour en `en_preparation` (problème n°1 du CDC : plus de série remise sans vérification).
- `annulee` possible tant que la commande n'est pas remise : les quantités engagées sont libérées.
- Un bouton n'apparaît que si le rôle **et** le statut le permettent, mais le contrôleur revérifie toujours les deux (cacher un bouton ne suffit pas).

## 5. Points à faire confirmer par le client

1. **Les 4 rôles internes** ci-dessus et leurs groupes AD (à voir aussi avec la personne qui gère Windows Server).
2. **Qui contrôle** un lot : l'atelier, la coordination, ou une autre personne que celle qui l'a assemblé ?
3. **Inscription des partenaires** : création de compte libre sur l'extranet (choix actuel), ou compte créé par l'accueil ?
4. **Le partenaire voit-il les boîtes réalisables** avant d'envoyer sa demande (choix actuel), ou seulement après la validation ?
