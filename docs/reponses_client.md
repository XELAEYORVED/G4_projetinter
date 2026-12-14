# Réponses client : L'Inventaire

Entretien de démarrage, lundi 14 décembre 2026

Les numéros correspondent à ceux de `questions_client.md`.

## Séries et contrôle

**1. Quand une pièce est-elle réservée pour une série ?**
À la demande.

**2. Qui est prioritaire si deux séries veulent la même pièce ?**
La première demande, avec une exception pour les clients réguliers.

**3. Peut-on remettre une série incomplète ?**
Non, tout est remis d'un coup.

**4. Qui contrôle ?**
Le responsable qualité, qui fait partie du département assemblage.

## Organisation et documents

**5. Quels sont les rôles ?**

- Accueil : remise des lots
- Assemblage (atelier)
- Réserve : coordination

Il y a 1 ou 2 responsables par département.

**6. Documents (modèle de boîte, fiche de fabrication, relevé de stock, bon de retrait)**
*Sera donné dans un CSV.*

## Stock et commandes

**7. Combien de modèles, de types de pièces et de commandes en même temps ?**
*Sera donné dans un CSV.*

**8. Qui encode les entrées de stock et corrige les erreurs ?**
La réserve (coordination).

**9. Quelles quantités la coordination valide-t-elle ?**
*Sera donné dans un CSV.*

**10. Que deviennent les pièces réservées si une commande est modifiée ou annulée ?**
Elles sont remises en stock, puis redeviennent utilisables.

**11. Un modèle peut-il changer pendant une série ?**
Non, on finit toujours la série, sauf changement critique.

**12. Faut-il une alerte de stock bas ?**
Oui.

## Partenaires

**13. Que voient les partenaires ?**
La quantité confirmée et leurs documents. La fiche de fabrication reste uniquement interne.

**14. Plusieurs personnes peuvent-elles suivre la même commande ?**
Une personne par commande. Deux, c'est possible mais rare. Le responsable de l'atelier voit tout.

## Accès

**15. Qui peut modifier ou lire les fiches de fabrication ?**

- Atelier : modification
- Accueil : lecture

**16. Y a-t-il des comptes existants à conserver ?**
Non, c'est une nouvelle infrastructure : site web, Windows Server avec DNS, DHCP et Active Directory. L'intranet utilise Active Directory.

## Équipements et continuité

**17. Combien de postes par zone, et y a-t-il des postes pour les imprimantes ?**
*Sera donné dans un CSV.*

**18. Combien de temps garder les données ?**
Un an. Exemple : en 2027, on garde 2026 et on archive 2025.

**19. Que faire si tout le système est en panne ?**
Tout doit redémarrer rapidement.

## Points à confirmer avec le client

- **Clients réguliers (2) :** qui décide qu'un client est régulier ? Peut-il prendre des pièces déjà réservées pour une autre commande ?
- **Contrôle (4) :** vérifie-t-on chaque boîte ? Un contrôle raté bloque-t-il la remise ?
- **Rôles (5) :** la réserve et la coordination sont-elles un seul et même rôle ? Que peut faire exactement chaque rôle ?
- **Changement critique (11) :** qu'est-ce qui est critique, et qui en décide ?
- **Fiches de fabrication (15) :** la réserve peut-elle les lire ? La demande écrite le prévoit.
- **Panne (19) :** « rapidement », c'est combien de temps ? Quelle perte de données est acceptable ?
- **Accès des partenaires (question non posée) :** suivent-ils leur dossier seulement sur place, ou aussi depuis chez eux ?
