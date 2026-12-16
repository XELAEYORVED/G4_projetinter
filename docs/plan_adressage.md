# Plan d'adressage : L'Inventaire

> **Première version (14 décembre), remplacée par [`switch/plan_adressage.md`](switch/plan_adressage.md).** Les serveurs SRV-DB, SRV-INTRA, SRV-EXTRA et SRV-BACKUP n'existent pas : une seule VM Linux (SRV-LINUX, 10.20.30.10 et 10.20.30.20) porte l'intranet, l'extranet et la base.

Version du 14 décembre 2026, mise à jour avec `materiel.csv` et `employes.csv`.

## Principes

- Réseau global : `10.20.0.0/16`, découpé en un `/24` par VLAN.
- Le numéro du VLAN est le troisième nombre de l'adresse : VLAN 40 = `10.20.40.0/24`.
- Le switch Alcatel L3 fait le routage entre les VLAN. Il est la passerelle en `.1` dans chaque VLAN utilisateur et serveur.
- Découpage de chaque `/24` :
  - `.1` : passerelle
  - `.2` à `.99` : adresses fixes
  - `.100` à `.200` : DHCP, si le VLAN l'utilise
  - `.201` à `.254` : libre

## VLAN

| VLAN | Nom | Réseau | Passerelle | DHCP | Usage |
|---|---|---|---|---|---|
| 10 | MGMT | 10.20.10.0/24 | 10.20.10.1 | Non | Administration du switch, du point d'accès et des serveurs |
| 20 | SERVEURS | 10.20.20.0/24 | 10.20.20.1 | Non | Serveurs internes |
| 30 | DMZ | 10.20.30.0/24 | 10.20.30.1 | Non | Extranet des partenaires |
| 40 | ACCUEIL | 10.20.40.0/24 | 10.20.40.1 | .100 à .200 | Poste partagé, remise des lots |
| 50 | ASSEMBLAGE | 10.20.50.0/24 | 10.20.50.1 | .100 à .200 | Postes de préparation, responsable qualité |
| 60 | RESERVE | 10.20.60.0/24 | 10.20.60.1 | .100 à .200 | Poste de comptage, coordination |
| 70 | IMPRIMANTES | 10.20.70.0/24 | 10.20.70.1 | Non | Imprimantes |
| 80 | VISITEURS | 10.20.80.0/24 | 10.20.80.1 | .100 à .200 | Appareils des partenaires (Wi-Fi) |
| 99 | TRANSIT | 10.20.99.0/30 | 10.20.99.2 | Non | Lien entre le switch et le routeur ou pare-feu |
| 999 | INUTILISE | aucun | aucune | Non | Ports non utilisés, désactivés |

## Matériel par département

| Département | VLAN | Postes fixes | Postes partagés | Portables | Total postes | Imprimantes | Employés |
|---|---|---|---|---|---|---|---|
| ACC, Accueil et remises | 40 | 5 | 2 | 3 | 10 | 3 | 11 |
| ATL, Assemblage | 50 | 4 | 4 | 3 | 11 | 3 | 14 |
| RES, Réserve et coordination | 60 | 6 | 3 | 2 | 11 | 1 | 10 |
| **Total** | | **15** | **9** | **8** | **32** | **7** | **35** |

Les 32 postes reçoivent leur adresse par DHCP. Les 7 imprimantes ont une adresse fixe dans le VLAN 70. Douze employés n'ont pas de poste individuel et utilisent les postes partagés.

## Adresses fixes

| Équipement | VLAN | Adresse | Système | Rôle |
|---|---|---|---|---|
| SW-L3 | 10 | 10.20.10.1 | Alcatel | Switch, routage entre VLAN |
| HYPERVISEUR | 10 | 10.20.10.10 | à définir | Hôte des machines virtuelles |
| AP-01 | 10 | 10.20.10.5 | à définir | Point d'accès Wi-Fi |
| PC-ADMIN | 10 | 10.20.10.50 | à définir | Poste d'administration |
| SRV-AD | 20 | 10.20.20.10 | Windows Server | Active Directory, DNS, DHCP |
| SRV-DB | 20 | 10.20.20.20 | Linux | Base de données |
| SRV-INTRA | 20 | 10.20.20.30 | Linux | Intranet PHP |
| SRV-BACKUP | 20 | 10.20.20.40 | Linux | Sauvegardes |
| SRV-EXTRA | 30 | 10.20.30.10 | Linux | Extranet PHP |
| ACC-IMP-01 | 70 | 10.20.70.11 | | Imprimante réseau, Accueil |
| ACC-IMP-02 | 70 | 10.20.70.12 | | Imprimante réseau, Accueil |
| ACC-IMP-03 | 70 | 10.20.70.13 | | Imprimante réseau, Accueil |
| ATL-IMP-01 | 70 | 10.20.70.21 | | Imprimante réseau, Assemblage |
| ATL-IMP-02 | 70 | 10.20.70.22 | | Imprimante réseau, Assemblage |
| ATL-IMP-03 | 70 | 10.20.70.23 | | Imprimante réseau, Assemblage |
| RES-IMP-01 | 70 | 10.20.70.31 | | Imprimante réseau, Réserve |
| SW-L3 | 99 | 10.20.99.1 | Alcatel | Côté switch du lien de transit |
| ROUTEUR | 99 | 10.20.99.2 | à définir | Sortie Internet |

Route par défaut du switch : `0.0.0.0/0` vers `10.20.99.2`.

Le routeur a besoin de la route retour : `10.20.0.0/16` vers `10.20.99.1`.

## DHCP et DNS

- SRV-AD distribue les adresses des VLAN 40, 50, 60 et 80.
- Le switch relaie les demandes DHCP de ces VLAN vers `10.20.20.10`.

| Option | Valeur |
|---|---|
| Passerelle | `.1` du VLAN |
| DNS | 10.20.20.10 |
| Domaine (VLAN 40, 50, 60) | inventaire.lan |

| Nom DNS | Adresse |
|---|---|
| intranet.inventaire.lan | 10.20.30.20 |
| extranet.inventaire.lan | 10.20.30.10 |

## Flux autorisés

Tout ce qui n'est pas dans ce tableau est bloqué entre les VLAN.

| Source | Destination | Ports | Raison |
|---|---|---|---|
| VLAN 40, 50, 60 | SRV-AD | TCP/UDP 53, 88, 389, 464 ; UDP 67, 123 ; TCP 135, 445, 636, 3268, 49152-65535 | Connexion au domaine, DNS, DHCP |
| VLAN 40, 50, 60 | SRV-INTRA | TCP 443 | Intranet |
| VLAN 40, 50, 60 | VLAN 70 | TCP 631, 9100 | Impression |
| VLAN 80 | SRV-EXTRA | TCP 443 | Suivi des dossiers |
| VLAN 80 | SRV-AD | TCP/UDP 53 ; UDP 67 | DNS et DHCP seulement |
| SRV-INTRA | SRV-AD | TCP/UDP 53 ; TCP 636 | Connexion avec le compte Active Directory |
| SRV-EXTRA | SRV-DB | TCP 3306 | Données des commandes (compte SQL limité) |
| SRV-EXTRA | SRV-AD | TCP/UDP 53 | Résolution DNS |
| SRV-BACKUP | SRV-EXTRA | TCP 22 | Sauvegarde |
| PC-ADMIN | Tous les VLAN | Tous | Administration |
| VLAN 20, 30, 40, 50, 60, 80 | Internet | TCP 80, 443 | Navigation et mises à jour |
| SRV-AD | Internet | TCP/UDP 53 ; UDP 123 | Résolution DNS externe et heure |

À savoir :

- Les ACL du switch ne suivent pas les connexions : il faut aussi autoriser le trafic de retour.
- Le ping est autorisé vers les passerelles et depuis PC-ADMIN, pour le dépannage.
- SRV-INTRA, SRV-DB et SRV-BACKUP sont dans le même VLAN. Leurs échanges ne passent pas par les ACL entre VLAN : il faut les filtrer avec le pare-feu de chaque serveur.
- Le switch bloque le trafic entre VLAN. Les ports autorisés vers Internet se règlent sur le routeur ou pare-feu.

## Ports du switch (OS6450-P48L)

48 ports cuivre PoE (1/1 à 1/48) et 2 ports SFP+ (1/49 et 1/50). Configuration complète : `config_switch.md`.

| Ports | VLAN | Mode | Branchement |
|---|---|---|---|
| 1/1 | 99 | Non tagué | Routeur ou pare-feu |
| 1/2 | 10 non tagué, 20 et 30 tagués | Mixte | Hôte des machines virtuelles |
| 1/3 | 10 non tagué, 80 tagué | Mixte | Point d'accès Wi-Fi |
| 1/4 | 10 | Non tagué | PC-ADMIN |
| 1/5 à 1/15 | 40 | Non tagué | Accueil : 10 postes, 1 port libre |
| 1/16 à 1/27 | 50 | Non tagué | Assemblage : 11 postes, 1 port libre |
| 1/28 à 1/39 | 60 | Non tagué | Réserve : 11 postes, 1 port libre |
| 1/40 à 1/46 | 70 | Non tagué | 7 imprimantes |
| 1/47 | 20 | Non tagué | Serveur physique éventuel |
| 1/48 | 80 | Non tagué | Test du réseau visiteurs en filaire |
| 1/49 à 1/50 | 999 | Désactivé | Ports SFP+ libres |

Limite connue : les 48 ports cuivre sont tous attribués. Si les 8 portables passent en Wi-Fi, 8 ports se libèrent. Sinon, il faudra un deuxième switch pour s'agrandir.

## À confirmer

- [x] Nombre de postes et d'imprimantes par zone : 32 postes et 7 imprimantes
- [ ] Portables des employés : en filaire ou en Wi-Fi ? En Wi-Fi, il faut aussi taguer les VLAN 40, 50 et 60 sur le port 1/3
- [x] Modèle du switch : Alcatel-Lucent OS6450-P48L
- [x] Version d'AOS du switch : 6.6.5.77.R02
- [ ] Licence gigabit du switch
- [ ] `10.20.0.0/16` n'est pas déjà utilisé par le réseau de l'école (`10.10.x.x` est déjà pris par l'école)
- [ ] Présence d'un routeur ou pare-feu et d'un point d'accès Wi-Fi
- [ ] Nombre de machines physiques ou virtuelles disponibles
- [ ] Accès des partenaires : sur place seulement, ou aussi depuis Internet
