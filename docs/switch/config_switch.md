# Configuration du switch : OS6450-P48L

Auteur : Nicolas Nauts, groupe 4.
Version du 18 décembre 2026 : sécurisation (étape 8), réseau visiteurs et serveur de sauvegarde (étape 9), réglages de test (étape 10, retirés de la référence). Les tests restants sont indiqués aux étapes 7 et 9.
La configuration de référence du switch est dans [boot.cfg](boot.cfg) : elle a été relevée sur le switch le 18 décembre, puis les limites d'appareils par port ont été ramenées à celles de ce document (voir l'étape 9).
Syntaxe vérifiée dans le guide CLI officiel AOS 6.7.1 (OmniSwitch 6250/6350/6450). Le switch est en AOS 6.6.5.77.R02, une version un peu plus ancienne : en cas d'erreur, vérifier la commande concernée.

Se connecter par le **port console**, pas par le réseau. Appliquer une étape, la tester, puis passer à la suivante.

## Étape 0 : vérifier l'état du switch

```
show system
show microcode
show running-directory
show license info
show vlan
show interfaces status
show configuration snapshot
```

- `show running-directory` doit indiquer `working`. Sinon, l'enregistrement ne fonctionnera pas.
- S'il reste la configuration d'un autre groupe, demander au support technique avant de l'effacer.

## Étape 1 : VLAN

```
system name SW-L3
system timezone CET
vlan 10 enable name "MGMT"
vlan 20 enable name "SERVEURS"
vlan 30 enable name "DMZ"
vlan 40 enable name "ACCUEIL"
vlan 50 enable name "ASSEMBLAGE"
vlan 60 enable name "RESERVE"
vlan 70 enable name "IMPRIMANTES"
vlan 80 enable name "EXTERNE"
vlan 999 disable name "INUTILISE"
```

Si un VLAN 99 a déjà été créé avec l'ancienne version du plan, le supprimer avec `no vlan 99`.

Régler aussi l'horloge avec `system date mm/jj/aaaa` et `system time hh:mm:ss`. La vérifier avec `show system` après chaque coupure de courant.

## Étape 2 : ports

```
vlan 20 port default 1/1
vlan 30 port default 1/2
vlan 10 port default 1/3-4
vlan 40 port default 1/5-15
vlan 50 port default 1/16-27
vlan 60 port default 1/28-39
vlan 70 port default 1/40-46
vlan 80 port default 1/47-48
vlan 999 port default 1/49-50
interfaces 1/49-50 admin down
```

## Étape 3 : adresses IP et routage

Le routage entre VLAN est actif dès que les interfaces IP existent.

```
ip interface "MGMT" address 10.20.10.1 mask 255.255.255.0 vlan 10
ip interface "SERVEURS" address 10.20.20.1 mask 255.255.255.0 vlan 20
ip interface "DMZ" address 10.20.30.1 mask 255.255.255.0 vlan 30
ip interface "ACCUEIL" address 10.20.40.1 mask 255.255.255.0 vlan 40
ip interface "ASSEMBLAGE" address 10.20.50.1 mask 255.255.255.0 vlan 50
ip interface "RESERVE" address 10.20.60.1 mask 255.255.255.0 vlan 60
ip interface "IMPRIMANTES" address 10.20.70.1 mask 255.255.255.0 vlan 70
ip interface "EXTERNE" address 10.20.80.1 mask 255.255.255.0 vlan 80
```

## Étape 4 : relais DHCP

```
ip helper per-vlan only
ip helper address 10.20.20.10 vlan 40
ip helper address 10.20.20.10 vlan 50
ip helper address 10.20.20.10 vlan 60
```

## Étape 5 : administration

`password` change le mot de passe du compte connecté. Le compte d'usine est `admin` / `switch`.

```
password
aaa authentication ssh local
no ip service telnet ftp http
no swlog output console
```

Le nouveau mot de passe ne doit pas être écrit dans le dépôt. Le switch n'accepte pas le caractère `!`.

Le switch propose seulement une clé d'hôte `ssh-dss`, que les clients SSH récents refusent. Se connecter avec PuTTY, ou avec `plink -ssh admin@10.20.10.1`.

## Étape 6 : tester, puis enregistrer

```
show vlan port
show ip interface
show ip route
show ip helper
```

- [ ] Un poste des VLAN 40, 50 et 60 reçoit une adresse DHCP
- [ ] Il atteint sa passerelle, puis SRV-AD
- [ ] Il atteint le serveur Linux (10.20.30.20)

Un VLAN sans aucun port actif apparaît inactif : c'est normal tant que rien n'est branché.

```
write memory
copy working certified
show running-directory
```

`write memory` enregistre dans le dossier `working`. `copy working certified` en fait aussi la version de référence. Tant que les deux dossiers sont différents, le switch risque de redémarrer sur l'ancienne version. `show running-directory` doit afficher `CERTIFIED`, et non `CERTIFY NEEDED`.

## Étape 7 : ACL

À faire seulement quand les étapes 1 à 6 fonctionnent et sont enregistrées. Les règles ne sont actives qu'après `qos apply`.

Principe : le trafic interne est bloqué par la dernière règle (priorité 100), et les règles de priorité plus haute ouvrent les flux utiles.

### Groupes

```
policy network group INTERNE 10.20.0.0 mask 255.255.0.0
policy network group POSTES 10.20.40.0 mask 255.255.255.0 10.20.50.0 mask 255.255.255.0 10.20.60.0 mask 255.255.255.0
policy network group PASSERELLES 10.20.10.1 10.20.20.1 10.20.30.1 10.20.40.1 10.20.50.1 10.20.60.1 10.20.70.1 10.20.80.1
```

### Services

```
policy service t_dns destination tcp port 53
policy service t_kerberos destination tcp port 88
policy service t_rpc destination tcp port 135
policy service t_ldap destination tcp port 389
policy service t_smb destination tcp port 445
policy service t_kpasswd destination tcp port 464
policy service t_ldaps destination tcp port 636
policy service t_gc destination tcp port 3268
policy service t_rpcdyn destination tcp port 49152-65535
policy service u_dns destination udp port 53
policy service u_dhcp destination udp port 67
policy service u_kerberos destination udp port 88
policy service u_ntp destination udp port 123
policy service u_ldap destination udp port 389
policy service u_kpasswd destination udp port 464
policy service r_dns source udp port 53
policy service r_dhcp source udp port 67
policy service r_kerberos source udp port 88
policy service r_ntp source udp port 123
policy service r_ldap source udp port 389
policy service r_kpasswd source udp port 464
policy service r_relais source udp port 67
policy service t_ipp destination tcp port 631
policy service t_raw destination tcp port 9100
policy service t_ftp destination tcp port 21
policy service t_ssh destination tcp port 22
policy service t_telnet destination tcp port 23
policy service t_http destination tcp port 80
policy service t_https destination tcp port 443
policy service group AD_TCP t_dns t_kerberos t_rpc t_ldap t_smb t_kpasswd t_ldaps t_gc t_rpcdyn
policy service group AD_UDP u_dns u_dhcp u_kerberos u_ntp u_ldap u_kpasswd
policy service group AD_RETOUR r_dns r_dhcp r_kerberos r_ntp r_ldap r_kpasswd
policy service group IMPRESSION t_ipp t_raw
policy service group GESTION t_ftp t_ssh t_telnet t_http t_https
```

### Conditions

```
policy condition c_admin source ip 10.20.10.50 destination network group INTERNE
policy condition c_ping_admin source network group INTERNE destination ip 10.20.10.50 ip protocol 1
policy condition c_retour_tcp source network group INTERNE destination network group INTERNE established
policy condition c_retour_ad source ip 10.20.20.10 destination network group INTERNE service group AD_RETOUR
policy condition c_gestion destination network group PASSERELLES service group GESTION
policy condition c_ping_gw source network group INTERNE destination network group PASSERELLES ip protocol 1
policy condition c_sw_ping source network group PASSERELLES destination network group INTERNE ip protocol 1
policy condition c_sw_dhcp source network group PASSERELLES destination network group INTERNE service r_relais
policy condition c_vlan10 source ip 10.20.10.0 mask 255.255.255.0 destination ip 10.20.10.0 mask 255.255.255.0
policy condition c_postes_adt source network group POSTES destination ip 10.20.20.10 service group AD_TCP
policy condition c_postes_adu source network group POSTES destination ip 10.20.20.10 service group AD_UDP
policy condition c_postes_intra source network group POSTES destination ip 10.20.30.20 destination tcp port 443
policy condition c_postes_impr source network group POSTES destination ip 10.20.70.0 mask 255.255.255.0 service group IMPRESSION
policy condition c_ext_extra source ip 10.20.80.0 mask 255.255.255.0 destination ip 10.20.30.10 destination tcp port 443
policy condition c_lin_ldaps source ip 10.20.30.0 mask 255.255.255.0 destination ip 10.20.20.10 destination tcp port 636
policy condition c_lin_dnst source ip 10.20.30.0 mask 255.255.255.0 destination ip 10.20.20.10 destination tcp port 53
policy condition c_lin_dnsu source ip 10.20.30.0 mask 255.255.255.0 destination ip 10.20.20.10 destination udp port 53
policy condition c_lin_ntp source ip 10.20.30.0 mask 255.255.255.0 destination ip 10.20.20.10 destination udp port 123
policy condition c_bloque source network group INTERNE destination network group INTERNE
```

### Actions et règles

```
policy action autorise disposition accept
policy action bloque disposition deny
policy rule r_admin precedence 1000 condition c_admin action autorise
policy rule r_ping_admin precedence 995 condition c_ping_admin action autorise
policy rule r_retour_tcp precedence 990 condition c_retour_tcp action autorise
policy rule r_retour_ad precedence 985 condition c_retour_ad action autorise
policy rule r_gestion precedence 980 condition c_gestion action bloque
policy rule r_sw_ping precedence 978 condition c_sw_ping action autorise
policy rule r_sw_dhcp precedence 977 condition c_sw_dhcp action autorise
policy rule r_ping_gw precedence 970 condition c_ping_gw action autorise
policy rule r_vlan10 precedence 960 condition c_vlan10 action autorise
policy rule r_postes_adt precedence 900 condition c_postes_adt action autorise
policy rule r_postes_adu precedence 895 condition c_postes_adu action autorise
policy rule r_postes_intra precedence 890 condition c_postes_intra action autorise
policy rule r_postes_impr precedence 885 condition c_postes_impr action autorise
policy rule r_ext_extra precedence 800 condition c_ext_extra action autorise
policy rule r_lin_ldaps precedence 700 condition c_lin_ldaps action autorise
policy rule r_lin_dnst precedence 695 condition c_lin_dnst action autorise
policy rule r_lin_dnsu precedence 690 condition c_lin_dnsu action autorise
policy rule r_lin_ntp precedence 685 condition c_lin_ntp action autorise
policy rule r_bloque precedence 100 condition c_bloque action bloque
qos apply
```

En cas de blocage imprévu, désactiver les ACL depuis la console : `qos disable`. Les réactiver : `qos enable`.

### Tests

Résultats du 14 décembre 2026, ACL actives. « À tester » : le serveur Linux ou l'imprimante n'est pas encore branché.

| Depuis | Vers | Attendu | Résultat |
|---|---|---|---|
| Accueil | Passerelle 10.20.40.1 (ping) | OK | Conforme |
| Accueil | SRV-AD (53, 88, 389, 445) | OK | Conforme |
| Accueil | SSH sur 10.20.40.1 | Bloqué | Conforme |
| Accueil | Intranet, 10.20.30.20 (443) | OK | À tester |
| Accueil | Imprimante | OK | À tester |
| Accueil | Serveur Linux (3306) | Bloqué | À tester |
| PC-CLIENT | Passerelle 10.20.80.1 (ping) | OK | Conforme |
| PC-CLIENT | Extranet, 10.20.30.10 (443) | OK | À tester |
| PC-CLIENT | Intranet, 10.20.30.20 (443) | Bloqué | À tester |
| PC-CLIENT | SRV-AD (53 et 445) | Bloqué | Conforme |
| PC-CLIENT | SSH sur 10.20.80.1 | Bloqué | Conforme |
| Serveur Linux | SRV-AD en LDAPS (636) | OK | À tester |
| Serveur Linux | SRV-AD en SMB (445) | Bloqué | À tester |
| PC-ADMIN | SSH sur 10.20.10.1 | OK | Conforme |
| PC-ADMIN | SRV-AD (ping, 53, 389, 445) | OK | Conforme |
| Postes (VLAN 40) | Renouvellement DHCP | OK | Conforme |
| Postes (VLAN 50 et 60) | DHCP, puis SRV-AD (445) | OK | Conforme |

Quand tout est validé :

```
show active policy rule
write memory
copy working certified
```

## Étape 8 : sécurisation

Appliquée et testée le 15 décembre 2026 (entrée 21 du cahier de bord). Syntaxe vérifiée avec l'aide intégrée du switch (`commande ?`), donc pour sa version exacte, AOS 6.6.5. Hors champ : la mise à jour d'AOS, qui dépend de l'administrateur du matériel.

### Services et ports inutiles

SNMP, l'interface web (HTTPS) et AMAP (annonce du switch à ses voisins) ne servent pas. Les ports libres des départements sont coupés : on les rallume avec `interfaces 1/x admin up` le jour où un poste s'y branche.

```
no ip service snmp
no ip service secure-http
amap disable
interfaces 1/4 admin down
interfaces 1/15 admin down
interfaces 1/27 admin down
interfaces 1/39 admin down
interfaces 1/48 admin down
```

Ne pas couper `ip service udp-relay` : c'est le relais DHCP.

### Mots de passe et verrouillage

Un nouveau mot de passe doit contenir une majuscule, une minuscule, un chiffre et un caractère spécial, sans le nom d'utilisateur (8 caractères minimum, déjà réglé). Le mot de passe actuel n'est pas touché : la règle s'applique au prochain changement. Après 5 échecs en 5 minutes, le compte est bloqué 10 minutes.

```
user password-policy cannot-contain-username enable
user password-policy min-uppercase 1
user password-policy min-lowercase 1
user password-policy min-digit 1
user password-policy min-nonalpha 1
user lockout-window 5
user lockout-threshold 5
user lockout-duration 10
```

Le verrouillage est rangé avec les comptes (`/flash/network/lockoutSetting`) : il n'apparaît pas dans `show configuration snapshot`. Vérifier avec `show user lockout-setting`.

### Sécurité de port : un appareil par port

Chaque port retient le premier appareil (adresse MAC) qui s'y branche et refuse les autres. Ports 1/1 et 1/2 : deux appareils, car un PC avec une VM Hyper-V en montre deux. Les appareils retenus sont gardés même câble débranché (`no-aging`, `learn-as-static`) et enregistrés dans la configuration. Un appareil retenu sur un port ne peut pas apparaître sur un autre port du même VLAN (`mac-move` désactivé). En cas de violation (`restrict`, par défaut), le trafic de l'appareil refusé est bloqué, mais le port reste actif pour l'appareil autorisé.

```
port-security 1/3-48 admin-status enable
port-security 1/3-48 maximum 1
port-security 1/3-48 violation restrict
port-security 1/1-2 admin-status enable
port-security 1/1-2 maximum 2
port-security 1/1-2 violation restrict
port-security shutdown 0 no-aging enable learn-as-static enable
port-security 1/3 mac 6c:1f:f7:6c:25:9a vlan 10
```

- `shutdown 0` : pas de limite de temps pour apprendre (`Infinite Window`). Le premier appareil d'un port vide est donc toujours accepté.
- La dernière ligne attache PC-ADMIN (le Mac du groupe) au port 1/3. Avec un autre PC d'administration, remplacer l'adresse MAC.
- Remplacer un poste : retirer l'ancien appareil avec `port-security 1/x no mac <adresse> vlan <vlan>`, puis brancher le nouveau. Voir ce qui est retenu : `show port-security brief`, puis `show port-security 1/x`.
- La syntaxe `port-security 1/x enable` est refusée par cette version : utiliser `admin-status enable`.

### Horloge par NTP

Le switch prend l'heure de SRV-AD. Avant, son horloge revenait au 31 décembre 1999 à chaque coupure de courant. La règle `r_sw_ntp` autorise sa requête : les ACL filtrent aussi ce que le switch envoie lui-même. La réponse passe par `r_retour_ad`.

```
ntp server 10.20.20.10
ntp client enable
policy condition c_sw_ntp source ip 10.20.20.1 destination ip 10.20.20.10 destination udp port 123
policy rule r_sw_ntp precedence 976 condition c_sw_ntp action autorise
qos apply
```

Vérifier avec `show ntp server status` : `synchronization peer`. Au début, le switch affiche `rejected`, le temps de recevoir plusieurs réponses (quelques minutes).

### Protection des ports des postes

Sur les ports 1/3 à 1/48, le switch jette les réponses d'un faux serveur DHCP ou DNS et les paquets qui usurpent l'adresse du switch. Il coupe le port si on y branche un switch (paquets spanning tree, `bpdu`). Les ports 1/1 et 1/2 (serveurs) sont exclus : les vraies réponses DHCP et DNS de SRV-AD arrivent par le port 1/1.

```
policy port group UserPorts 1/3-48
qos user-port filter spoof dhcp-server dns-reply
qos user-port shutdown bpdu
qos apply
```

### Tests

| Test | Résultat |
|---|---|
| Poste de l'Accueil (1/5) : DHCP, DNS, SRV-AD avec la protection des ports | Conforme |
| PC-ADMIN (1/3) : ping et SSH du switch | Conforme |
| Le Mac, retenu sur le port 1/5, branché sur le port 1/6 (même VLAN) | Bloqué : pas d'adresse, pas d'accès. Conforme |
| Horloge par NTP | Synchronisée sur SRV-AD (écart inférieur à 0,01 s). Conforme |

Puis :

```
write memory
copy working certified
```

## Étape 9 : réseau visiteurs et serveur de sauvegarde

Ajouté le 16 décembre, après une relecture du référentiel technique.

### Réseau visiteurs (VLAN 80) : DHCP et DNS

Le référentiel demande que les appareils du réseau visiteurs simulé reçoivent leur adresse, leur passerelle et leur DNS par DHCP. SRV-AD a une étendue `10.20.80.100` à `.200` (passerelle `10.20.80.1`, DNS `10.20.20.10`). Le switch relaie les demandes du VLAN 80, et deux règles laissent les partenaires interroger le DNS pour trouver `extranet.inventaire.lan`. Tout le reste vers SRV-AD reste bloqué.

```
ip helper address 10.20.20.10 vlan 80
policy condition c_ext_dnst source ip 10.20.80.0 mask 255.255.255.0 destination ip 10.20.20.10 destination tcp port 53
policy condition c_ext_dnsu source ip 10.20.80.0 mask 255.255.255.0 destination ip 10.20.20.10 destination udp port 53
policy rule r_ext_dnst precedence 795 condition c_ext_dnst action autorise
policy rule r_ext_dnsu precedence 790 condition c_ext_dnsu action autorise
```

Les réponses passent par les règles existantes : `r_retour_ad` (DNS en UDP et offre DHCP de SRV-AD), `r_retour_tcp` (DNS en TCP) et `r_sw_dhcp` (adresse transmise au poste).

### Serveur de sauvegarde (SRV-BACKUP, 10.20.20.40)

Un PC AlmaLinux séparé, dans le VLAN 20, sur le port 1/4 (ancien port libre du VLAN 10). Il va chercher les sauvegardes sur le serveur Linux en SSH : c'est lui qui se connecte, jamais l'inverse, pour qu'un extranet piraté ne puisse pas atteindre les copies. Deux appareils sont acceptés sur le port, au cas où AlmaLinux tourne dans une VM Hyper-V.

```
vlan 20 port default 1/4
interfaces 1/4 admin up
port-security 1/4 maximum 2
policy condition c_bak_ssh source ip 10.20.20.40 destination ip 10.20.30.10 destination tcp port 22
policy condition c_bak_dnst source ip 10.20.20.40 destination ip 10.20.20.10 destination tcp port 53
policy condition c_bak_dnsu source ip 10.20.20.40 destination ip 10.20.20.10 destination udp port 53
policy condition c_bak_ntp source ip 10.20.20.40 destination ip 10.20.20.10 destination udp port 123
policy rule r_bak_ssh precedence 680 condition c_bak_ssh action autorise
policy rule r_bak_dnst precedence 675 condition c_bak_dnst action autorise
policy rule r_bak_dnsu precedence 670 condition c_bak_dnsu action autorise
policy rule r_bak_ntp precedence 665 condition c_bak_ntp action autorise
```

```
qos apply
```

### Limites d'appareils par port

Pendant les tests, tous les ports étaient passés à trois appareils, dont le port 1/5 pour un poste Windows en VM derrière le Mac. La configuration de référence revient à la règle de l'étape 8 : deux appareils sur les ports 1/1, 1/2 et 1/4 (PC avec une VM), un seul sur les autres. Seul PC-ADMIN est attaché en dur (port 1/3). Les appareils appris pendant les tests ne font pas partie de la référence.

### Tests

| Test | Résultat |
|---|---|
| VLAN 80 (port 1/47) : adresse par DHCP | `10.20.80.100` reçue de SRV-AD. Conforme |
| VLAN 80 : `extranet.inventaire.lan` par le DNS de SRV-AD | `10.20.30.10`. Conforme |
| VLAN 80 : intranet, LDAP et SMB de SRV-AD, imprimante, SSH du switch | Bloqués. Conforme |
| VLAN 80 : extranet en HTTPS | Pas de réponse : la règle `r_ext_extra` laisse passer, mais le serveur Linux ne répond pas (route par défaut de la VM). À refaire |
| SRV-BACKUP | Pas encore testé le 16/12. Vérifié le 18/12 : la sauvegarde de 8 h 54 s'est connectée en SSH à `10.20.30.10` (voir `docs/linux/cahier_de_bord_srv_backup.md`) |
| VLAN 80 : extranet en HTTPS, refait le 16/12 à 13 h 49 | Page de l'extranet affichée, connexion d'un partenaire par l'AD. Conforme |

26 règles ACL en tout. Puis `write memory` et `copy working certified`.

## Étape 10 : trois appareils par port, pour les tests (17 décembre)

Pour les tests de la démonstration, avec le Mac et des VM en mode pont sur le même câble, tous les ports cuivre (1/1 à 1/48) ont accepté **3 appareils** au lieu de 1 ou 2. Sur chaque port :

`port-security 1/x maximum 3`

La commande n'est volontairement pas dans un bloc de code : `restaurer_switch.py` ne la renvoie pas.

Ce réglage a été enregistré pendant les tests (relevé du 18 décembre, entrée 24 du cahier de bord), avec les appareils de test retenus sur leur port. Il **ne fait pas partie de la configuration de référence** : dans `boot.cfg`, les ports 1/1, 1/2 et 1/4 acceptent 2 appareils, tous les autres 1, et seul PC-ADMIN est attaché en dur (entrée 25 du cahier de bord).

## Restaurer la configuration

En cas de perte de la configuration, `restaurer_switch.py` renvoie toutes les commandes de ce document par la console.

```
python3 restaurer_switch.py
python3 restaurer_switch.py --envoyer
```

- La première commande affiche seulement ce qui serait envoyé. Sur un PC Windows, copier ces lignes dans PuTTY, par petits blocs.
- La deuxième les envoie (Mac ou Linux). Il faut d'abord ouvrir la console avec `screen` et s'y connecter. Le script s'arrête à la première erreur.
- Le script ne change pas le mot de passe et n'enregistre rien. Après les tests : `password` si besoin, puis `write memory` et `copy working certified`.
- Il est prévu pour un switch vide. Il ajoute les commandes, mais n'efface pas une autre configuration.

## Limites connues

- Le réseau n'a pas de sortie Internet. L'accès depuis l'extérieur est simulé par le VLAN 80.
- Les ACL filtrent aussi les paquets envoyés par le switch lui-même. Les règles `r_sw_ping`, `r_sw_dhcp` et `r_sw_ntp` autorisent ses réponses au ping, son relais DHCP et sa mise à l'heure.
- La sécurité de port est liée aux appareils : en restaurant sur un switch vide, les ports réapprennent les premiers appareils branchés. Seul PC-ADMIN est écrit en dur (port 1/3).
- AOS 6.6.5 n'accepte qu'une clé SSH DSA de 512 bits, trop faible. Mesure recommandée : mise à jour d'AOS par l'administrateur du matériel. En attendant, le SSH est réservé à PC-ADMIN par les ACL.
- Les partenaires (VLAN 80) peuvent interroger le DNS de SRV-AD et donc découvrir les noms internes (`srv-ad`, `intranet`…). Ils ne peuvent joindre aucune de ces machines. Mesure possible : une stratégie DNS sur SRV-AD qui ne répond au VLAN 80 que pour `extranet.inventaire.lan`.
- Le switch ne suit pas les connexions. Le retour TCP est reconnu par `established` (drapeaux ACK ou RST), et le retour UDP par le port source du serveur AD.
