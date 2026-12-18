# Résultats des tests réseau

Auteur : Nicolas Nauts, groupe 4.

Ajoutés par `tester_reseau.py`, depuis un Mac branché tour à tour sur chaque VLAN. Lecture des résultats : voir le début du script.

## 15/12/2026 09:01 · VLAN 80 EXTERNE, port 1/47, Mac en `10.20.80.50`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.80.1` | OK | ouvert | **OK** |
| Extranet en HTTPS | `https://extranet.inventaire.lan (10.20.30.10)` | OK | ouvert (HTTP 200) | **OK** |
| Intranet 443 | `10.20.30.20:443` | Bloqué | bloqué | **OK** |
| SRV-AD : DNS 53 | `10.20.20.10:53` | Bloqué | bloqué | **OK** |
| SRV-AD : SMB 445 | `10.20.20.10:445` | Bloqué | bloqué | **OK** |
| Imprimante 9100 | `10.20.70.11:9100` | Bloqué | bloqué | **OK** |
| SSH du switch | `10.20.80.1:22` | Bloqué | bloqué | **OK** |

Compteurs ACL pendant les tests : `r_retour_tcp` +21, `r_gestion` +3, `r_sw_ping` +4, `r_ping_gw` +2, `r_ext_extra` +1, `r_bloque` +53

## 15/12/2026 09:04 · VLAN 50 ASSEMBLAGE, port 1/16, Mac en `10.20.50.100`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.50.1` | OK | ouvert | **OK** |
| DNS de SRV-AD | `intranet.inventaire.lan via 10.20.20.10` | OK | ouvert | **OK** |
| SRV-AD : SMB 445 | `10.20.20.10:445` | OK | ouvert | **OK** |
| Intranet en HTTPS | `https://intranet.inventaire.lan (10.20.30.20)` | OK | ouvert (HTTP 200) | **OK** |
| Extranet 443 | `10.20.30.10:443` | Bloqué | bloqué | **OK** |
| Imprimante 9100 | `10.20.70.11:9100` | OK | bloqué | **ÉCHEC** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | bloqué | **ÉCHEC** |
| SSH du switch | `10.20.50.1:22` | Bloqué | bloqué | **OK** |

Compteurs ACL pendant les tests : `r_retour_tcp` +26, `r_retour_ad` +3, `r_gestion` +3, `r_sw_ping` +2, `r_sw_dhcp` +2, `r_ping_gw` +2, `r_postes_adt` +1, `r_postes_adu` +1, `r_postes_intra` +2, `r_postes_impr` +6, `r_bloque` +57

## 15/12/2026 09:06 · VLAN 60 RESERVE, port 1/28, Mac en `10.20.60.100`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.60.1` | OK | ouvert | **OK** |
| DNS de SRV-AD | `intranet.inventaire.lan via 10.20.20.10` | OK | ouvert | **OK** |
| SRV-AD : SMB 445 | `10.20.20.10:445` | OK | ouvert | **OK** |
| Intranet en HTTPS | `https://intranet.inventaire.lan (10.20.30.20)` | OK | ouvert (HTTP 200) | **OK** |
| Extranet 443 | `10.20.30.10:443` | Bloqué | bloqué | **OK** |
| Imprimante 9100 | `10.20.70.11:9100` | OK | bloqué | **ÉCHEC** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | bloqué | **ÉCHEC** |
| SSH du switch | `10.20.60.1:22` | Bloqué | bloqué | **OK** |

Compteurs ACL pendant les tests : `r_retour_tcp` +26, `r_retour_ad` +8, `r_gestion` +3, `r_sw_ping` +2, `r_sw_dhcp` +3, `r_ping_gw` +2, `r_postes_adt` +1, `r_postes_adu` +1, `r_postes_intra` +1, `r_postes_impr` +6, `r_lin_dnsu` +10, `r_bloque` +18

## 15/12/2026 09:08 · VLAN 40 ACCUEIL, port 1/5, Mac en `10.20.40.100`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.40.1` | OK | ouvert | **OK** |
| DNS de SRV-AD | `intranet.inventaire.lan via 10.20.20.10` | OK | ouvert | **OK** |
| SRV-AD : SMB 445 | `10.20.20.10:445` | OK | ouvert | **OK** |
| Intranet en HTTPS | `https://intranet.inventaire.lan (10.20.30.20)` | OK | ouvert (HTTP 200) | **OK** |
| Extranet 443 | `10.20.30.10:443` | Bloqué | bloqué | **OK** |
| Imprimante 9100 | `10.20.70.11:9100` | OK | bloqué | **ÉCHEC** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | bloqué | **ÉCHEC** |
| SSH du switch | `10.20.40.1:22` | Bloqué | bloqué | **OK** |

Compteurs ACL pendant les tests : `r_retour_tcp` +24, `r_retour_ad` +14, `r_gestion` +4, `r_sw_ping` +2, `r_sw_dhcp` +3, `r_ping_gw` +2, `r_postes_adt` +1, `r_postes_adu` +1, `r_postes_intra` +1, `r_postes_impr` +6, `r_lin_dnsu` +24, `r_bloque` +26

## 15/12/2026 09:24 · VLAN 40 ACCUEIL, port 1/5, Mac en `10.20.40.100`

Imprimante testée : `10.20.70.11`. Tests limités à « imprimante ».

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Imprimante 9100 | `10.20.70.11:9100` | OK | ouvert | **OK** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | ouvert | **OK** |

Compteurs ACL non relevés (pas de session screen connectée au switch).

## 15/12/2026 09:26 · VLAN 50 ASSEMBLAGE, port 1/16, Mac en `10.20.50.100`

Imprimante testée : `10.20.70.11`. Tests limités à « imprimante ».

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Imprimante 9100 | `10.20.70.11:9100` | OK | ouvert | **OK** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | ouvert | **OK** |

Compteurs ACL pendant les tests : `r_retour_tcp` +14, `r_postes_impr` +3, `r_bloque` +5

## 15/12/2026 09:27 · VLAN 60 RESERVE, port 1/28, Mac en `10.20.60.100`

Imprimante testée : `10.20.70.11`. Tests limités à « imprimante ».

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Imprimante 9100 | `10.20.70.11:9100` | OK | ouvert | **OK** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | ouvert | **OK** |

Compteurs ACL pendant les tests : `r_retour_tcp` +15, `r_retour_ad` +2, `r_sw_dhcp` +2, `r_postes_impr` +3, `r_bloque` +7

## 15/12/2026 09:30 · VLAN 10 MGMT, port 1/3, Mac en `10.20.10.50`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.10.1` | OK | ouvert | **OK** |
| SSH du switch | `10.20.10.1:22` | OK | ouvert | **OK** |
| SSH de SRV-LINUX | `10.20.30.20:22` | OK | bloqué | **ÉCHEC** |
| Intranet en HTTPS | `https://intranet.inventaire.lan (10.20.30.20)` | OK | bloqué | **ÉCHEC** |
| Extranet en HTTPS | `https://extranet.inventaire.lan (10.20.30.10)` | OK | bloqué | **ÉCHEC** |

Compteurs ACL pendant les tests : `r_admin` +20, `r_ping_admin` +2, `r_retour_tcp` +5, `r_bloque` +4

Note : le PC du serveur Linux était débranché pendant cette étape (port 1/2 `inactive` dans `show vlan port 1/2`). Les trois échecs vers SRV-LINUX viennent de là, pas de l'ACL : `r_admin` a laissé passer les connexions. Ces trois tests sont à refaire.

## 15/12/2026 11:49 · VLAN 40 ACCUEIL, port 1/5, Mac en `10.20.40.100`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.40.1` | OK | ouvert | **OK** |
| DNS de SRV-AD | `intranet.inventaire.lan via 10.20.20.10` | OK | ouvert | **OK** |
| SRV-AD : SMB 445 | `10.20.20.10:445` | OK | ouvert | **OK** |
| Intranet en HTTPS | `https://intranet.inventaire.lan (10.20.30.20)` | OK | bloqué | **ÉCHEC** |
| Extranet 443 | `10.20.30.10:443` | Bloqué | bloqué | **OK** |
| Imprimante 9100 | `10.20.70.11:9100` | OK | bloqué | **ÉCHEC** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | bloqué | **ÉCHEC** |
| SSH du switch | `10.20.40.1:22` | Bloqué | bloqué | **OK** |

Compteurs ACL pendant les tests : `r_admin` +8, `r_retour_tcp` +5, `r_retour_ad` +7, `r_gestion` +3, `r_sw_ping` +2, `r_sw_dhcp` +3, `r_sw_ntp` +3, `r_ping_gw` +2, `r_postes_adt` +1, `r_postes_adu` +1, `r_postes_intra` +4, `r_postes_impr` +6, `r_bloque` +17

Note : test fait pendant la sécurisation (entrée 21 du cahier), pour vérifier que la protection des ports ne bloque pas le DHCP. C'est le cas : l'adresse est reçue, et le DNS et SRV-AD répondent. L'intranet et l'imprimante échouent parce qu'ils étaient débranchés (port 1/2 `inactive`, pas d'imprimante) : l'ACL les a laissés passer (`r_postes_intra`, `r_postes_impr`).

## 16/12/2026 08:49 · VLAN 80 EXTERNE, port 1/47, Mac en `10.20.80.100`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.80.1` | OK | ouvert | **OK** |
| DNS de SRV-AD | `extranet.inventaire.lan via 10.20.20.10` | OK | ouvert | **OK** |
| Extranet en HTTPS | `https://extranet.inventaire.lan (10.20.30.10)` | OK | bloqué | **ÉCHEC** |
| Intranet 443 | `10.20.30.20:443` | Bloqué | bloqué | **OK** |
| SRV-AD : DNS 53 (TCP) | `10.20.20.10:53` | OK | ouvert | **OK** |
| SRV-AD : LDAP 389 | `10.20.20.10:389` | Bloqué | bloqué | **OK** |
| SRV-AD : SMB 445 | `10.20.20.10:445` | Bloqué | bloqué | **OK** |
| Imprimante 9100 | `10.20.70.11:9100` | Bloqué | bloqué | **OK** |
| SSH du switch | `10.20.80.1:22` | Bloqué | bloqué | **OK** |

Compteurs ACL pendant les tests : `r_admin` +33, `r_retour_tcp` +6, `r_retour_ad` +4, `r_gestion` +3, `r_sw_ping` +2, `r_sw_dhcp` +3, `r_ping_gw` +2, `r_ext_extra` +6, `r_ext_dnst` +1, `r_ext_dnsu` +1, `r_bloque` +30

Premier test du VLAN 80 en DHCP (relais et règles DNS ajoutés le matin même). L'échec de l'extranet ne vient pas du switch : `r_ext_extra` a laissé passer 6 paquets, mais le serveur Linux ne répondait plus aux autres réseaux (ping et SSH depuis PC-ADMIN aussi en échec, alors que le switch le joignait). À refaire une fois la route de la VM corrigée.

## 16/12/2026 09:01 · VLAN 40 ACCUEIL, port 1/5, Mac en `10.20.40.100`

Imprimante testée : `10.20.70.11`.

| Test | Cible | Attendu | Résultat | Verdict |
|---|---|---|---|---|
| Passerelle | `ping 10.20.40.1` | OK | ouvert | **OK** |
| DNS de SRV-AD | `intranet.inventaire.lan via 10.20.20.10` | OK | ouvert | **OK** |
| SRV-AD : SMB 445 | `10.20.20.10:445` | OK | ouvert | **OK** |
| Intranet en HTTPS | `https://intranet.inventaire.lan (10.20.30.20)` | OK | bloqué | **ÉCHEC** |
| Extranet 443 | `10.20.30.10:443` | Bloqué | bloqué | **OK** |
| Imprimante 9100 | `10.20.70.11:9100` | OK | bloqué | **ÉCHEC** |
| Imprimante 631 (IPP) | `10.20.70.11:631` | OK | bloqué | **ÉCHEC** |
| SSH du switch | `10.20.40.1:22` | Bloqué | bloqué | **OK** |

Compteurs ACL non relevés (pas de session screen connectée au switch).

Intranet : même cause que l'extranet au test précédent (route de la VM Linux). Imprimante : le PC qui simulait l'imprimante (10.20.70.11) n'était plus branché ; le test était conforme le 15/12 et les règles n'ont pas changé.
