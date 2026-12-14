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

Pas depuis votre dernière question. Les plages étaient déjà dans le plan, mais pas leur explication, et le journal IA n'était pas à jour. Je le fais maintenant.

Oui, c'est à jour et publié sur `feature/config-switch` :

- **`plan_adressage.md`** : j'ai ajouté pourquoi les adresses fixes et le DHCP ont des plages séparées.
- **`journal_ia.md`** : il contient vos 4 derniers prompts, dont celui-ci. Le message que vous vouliez exclure n'y est pas. Cette réponse-ci sera ajoutée à la prochaine mise à jour.
- **`config_switch.md` et `cahier_de_bord.md`** : rien à changer, ils étaient déjà à jour avec l'architecture du labo.

À partir de maintenant, je mettrai le journal à jour chaque fois que je modifie les documents du switch, sans que vous ayez à le demander.

Il reste l'issue #7 : envoyez-moi `show vlan` et `show vlan port` quand les étapes 1 et 2 sont faites sur le switch.

</details>

## Prompt 5 : 14/12/2026 à 11:59

````text
show vlan -> 


-> show vlan 
                              stree                 mble   src        
 vlan  type  admin   oper   1x1   flat   auth   ip   tag   lrn   name
-----+-----+------+------+------+------+----+-----+-----+------+----------
   1    std   on    off     on    on     off   off   off     on   VLAN 1 


 show vlan port -> 


-> show vlan port
 vlan   port     type      status
------+-------+---------+-------------
    1    1/1    default     inactive
    1    1/2    default     inactive
    1    1/3    default     inactive
    1    1/4    default     inactive
    1    1/5    default     inactive
    1    1/6    default     inactive
    1    1/7    default     inactive
    1    1/8    default     inactive
    1    1/9    default     inactive
    1    1/10   default     inactive
    1    1/11   default     inactive
    1    1/12   default     inactive
    1    1/13   default     inactive
    1    1/14   default     inactive
    1    1/15   default     inactive
    1    1/16   default     inactive
    1    1/17   default     inactive
    1    1/18   default     inactive
    1    1/19   default     inactive
    1    1/20   default     inactive
    1    1/21   default     inactive
    1    1/22   default     inactive
    1    1/23   default     inactive
    1    1/24   default     inactive
    1    1/25   default     inactive
    1    1/26   default     inactive
    1    1/27   default     inactive
    1    1/28   default     inactive
    1    1/29   default     inactive
    1    1/30   default     inactive
    1    1/31   default     inactive
    1    1/32   default     inactive
    1    1/33   default     inactive
    1    1/34   default     inactive
    1    1/35   default     inactive
    1    1/36   default     inactive
    1    1/37   default     inactive
    1    1/38   default     inactive
    1    1/39   default     inactive
    1    1/40   default     inactive
    1    1/41   default     inactive
    1    1/42   default     inactive
    1    1/43   default     inactive
    1    1/44   default     inactive
    1    1/45   default     inactive
    1    1/46   default     inactive
    1    1/47   default     inactive
    1    1/48   default     inactive
    1    1/49   default     inactive
    1    1/50   default     inactive
````

<details>
<summary>Réponse de l'IA</summary>

Le switch est encore vierge : seul le VLAN 1 existe, et les 50 ports y sont. C'est une bonne base, il n'y a rien à supprimer, donc pas besoin de `no vlan 99`. Les numéros de ports correspondent aussi au plan (1/1 à 1/50).

Collez les blocs **un par un**, en attendant le retour de `->` entre chaque.

**1. Créer les VLAN**

```
system name SW-L3
vlan 10 enable name "MGMT"
vlan 20 enable name "SERVEURS"
vlan 30 enable name "DMZ"
vlan 40 enable name "ACCUEIL"
vlan 50 enable name "ASSEMBLAGE"
```

```
vlan 60 enable name "RESERVE"
vlan 70 enable name "IMPRIMANTES"
vlan 80 enable name "EXTERNE"
vlan 999 disable name "INUTILISE"
show vlan
```

Vérifiez que vous voyez **10 VLAN** : 1, 10, 20, 30, 40, 50, 60, 70, 80 et 999. S'il en manque un, retapez sa ligne avant de continuer.

**2. Attribuer les ports**

```
vlan 20 port default 1/1
vlan 30 port default 1/2
vlan 10 port default 1/3-4
vlan 40 port default 1/5-15
vlan 50 port default 1/16-27
```

```
vlan 60 port default 1/28-39
vlan 70 port default 1/40-46
vlan 80 port default 1/47-48
vlan 999 port default 1/49-50
interfaces 1/49-50 admin down
```

**3. Vérifier, puis enregistrer**

```
show vlan port
```

Plus aucun port ne doit être dans le VLAN 1. Si c'est bon :

```
write memory
```

`inactive` et `oper off` sont normaux : rien n'est branché sur les ports pour l'instant. Un VLAN passe à `on` dès qu'une machine allumée est branchée sur un de ses ports.

Si une ligne affiche `ERROR`, copiez-la-moi avec le message. Sinon, envoyez-moi les nouveaux `show vlan` et `show vlan port` : je fermerai l'issue #7 et on passera aux adresses IP (#8).

</details>

## Prompt 6 : 14/12/2026 à 12:06

````text
pourquoi creer un vlan 999 si on le desactive ?
````

<details>
<summary>Réponse de l'IA</summary>

Parce qu'**un port appartient toujours à un VLAN**. Si on ne choisit rien, il reste dans le VLAN 1, celui par défaut. Le VLAN 999 sert de « parking » pour les ports inutilisés.

Il y a donc deux protections :

| Protection | Commande | Effet |
|---|---|---|
| Port coupé | `interfaces 1/49-50 admin down` | Rien ne passe si on branche un câble |
| VLAN parking désactivé | `vlan 999 disable` | Même si quelqu'un rallume le port, le trafic n'est pas transmis |

Le VLAN 999 n'a en plus ni adresse IP, ni passerelle, ni DHCP : il ne mène nulle part. Le numéro 999 est une simple habitude, pour le repérer facilement. On aurait pu en prendre un autre.

**Est-ce obligatoire ?** Non. Chez vous, il ne concerne que les 2 ports SFP+ (1/49 et 1/50), et ils sont déjà coupés. Le réseau marcherait pareil sans lui. C'est une bonne pratique de sécurité qui coûte une ligne, et elle sera plus utile si d'autres ports se libèrent.

**Si le prof vous pose la question :** « Les ports inutilisés sont coupés et rangés dans un VLAN désactivé. Si un port est réactivé par erreur, la personne branchée n'accède à aucun réseau. »

</details>

## Prompt 7 : 14/12/2026 à 12:12

````text
show vlan
                              stree                 mble   src        
 vlan  type  admin   oper   1x1   flat   auth   ip   tag   lrn   name
-----+-----+------+------+------+------+----+-----+-----+------+----------
   1    std   on    off     on    on     off   off   off     on   VLAN 1                          
  10    std   on    off     on    on     off   off   off     on   MGMT                            
  20    std   on    off     on    on     off   off   off     on   SERVEURS                        
  30    std   on    off     on    on     off   off   off     on   DMZ                             
  40    std   on    off     on    on     off   off   off     on   ACCUEIL                         
  50    std   on    off     on    on     off   off   off     on   ASSEMBLAGE                      
  60    std   on    off     on    on     off   off   off     on   RESERVE                         
  70    std   on    off     on    on     off   off   off     on   IMPRIMANTES                     
  80    std   on    off     on    on     off   off   off     on   EXTERNE                         
 999    std  off    off     on    on     off   off   off     on   INUTILISE
````

<details>
<summary>Réponse de l'IA</summary>

Les **10 VLAN sont bien créés**, avec les bons noms. Le 999 est à `admin off`, comme prévu. `oper off` et `ip off` sont normaux : rien n'est branché, et les adresses IP viennent à l'étape suivante.

Enregistrez déjà ce résultat :

```
write memory
```

**Attribuez ensuite les ports**, un bloc à la fois :

```
vlan 20 port default 1/1
vlan 30 port default 1/2
vlan 10 port default 1/3-4
vlan 40 port default 1/5-15
vlan 50 port default 1/16-27
```

```
vlan 60 port default 1/28-39
vlan 70 port default 1/40-46
vlan 80 port default 1/47-48
vlan 999 port default 1/49-50
interfaces 1/49-50 admin down
```

**Vérifiez :**

```
show vlan port
```

| VLAN | Ports attendus |
|---|---|
| 20 | 1/1 |
| 30 | 1/2 |
| 10 | 1/3 et 1/4 |
| 40 | 1/5 à 1/15 |
| 50 | 1/16 à 1/27 |
| 60 | 1/28 à 1/39 |
| 70 | 1/40 à 1/46 |
| 80 | 1/47 et 1/48 |
| 999 | 1/49 et 1/50 |

Si vous avez déjà fait cette partie, envoyez-moi directement le résultat de `show vlan port`. S'il est bon, refaites `write memory`. Je mettrai alors l'issue #7 et le cahier de bord à jour, puis on passera aux adresses IP.

</details>

## Prompt 8 : 14/12/2026 à 12:16

````text
-> show vlan port
 vlan   port     type      status
------+-------+---------+-------------
   10    1/3    default     inactive
   10    1/4    default     inactive
   20    1/1    default     inactive
   30    1/2    default     inactive
   40    1/5    default     inactive
   40    1/6    default     inactive
   40    1/7    default     inactive
   40    1/8    default     inactive
   40    1/9    default     inactive
   40    1/10   default     inactive
   40    1/11   default     inactive
   40    1/12   default     inactive
   40    1/13   default     inactive
   40    1/14   default     inactive
   40    1/15   default     inactive
   50    1/16   default     inactive
   50    1/17   default     inactive
   50    1/18   default     inactive
   50    1/19   default     inactive
   50    1/20   default     inactive
   50    1/21   default     inactive
   50    1/22   default     inactive
   50    1/23   default     inactive
   50    1/24   default     inactive
   50    1/25   default     inactive
   50    1/26   default     inactive
   50    1/27   default     inactive
   60    1/28   default     inactive
   60    1/29   default     inactive
   60    1/30   default     inactive
   60    1/31   default     inactive
   60    1/32   default     inactive
   60    1/33   default     inactive
   60    1/34   default     inactive
   60    1/35   default     inactive
   60    1/36   default     inactive
   60    1/37   default     inactive
   60    1/38   default     inactive
   60    1/39   default     inactive
   70    1/40   default     inactive
   70    1/41   default     inactive
   70    1/42   default     inactive
   70    1/43   default     inactive
   70    1/44   default     inactive
   70    1/45   default     inactive
   70    1/46   default     inactive
   80    1/47   default     inactive
   80    1/48   default     inactive
  999    1/49   default     inactive
  999    1/50   default     inactive
````

<details>
<summary>Réponse de l'IA</summary>

Les 50 ports sont tous dans le bon VLAN. Je mets à jour les documents et les issues.

**Les VLAN et les ports sont bons**, tout correspond au plan. J'ai mis à jour le cahier de bord, le journal IA et les issues, puis publié.

Il reste une case à cocher dans l'issue #7, l'enregistrement. Si vous ne l'avez pas fait depuis l'attribution des ports, tapez :

```
write memory
```

Confirmez-moi que c'est passé sans erreur, et je fermerai la #7.

## Issue #8 : les adresses IP

Chaque VLAN reçoit l'adresse en `.1`, qui sera la **passerelle** de ses machines. C'est ce qui permet au switch de faire passer le trafic d'un VLAN à l'autre.

```
ip interface "MGMT" address 10.20.10.1 mask 255.255.255.0 vlan 10
ip interface "SERVEURS" address 10.20.20.1 mask 255.255.255.0 vlan 20
ip interface "DMZ" address 10.20.30.1 mask 255.255.255.0 vlan 30
ip interface "ACCUEIL" address 10.20.40.1 mask 255.255.255.0 vlan 40
```

```
ip interface "ASSEMBLAGE" address 10.20.50.1 mask 255.255.255.0 vlan 50
ip interface "RESERVE" address 10.20.60.1 mask 255.255.255.0 vlan 60
ip interface "IMPRIMANTES" address 10.20.70.1 mask 255.255.255.0 vlan 70
ip interface "EXTERNE" address 10.20.80.1 mask 255.255.255.0 vlan 80
show ip interface
```

Les interfaces seront sans doute affichées `DOWN` : c'est normal, une interface ne s'active que si une machine est branchée dans son VLAN.

## Premier vrai test

Prenez deux PC :

| | PC 1 | PC 2 |
|---|---|---|
| Port | 1/3 | 1/5 |
| Adresse | 10.20.10.50 | 10.20.40.50 |
| Masque | 255.255.255.0 | 255.255.255.0 |
| Passerelle | 10.20.10.1 | 10.20.40.1 |

1. Depuis le PC 1 : `ping 10.20.10.1` (sa passerelle).
2. Puis `ping 10.20.40.1` (la passerelle de l'autre VLAN).
3. Enfin `ping 10.20.40.50` (le PC 2).

Si seul le dernier échoue, c'est probablement le pare-feu Windows du PC 2, qui bloque souvent le ping.

Envoyez-moi `show ip interface` et le résultat des pings. Tant que les ACL ne sont pas en place, tous les VLAN peuvent communiquer entre eux : c'est attendu à cette étape.

</details>

## Prompt 9 : 14/12/2026 à 12:17

````text
write memory passé sans erreur
````

<details>
<summary>Réponse de l'IA</summary>

*Réponse en cours.*

</details>
