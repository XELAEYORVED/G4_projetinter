# Plan d'adressage : L'Inventaire

Auteur : Nicolas Nauts, groupe 4.

Version du 16 décembre 2026, mise à jour avec `materiel.csv` et `employes.csv`, le DHCP du réseau visiteurs (VLAN 80) et le serveur de sauvegarde.

## Principes

- Réseau global : `10.20.0.0/16`, découpé en un `/24` par VLAN.
- Le numéro du VLAN est le troisième nombre de l'adresse : VLAN 40 = `10.20.40.0/24`.
- Le switch Alcatel L3 fait le routage entre les VLAN. Il est la passerelle en `.1` dans chaque VLAN utilisateur et serveur.
- Découpage de chaque `/24` :
  - `.1` : passerelle
  - `.2` à `.99` : adresses fixes
  - `.100` à `.200` : DHCP, si le VLAN l'utilise
  - `.201` à `.254` : libre
- Les adresses fixes et le DHCP ont des plages séparées pour éviter les conflits d'adresses et reconnaître facilement le type de machine.

## Architecture du labo

Tout est branché en câble sur le switch, en réseau local, sans Wi-Fi ni routeur.

| Machine | VLAN | Rôle |
|---|---|---|
| PC avec machine virtuelle Windows Server | 20 | Active Directory, DNS, DHCP |
| PC avec serveur Linux | 30 | Base de données, intranet et extranet |
| PC de sauvegarde (AlmaLinux) | 20 | Sauvegarde de la base, des documents et des configurations du serveur Linux |
| PC client | 80 | Simule un partenaire qui se connecte depuis l'extérieur |
| PC d'administration | 10 | Gestion du switch et des serveurs, copie des sauvegardes |

## VLAN

| VLAN | Nom | Réseau | Passerelle | DHCP | Usage |
|---|---|---|---|---|---|
| 10 | MGMT | 10.20.10.0/24 | 10.20.10.1 | Non | Administration du switch et des serveurs |
| 20 | SERVEURS | 10.20.20.0/24 | 10.20.20.1 | Non | Windows Server, serveur de sauvegarde |
| 30 | DMZ | 10.20.30.0/24 | 10.20.30.1 | Non | Serveur Linux |
| 40 | ACCUEIL | 10.20.40.0/24 | 10.20.40.1 | .100 à .200 | Poste partagé, remise des lots |
| 50 | ASSEMBLAGE | 10.20.50.0/24 | 10.20.50.1 | .100 à .200 | Postes de préparation, responsable qualité |
| 60 | RESERVE | 10.20.60.0/24 | 10.20.60.1 | .100 à .200 | Poste de comptage, coordination |
| 70 | IMPRIMANTES | 10.20.70.0/24 | 10.20.70.1 | Non | Imprimantes |
| 80 | EXTERNE | 10.20.80.0/24 | 10.20.80.1 | .100 à .200 | Partenaires, accès depuis l'extérieur |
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
| PC-ADMIN | 10 | 10.20.10.50 | au choix | Poste d'administration |
| SRV-AD | 20 | 10.20.20.10 | Windows Server (VM) | Active Directory, DNS, DHCP |
| SRV-BACKUP | 20 | 10.20.20.40 | AlmaLinux | Sauvegardes (PC séparé des serveurs sauvegardés) |
| SRV-LINUX | 30 | 10.20.30.10 | Linux | Extranet PHP |
| SRV-LINUX | 30 | 10.20.30.20 | Linux | Intranet PHP (deuxième adresse de la même carte) |
| PC-CLIENT | 80 | DHCP (.100 à .200) | au choix | Partenaire externe |
| ACC-IMP-01 | 70 | 10.20.70.11 | | Imprimante réseau, Accueil |
| ACC-IMP-02 | 70 | 10.20.70.12 | | Imprimante réseau, Accueil |
| ACC-IMP-03 | 70 | 10.20.70.13 | | Imprimante réseau, Accueil |
| ATL-IMP-01 | 70 | 10.20.70.21 | | Imprimante réseau, Assemblage |
| ATL-IMP-02 | 70 | 10.20.70.22 | | Imprimante réseau, Assemblage |
| ATL-IMP-03 | 70 | 10.20.70.23 | | Imprimante réseau, Assemblage |
| RES-IMP-01 | 70 | 10.20.70.31 | | Imprimante réseau, Réserve |

Le serveur Linux a deux adresses pour que le switch puisse autoriser l'extranet aux partenaires sans leur ouvrir l'intranet. Dans Apache, chaque site doit répondre uniquement sur son adresse. MySQL doit écouter uniquement en local (`127.0.0.1`).

Il n'y a pas de route par défaut : le réseau n'a pas de sortie Internet.

## DHCP et DNS

- SRV-AD distribue les adresses des VLAN 40, 50, 60 et 80 (réseau visiteurs simulé).
- Le switch relaie les demandes DHCP de ces VLAN vers `10.20.20.10`.

| Option | Valeur |
|---|---|
| Passerelle | `.1` du VLAN |
| DNS | 10.20.20.10 |
| Domaine | inventaire.lan |

| Nom DNS | Adresse |
|---|---|
| intranet.inventaire.lan | 10.20.30.20 |
| extranet.inventaire.lan | 10.20.30.10 |

PC-CLIENT a une adresse fixe et n'utilise pas le DNS interne, car un partenaire externe ne doit pas accéder à SRV-AD. Il trouve l'extranet grâce à une ligne dans son fichier `hosts` :

```
10.20.30.10 extranet.inventaire.lan
```

## Flux autorisés

Tout ce qui n'est pas dans ce tableau est bloqué entre les VLAN.

| Source | Destination | Ports | Raison |
|---|---|---|---|
| VLAN 40, 50, 60 | SRV-AD | TCP/UDP 53, 88, 389, 464 ; UDP 67, 123 ; TCP 135, 445, 636, 3268, 49152-65535 | Connexion au domaine, DNS, DHCP |
| VLAN 40, 50, 60 | Intranet (10.20.30.20) | TCP 443 | Intranet |
| VLAN 40, 50, 60 | VLAN 70 | TCP 631, 9100 | Impression |
| VLAN 80 | Extranet (10.20.30.10) | TCP 443 | Suivi des dossiers par les partenaires |
| VLAN 80 | SRV-AD | TCP/UDP 53 | DNS : trouver l'extranet par son nom (le DHCP passe par le relais du switch) |
| SRV-BACKUP | SRV-LINUX (10.20.30.10) | TCP 22 | Récupérer la base, les documents et les configurations (SSH, rsync) |
| SRV-BACKUP | SRV-AD | TCP/UDP 53 ; UDP 123 | DNS et heure |
| SRV-LINUX | SRV-AD | TCP/UDP 53 ; UDP 123 ; TCP 636 | DNS, heure, connexion avec le compte Active Directory |
| PC-ADMIN | Tous les VLAN | Tous | Administration et copie des sauvegardes |

À savoir :

- Les ACL du switch ne suivent pas les connexions : il faut aussi autoriser le trafic de retour.
- Les ACL filtrent aussi ce que le switch envoie lui-même : ses réponses au ping et son relais DHCP sont autorisés par deux règles.
- Le ping est autorisé vers les passerelles et depuis PC-ADMIN, pour le dépannage.
- Le serveur Linux est dans un autre VLAN que Windows Server, car il est accessible aux partenaires. S'il est attaqué, il n'atteint que trois services de SRV-AD.
- Limite connue : l'intranet, l'extranet et la base de données sont sur la même machine. Une attaque réussie sur l'extranet pourrait toucher les trois.

## Ports du switch (OS6450-P48L)

48 ports cuivre PoE (1/1 à 1/48) et 2 ports SFP+ (1/49 et 1/50). Configuration complète : `config_switch.md`.

| Ports | VLAN | Mode | Branchement |
|---|---|---|---|
| 1/1 | 20 | Non tagué | PC avec la VM Windows Server |
| 1/2 | 30 | Non tagué | PC avec le serveur Linux |
| 1/3 | 10 | Non tagué | Administration (PC-ADMIN) |
| 1/4 | 20 | Non tagué | PC de sauvegarde (SRV-BACKUP) |
| 1/5 à 1/15 | 40 | Non tagué | Accueil : 10 postes, 1 port libre |
| 1/16 à 1/27 | 50 | Non tagué | Assemblage : 11 postes, 1 port libre |
| 1/28 à 1/39 | 60 | Non tagué | Réserve : 11 postes, 1 port libre |
| 1/40 à 1/46 | 70 | Non tagué | 7 imprimantes |
| 1/47 à 1/48 | 80 | Non tagué | Partenaires externes |
| 1/49 à 1/50 | 999 | Désactivé | Ports SFP+ libres |

Aucun port n'est tagué : chaque machine est dans un seul VLAN. Les machines virtuelles doivent être en mode **pont (bridge)** sur la carte réseau reliée au switch.

Limite connue : les 48 ports cuivre sont tous attribués. Il faudrait un deuxième switch pour s'agrandir.

## Décisions confirmées

- [x] 32 postes et 7 imprimantes, tous en filaire, portables compris
- [x] Switch Alcatel-Lucent OS6450-P48L, AOS 6.6.5.77.R02
- [x] Réseau local isolé : pas de conflit avec le réseau de l'école
- [x] Deux serveurs : Windows Server (VM) et Linux
- [x] Les partenaires se connectent depuis l'extérieur, simulé par un PC dans le VLAN 80
