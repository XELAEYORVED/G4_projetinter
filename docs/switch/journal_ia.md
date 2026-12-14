# Journal IA : configuration du switch

Outil utilisé : Claude Code (modèle Claude Opus 5.5).

Les prompts et les réponses sont recopiés tels quels depuis l'historique de l'outil. Seules modifications : le dossier personnel est remplacé par `~`, et les balises techniques ajoutées par l'outil sont retirées. Les images et les actions de l'outil (commandes, fichiers modifiés) ne sont pas reproduites.

## Prompt 1 : 14/12/2026 à 11:42

````text
sur le project fais une us et dans cette us tu mets ce que tu as creer en sous tache
````

<details>
<summary>Réponse de l'IA</summary>

C'est fait : l'US [**#14 « Réseau segmenté par département (switch) »**](https://github.com/XELAEYORVED/G4_projetinter/issues/14) est dans le projet, et vos 9 tâches (#5 à #13) y sont rattachées en sous-tâches. Elle est « In progress », à votre nom, avec le 18 décembre comme date cible. GitHub affiche 1 tâche sur 9 terminée.

> **En tant qu'**équipe de L'Inventaire, **nous voulons** un réseau qui sépare l'accueil, l'assemblage, la réserve, les imprimantes, les serveurs et les visiteurs, **afin que** chacun accède à ses outils depuis son poste et que les documents internes restent protégés.

J'ai aussi ajouté 6 critères d'acceptation, par exemple : un visiteur accède à l'extranet, mais pas à l'intranet. Relisez-les, car ils peuvent servir de base à votre démonstration de vendredi. Certains dépendent du travail des autres membres (DHCP, intranet, extranet).

Les sous-tâches apparaissent toujours aussi comme des cartes séparées dans le projet. Pour les voir sous l'US, regroupez une vue en tableau par **Parent issue**.

</details>

## Prompt 2 : 14/12/2026 à 11:45

````text
ok issues #6
````

<details>
<summary>Réponse de l'IA</summary>

On passe à l'issue #6. Je peux vérifier moi-même le premier point, le masque du réseau de l'école, si votre Mac y est connecté.

**Le masque est vérifié : votre plan en `10.20` peut rester.** Votre Mac est sur le Wi-Fi de l'école, avec le masque `255.255.224.0`. Ce réseau va de `10.10.32.0` à `10.10.63.255`, donc il ne touche pas `10.20.x.x`.

Je n'ai vu que le Wi-Fi. L'école pourrait utiliser `10.20` ailleurs, par exemple sur les prises du labo, donc faites-le confirmer.

J'ai coché ce point dans l'issue #6, puis mis à jour et publié le plan, le cahier de bord et le journal IA.

## Il reste 3 réponses à obtenir
Voici deux tickets à poster sur Discord.

**Ticket Support technique :**
> Bonjour, nous sommes le groupe 4 et nous préparons le réseau sur un OmniSwitch OS6450-P48L.
> 1. La plage 10.20.0.0/16 est-elle libre, ou utilisée ailleurs à l'école ?
> 2. De quel matériel disposons-nous : serveurs physiques ou hôte de machines virtuelles, routeur ou pare-feu, point d'accès Wi-Fi ?
> 3. Sur quelle prise pouvons-nous nous raccorder pour avoir Internet, et avec quelle adresse (DHCP ou fixe) ?

**Ticket Client :**
> Bonjour, votre liste de matériel comprend 8 portables. Sont-ils utilisés à un bureau avec un câble réseau, ou en Wi-Fi dans les locaux ?
> Vos partenaires suivent-ils leur dossier seulement sur place, ou aussi depuis l'extérieur ?

La question sur l'accès des partenaires n'est pas dans l'issue, mais elle est toujours ouverte et influence le réseau.

## En attendant
Ces réponses ne bloquent pas l'issue **#7 (VLAN et ports)**. Seuls les ports 1 à 3 pourraient changer, ainsi que les ports des portables.

Collez-moi les réponses dès que vous les avez : je mettrai le plan à jour et l'issue #6 pourra être fermée. Si les VLAN sont déjà créés sur le switch, envoyez-moi `show vlan` et on avance sur la #7.

</details>

## Prompt 3 : 14/12/2026 à 11:51

````text
40    ACCUEIL    10.20.40.0/24    10.20.40.1    .100 à .200    Poste partagé, remise des lots
50    ASSEMBLAGE    10.20.50.0/24    10.20.50.1    .100 à .200    Postes de préparation, responsable qualité 

Pourquoi de .100 a .200 et pas a 99
````

<details>
<summary>Réponse de l'IA</summary>

Pour **séparer les adresses fixes des adresses automatiques**. C'est un choix d'organisation, pas une obligation technique.

| Plage | Usage |
|---|---|
| `.1` | Passerelle (le switch) |
| `.2` à `.99` | Adresses fixes, données à la main |
| `.100` à `.200` | Adresses données par le DHCP |
| `.201` à `.254` | Réserve, pour agrandir plus tard |

**Pourquoi c'est utile :**
- **Éviter les conflits :** si le DHCP distribuait aussi de `.2` à `.99`, il pourrait donner à un PC une adresse que vous avez déjà mise à la main sur une autre machine. Les deux auraient alors des problèmes de réseau.
- **Dépanner plus vite :** en voyant `10.20.40.112`, vous savez tout de suite que c'est un poste en DHCP. En voyant `10.20.40.15`, vous savez que l'adresse est fixe.

**Pourquoi 101 adresses pour 10 ou 11 postes ?** C'est plus que nécessaire, mais cela laisse de la marge pour de nouveaux postes ou pour des PC de passage, qui gardent leur adresse un certain temps même après leur départ.

On aurait aussi pu faire l'inverse : DHCP de `.2` à `.99` et adresses fixes à partir de `.100`. Ça marcherait aussi bien. L'important est que **les deux plages ne se chevauchent pas** et que la règle soit la même dans tous les VLAN.

**Si le prof vous pose la question demain :** « On réserve le début de la plage aux adresses fixes et on donne `.100` à `.200` au DHCP, pour éviter les conflits d'adresses et reconnaître facilement le type de machine. »

Pensez à donner ces plages à la personne qui configure le DHCP : les étendues Windows Server doivent aller de `.100` à `.200` dans les VLAN 40, 50 et 60.

</details>

## Prompt 4 : 14/12/2026 à 11:53

````text
tu as update le doc
````

<details>
<summary>Réponse de l'IA</summary>

*Réponse en cours.*

</details>
