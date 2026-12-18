# Schéma réseau : L'Inventaire

Auteur : Nicolas Nauts, groupe 4.
Version du 18 décembre 2026, conforme à la configuration de référence ([config_finale_switch.txt](config_finale_switch.txt)).

Documents liés : [plan d'adressage](plan_adressage.md), [configuration du switch](config_switch.md), [cahier de bord](cahier_de_bord_switch.md).

## Comment lire le schéma

- **Un cadre = un VLAN.** Chaque VLAN est un réseau séparé en `/24`, et son numéro est le troisième nombre de l'adresse (VLAN 40 = `10.20.40.0/24`).
- **En haut : administration et serveurs.** PC-ADMIN gère le réseau. SRV-AD (Windows Server) fournit le domaine, le DNS et le DHCP. SRV-BACKUP (AlmaLinux) récupère les sauvegardes du serveur Linux. SRV-LINUX héberge l'intranet, l'extranet et la base de données. PC-CLIENT joue le rôle d'un partenaire externe et reçoit son adresse par DHCP.
- **En bas : les départements et les imprimantes.** Les postes reçoivent leur adresse par DHCP, et les imprimantes ont une adresse fixe.
- **Au centre : le switch SW-L3.** C'est le seul équipement réseau. Il sert de passerelle (`.1`) à chaque VLAN, route le trafic entre eux et le filtre avec ses ACL.
- **Les étiquettes sur les liens** indiquent les ports du switch attribués au VLAN.
- Le réseau est isolé : pas de routeur ni d'accès Internet. Les ports SFP+ 1/49 et 1/50 sont dans le VLAN 999, désactivé.

## Schéma des VLAN

![Schéma des VLAN](schema_reseau.svg)

Le même schéma est exporté en PNG pour le dossier et la présentation : [schema_reseau.png](schema_reseau.png).

## Flux autorisés entre les VLAN

Par défaut, les ACL du switch bloquent tout le trafic entre les VLAN. Seuls les flux ci-dessous sont ouverts. Une flèche va de la machine qui ouvre la connexion vers celle qui répond, et l'étiquette donne les ports.

- **Postes → SRV-AD :** connexion au domaine, DNS et DHCP. Le switch relaie les demandes DHCP vers `10.20.20.10`.
- **Postes → intranet et imprimantes :** l'intranet sur le port 443, l'impression sur les ports 631 et 9100.
- **Partenaire → extranet et DNS :** le port 443 de `10.20.30.10`, et le DNS de SRV-AD (port 53) pour trouver `extranet.inventaire.lan`. Son adresse lui vient par le relais DHCP du switch.
- **SRV-LINUX → SRV-AD :** DNS, heure et LDAPS, pour la connexion avec les comptes Active Directory.
- **SRV-BACKUP → SRV-LINUX :** SSH (port 22), pour aller chercher les sauvegardes. C'est toujours SRV-BACKUP qui se connecte, jamais l'inverse. Il a aussi le DNS et l'heure de SRV-AD.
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
    BACKUP["SRV-BACKUP<br/>10.20.20.40"]

    POSTES -->|"AD, DNS, DHCP"| AD
    POSTES -->|"TCP 443"| INTRA
    POSTES -->|"TCP 631, 9100"| IMPR
    CLIENT -->|"TCP 443"| EXTRA
    CLIENT -->|"DNS 53"| AD
    BACKUP -->|"SSH 22"| EXTRA
    BACKUP -->|"DNS 53, NTP 123"| AD
    EXTRA -->|"DNS 53, NTP 123, LDAPS 636"| AD
    ADMIN -->|"tous les ports"| TOUT

    classDef postes fill:#ecfdf5,stroke:#059669,color:#0f172a
    classDef srv fill:#eff6ff,stroke:#2563eb,color:#0f172a
    classDef dmz fill:#fffbeb,stroke:#d97706,color:#0f172a
    classDef ext fill:#fef2f2,stroke:#dc2626,color:#0f172a
    classDef mgmt fill:#f1f5f9,stroke:#475569,color:#0f172a
    classDef imp fill:#f5f3ff,stroke:#7c3aed,color:#0f172a
    class POSTES postes
    class AD,BACKUP srv
    class INTRA,EXTRA dmz
    class CLIENT ext
    class ADMIN,TOUT mgmt
    class IMPR imp
```

`EXTRA → SRV-AD` et `SRV-BACKUP → EXTRA` représentent le serveur Linux : l'intranet et l'extranet sont sur la même machine. Le détail des règles est dans [config_switch.md](config_switch.md), et la configuration de référence dans [config_finale_switch.txt](config_finale_switch.txt).
