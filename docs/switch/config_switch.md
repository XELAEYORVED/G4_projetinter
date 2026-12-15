# Configuration du switch : OS6450-P48L

Version du 14 décembre 2026, appliquée sur le switch. Les tests restants sont indiqués à l'étape 7.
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
- Les ACL filtrent aussi les paquets envoyés par le switch lui-même. Les règles `r_sw_ping` et `r_sw_dhcp` autorisent ses réponses au ping et son relais DHCP.
- Le switch ne suit pas les connexions. Le retour TCP est reconnu par `established` (drapeaux ACK ou RST), et le retour UDP par le port source du serveur AD.
