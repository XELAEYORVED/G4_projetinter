# Schéma réseau : L'Inventaire

Version du 15 décembre 2026, conforme à la configuration relevée sur le switch ce jour-là ([config_finale_switch.txt](config_finale_switch.txt)).

Documents liés : [plan d'adressage](plan_adressage.md), [configuration du switch](config_switch.md), [cahier de bord](cahier_de_bord.md).

## Comment lire le schéma

- **Un cadre = un VLAN.** Chaque VLAN est un réseau séparé en `/24`, et son numéro est le troisième nombre de l'adresse (VLAN 40 = `10.20.40.0/24`).
- **En haut : administration et serveurs.** PC-ADMIN gère le réseau. SRV-AD (Windows Server) fournit le domaine, le DNS et le DHCP. SRV-LINUX héberge l'intranet, l'extranet et la base de données. PC-CLIENT joue le rôle d'un partenaire externe.
- **En bas : les départements et les imprimantes.** Les postes reçoivent leur adresse par DHCP, et les imprimantes ont une adresse fixe.
- **Au centre : le switch SW-L3.** C'est le seul équipement réseau. Il sert de passerelle (`.1`) à chaque VLAN, route le trafic entre eux et le filtre avec ses ACL.
- **Les étiquettes sur les liens** indiquent les ports du switch attribués au VLAN.
- Le réseau est isolé : pas de routeur ni d'accès Internet. Les ports SFP+ 1/49 et 1/50 sont dans le VLAN 999, désactivé.

## Schéma des VLAN

Le même schéma existe en image : [schema_reseau.svg](schema_reseau.svg), pour le dossier et la présentation.

```mermaid
flowchart TB
    MGMT["<b>VLAN 10 · MGMT</b><br/>10.20.10.0/24<br/>PC-ADMIN 10.20.10.50<br/>Administration en SSH"]
    SRV["<b>VLAN 20 · SERVEURS</b><br/>10.20.20.0/24<br/>SRV-AD 10.20.20.10<br/>Windows Server : AD, DNS, DHCP"]
    DMZ["<b>VLAN 30 · DMZ</b><br/>10.20.30.0/24<br/>SRV-LINUX<br/>.10 extranet · .20 intranet · MySQL local"]
    EXT["<b>VLAN 80 · EXTERNE</b><br/>10.20.80.0/24<br/>PC-CLIENT 10.20.80.50<br/>Partenaire simulé"]

    SW{{"<b>SW-L3</b> · Alcatel-Lucent OS6450-P48L<br/>Passerelle .1 de chaque VLAN · routage entre VLAN<br/>Relais DHCP vers 10.20.20.10 · ACL : 19 règles"}}

    ACC["<b>VLAN 40 · ACCUEIL</b><br/>10.20.40.0/24<br/>10 postes · DHCP .100 à .200"]
    ATL["<b>VLAN 50 · ASSEMBLAGE</b><br/>10.20.50.0/24<br/>11 postes · DHCP .100 à .200"]
    RES["<b>VLAN 60 · RÉSERVE</b><br/>10.20.60.0/24<br/>11 postes · DHCP .100 à .200"]
    IMP["<b>VLAN 70 · IMPRIMANTES</b><br/>10.20.70.0/24<br/>7 imprimantes, adresses fixes"]

    MGMT ---|"1/3 – 1/4"| SW
    SRV ---|"1/1"| SW
    DMZ ---|"1/2"| SW
    EXT ---|"1/47 – 1/48"| SW
    SW ---|"1/5 – 1/15"| ACC
    SW ---|"1/16 – 1/27"| ATL
    SW ---|"1/28 – 1/39"| RES
    SW ---|"1/40 – 1/46"| IMP

    classDef mgmt fill:#f1f5f9,stroke:#475569,color:#0f172a
    classDef srv fill:#eff6ff,stroke:#2563eb,color:#0f172a
    classDef dmz fill:#fffbeb,stroke:#d97706,color:#0f172a
    classDef ext fill:#fef2f2,stroke:#dc2626,color:#0f172a
    classDef postes fill:#ecfdf5,stroke:#059669,color:#0f172a
    classDef imp fill:#f5f3ff,stroke:#7c3aed,color:#0f172a
    classDef sw fill:#1e293b,stroke:#0f172a,color:#ffffff
    class MGMT mgmt
    class SRV srv
    class DMZ dmz
    class EXT ext
    class ACC,ATL,RES postes
    class IMP imp
    class SW sw
```

## Flux autorisés entre les VLAN

Par défaut, les ACL du switch bloquent tout le trafic entre les VLAN. Seuls les flux ci-dessous sont ouverts. Une flèche va de la machine qui ouvre la connexion vers celle qui répond, et l'étiquette donne les ports.

- **Postes → SRV-AD :** connexion au domaine, DNS et DHCP. Le switch relaie les demandes DHCP vers `10.20.20.10`.
- **Postes → intranet et imprimantes :** l'intranet sur le port 443, l'impression sur les ports 631 et 9100.
- **Partenaire → extranet :** le port 443 de `10.20.30.10`, et rien d'autre.
- **SRV-LINUX → SRV-AD :** DNS, heure et LDAPS, pour la connexion avec les comptes Active Directory.
- **PC-ADMIN → tout le réseau :** administration et copie des sauvegardes. C'est le seul poste qui peut se connecter au switch en SSH.

```mermaid
flowchart LR
    POSTES["Postes<br/>VLAN 40, 50, 60"]
    ADMIN["PC-ADMIN<br/>10.20.10.50"]
    CLIENT["PC-CLIENT<br/>VLAN 80"]
    AD["SRV-AD<br/>10.20.20.10"]
    INTRA["Intranet<br/>10.20.30.20"]
    EXTRA["Extranet<br/>10.20.30.10"]
    IMPR["Imprimantes<br/>VLAN 70"]
    TOUT["Tout le réseau<br/>switch compris"]

    POSTES -->|"AD, DNS, DHCP"| AD
    POSTES -->|"TCP 443"| INTRA
    POSTES -->|"TCP 631, 9100"| IMPR
    CLIENT -->|"TCP 443"| EXTRA
    EXTRA -->|"DNS 53, NTP 123, LDAPS 636"| AD
    ADMIN -->|"tous les ports"| TOUT

    classDef postes fill:#ecfdf5,stroke:#059669,color:#0f172a
    classDef srv fill:#eff6ff,stroke:#2563eb,color:#0f172a
    classDef dmz fill:#fffbeb,stroke:#d97706,color:#0f172a
    classDef ext fill:#fef2f2,stroke:#dc2626,color:#0f172a
    classDef mgmt fill:#f1f5f9,stroke:#475569,color:#0f172a
    classDef imp fill:#f5f3ff,stroke:#7c3aed,color:#0f172a
    class POSTES postes
    class AD srv
    class INTRA,EXTRA dmz
    class CLIENT ext
    class ADMIN,TOUT mgmt
    class IMPR imp
```

`EXTRA → SRV-AD` représente le serveur Linux : l'intranet et l'extranet sont sur la même machine. Le détail des règles est dans [config_switch.md](config_switch.md), et la configuration exacte relevée sur le switch dans [config_finale_switch.txt](config_finale_switch.txt).
