# Cahier de bord : switch OS6450-P48L

Auteur : Nicolas Nauts, groupe 4.

Chaque entrée suit le même modèle : **choix**, **problème**, **résolution**. Le modèle à recopier est en bas de page.

Documents liés : [plan d'adressage](plan_adressage.md), [configuration du switch](config_switch.md), [journal IA](../journal_ia_nicolas.md), [schéma réseau](schema_reseau.md), [configuration finale exportée](config_finale_switch.txt), [résultats des tests](resultats_tests.md), [configuration de référence](boot.cfg).

## État au 18 décembre 2026

| Étape | État |
|---|---|
| Accès console | Fait |
| Plan d'adressage | Fait |
| VLAN et ports | Fait, vérifié, enregistré et certifié |
| Adresses IP et routage | Fait, testé depuis les VLAN 10, 40, 50, 60 et 80 |
| Relais DHCP | Fait, testé dans les VLAN 40, 50, 60 et 80 (VLAN 80 depuis le 16/12) |
| Accès administrateur sécurisé | Fait : mot de passe d'usine changé, SSH testé |
| Redémarrage | Testé, la configuration revient seule. Horloge réglée par NTP depuis le 15/12 |
| Remise à zéro (demande du professeur) | Faite le 18/12 : configuration effacée, mot de passe d'usine `admin` / `switch` (entrée 25) |
| ACL | Actives, enregistrées et certifiées. Testées le 15/12 depuis chaque VLAN (entrée 20). Reste : flux de SRV-LINUX vers SRV-AD, accès de PC-ADMIN à SRV-LINUX |
| Schéma réseau et export de la configuration | Fait : `schema_reseau.md`, `config_finale_switch.txt` et configuration de référence `boot.cfg` (relevée le 18/12, entrée 25) |
| Sécurisation | Faite, testée, enregistrée et certifiée (entrée 21). Hors champ : mise à jour d'AOS |
| Réseau visiteurs et SRV-BACKUP | Appliqués et enregistrés (entrée 22). Extranet testé depuis le VLAN 80 le 16/12 ; SRV-BACKUP vérifié le 18/12 (sauvegarde de 8 h 54) |

## Lundi 14 décembre 2026

### 1. Un VLAN par département

- **Choix :** un VLAN par département, plus des VLAN séparés pour les serveurs, la DMZ, les imprimantes, les visiteurs et l'administration. Le numéro du VLAN se retrouve dans l'adresse (VLAN 40 = `10.20.40.0/24`).
- **Problème :** les visiteurs utilisent leurs propres appareils, et les fiches de fabrication doivent rester internes.
- **Résolution :** les visiteurs sont dans le VLAN 80 et l'extranet dans une DMZ (VLAN 30). Les ACL limiteront les échanges entre VLAN.

### 2. Plage d'adresses

- **Choix :** `10.20.0.0/16`, découpé en un `/24` par VLAN.
- **Problème :** nous avions essayé `10.10.0.0/16`, mais cette plage est déjà utilisée par l'école.
- **Résolution :** retour à `10.20.0.0/16`. Vérification depuis un Mac connecté au Wi-Fi de l'école : le masque est `255.255.224.0`, donc ce réseau ne couvre pas `10.20`. Le support technique doit encore confirmer que l'école n'utilise pas `10.20` ailleurs.

### 3. Connexion au port console

- **Choix :** configurer le switch par le port console, pour ne pas perdre l'accès en changeant les VLAN ou les adresses IP.
- **Problème :** le Mac ne voyait aucun port série. Seul un adaptateur USB vers Ethernet était branché, et il ne sert pas à la console.
- **Résolution :** branchement d'un câble USB vers série (Prolific). Le port `/dev/cu.usbserial-1140` est apparu. Connexion avec `screen /dev/cu.usbserial-1140 9600`.

### 4. Login refusé

- **Choix :** se connecter avec le compte d'usine, car le switch semblait vierge.
- **Problème :** l'authentification échouait. Le switch avait reçu un login rempli de caractères d'effacement : il ne comprend pas la touche Retour arrière du Mac.
- **Résolution :** recommencer à partir de `login :` sans utiliser Retour arrière. La connexion fonctionne.

### 5. Messages qui brouillent la console

- **Choix :** lire la sortie brute du port série pour comprendre ce qui s'affichait.
- **Problème :** le switch affichait des messages `REMOTE_CONFIG` environ toutes les 30 secondes. Il cherchait un serveur DHCP pour télécharger une configuration.
- **Résolution :** commande prévue pour couper ces messages : `no swlog output console`. Enregistrer la configuration avec `write memory` devrait aussi arrêter cette recherche au prochain démarrage (à vérifier).

### 6. Version du switch différente du guide

- **Choix :** vérifier la syntaxe dans le guide CLI officiel avant de taper les commandes.
- **Problème :** le guide trouvé est pour AOS 6.7.1, et le switch est en AOS 6.6.5.77.R02.
- **Résolution :** l'historique du guide indique que les commandes de configuration prévues existent depuis la version 6.6.1. Elles sont donc compatibles.

### 7. Répartition des ports

- **Choix :** un port par poste et par imprimante, plus un port libre par département.
- **Problème :** la première répartition était une estimation. `materiel.csv` compte 32 postes et 7 imprimantes, donc il n'y avait pas assez de ports pour l'accueil et la réserve.
- **Résolution :** nouvelle répartition à partir du CSV. Limite connue : les 48 ports cuivre sont tous attribués. Passer les 8 portables en Wi-Fi libérerait 8 ports.

### 8. ACL et trafic de retour

- **Choix :** ouvrir les flux utiles, puis bloquer le reste du trafic interne avec une dernière règle.
- **Problème :** les ACL du switch ne suivent pas les connexions. Sans règle de retour, les réponses des serveurs seraient bloquées.
- **Résolution :** règle `established` pour le retour TCP, et règle sur les ports sources de SRV-AD pour le retour UDP. Préparé dans `config_switch.md`, testé ensuite (entrée 15).

### 9. Architecture du labo

- **Choix :** tout brancher en câble sur le switch, en réseau local : un PC avec Windows Server en machine virtuelle, un PC avec le serveur Linux (base de données et sites web), et un PC client dans le VLAN 80 pour simuler un partenaire externe.
- **Problème :** le premier plan prévoyait un routeur, du Wi-Fi et cinq serveurs que nous n'avons pas. De plus, l'intranet et l'extranet sont sur la même machine, donc le switch ne pouvait pas les distinguer avec une seule adresse.
- **Résolution :** suppression du VLAN 99, de la route par défaut et des ports tagués. Le serveur Linux est dans la DMZ avec deux adresses : `10.20.30.10` pour l'extranet et `10.20.30.20` pour l'intranet. Les partenaires n'ont accès qu'à la première. À tester sur le switch.

### 10. Création des VLAN et attribution des ports

- **Choix :** 9 VLAN créés, et les 50 ports répartis selon le plan. Les ports SFP+ inutilisés (1/49 et 1/50) sont dans le VLAN 999, qui est désactivé.
- **Problème :** un port appartient toujours à un VLAN. Sans configuration, les 50 ports étaient tous dans le VLAN 1, donc dans le même réseau.
- **Résolution :** VLAN créés puis ports attribués par la console. Vérifié avec `show vlan` et `show vlan port` : plus aucun port dans le VLAN 1. Enregistré avec `write memory`. Pas encore testé avec des machines branchées.

### 11. Adresses IP et enregistrement

- **Choix :** une interface IP par VLAN, en `.1`, pour servir de passerelle. Contrôle complet par la console avec des commandes `show`.
- **Problème :** les 8 adresses sont correctes et enregistrées, mais `show running-directory` affiche `CERTIFY NEEDED`. Le switch risque donc de redémarrer sur l'ancienne version, sans nos VLAN. De plus, un premier ping depuis le VLAN 10 atteignait sa passerelle, mais pas le VLAN 40.
- **Résolution :** `copy working certified` lancé après `write memory` : le switch affiche maintenant `CERTIFIED` et `SYNCHRONIZED`. Un Mac sur le port 1/3 (`10.20.10.50`) atteint sa passerelle `10.20.10.1`. Il a fallu lui ajouter une route vers `10.20.0.0/16`, sinon le trafic partait par le Wi-Fi. Le ping vers le VLAN 40 reste à tester avec un deuxième PC.

### 12. Test du routage entre deux VLAN

- **Choix :** tester avec deux machines dans deux VLAN différents : un Mac sur le port 1/3 (`10.20.10.50`) et un PC Windows sur le port 1/5 (`10.20.40.50`).
- **Problème :** le Mac atteignait `10.20.40.1`, mais le PC Windows ne répondait pas au ping, même depuis le switch. Pourtant, une connexion TCP du Mac vers le port 135 du PC réussissait : le routage fonctionnait donc déjà.
- **Résolution :** le blocage venait du PC Windows, avec son pare-feu et son Wi-Fi resté activé. Une fois les deux corrigés, le ping passe entre les deux VLAN.

### 13. Relais DHCP

- **Choix :** relais activé seulement pour les VLAN 40, 50 et 60 (`ip helper per-vlan only`), vers le Windows Server `10.20.20.10`. Le VLAN 80 n'est pas relayé, pour que les partenaires externes n'atteignent pas ce serveur.
- **Problème :** la VM Windows Server était sur un commutateur Hyper-V interne, donc coupée du switch. Ensuite, la VM n'arrivait pas à joindre le Mac de test.
- **Résolution :** VM reliée à un commutateur Hyper-V externe, sur la carte Ethernet du PC branché au port 1/1. Pour le ping, le problème venait du Mac : une ancienne route permanente envoyait ses réponses vers une mauvaise passerelle. Test réussi en déplaçant le Mac d'un port à l'autre :

| Port | VLAN | Adresse reçue |
|---|---|---|
| 1/5 | 40 | `10.20.40.100` |
| 1/16 | 50 | `10.20.50.100` |
| 1/28 | 60 | `10.20.60.100` |

Configuration enregistrée et certifiée sur le switch.

### 14. Accès SSH au switch

- **Choix :** changer le mot de passe d'usine, administrer le switch en SSH et désactiver Telnet, FTP et HTTP, qui ne chiffrent pas les échanges.
- **Problème :** la connexion depuis le Mac était coupée. Le switch (OpenSSH 5.0) ne propose qu'une clé d'hôte `ssh-dss`, une méthode trop ancienne que le client SSH du Mac ne contient plus. Après un essai, il refuse aussi les connexions suivantes pendant un moment.
- **Résolution :** connexion avec `plink` (PuTTY), qui accepte encore cette méthode. Vérifié avec `who` : session `ssh` depuis `10.20.10.50`. Vulnérabilité à reprendre dans l'audit : la clé DSA ne fait que 512 bits. Mesures proposées : mettre à jour AOS si possible et limiter SSH au poste d'administration avec les ACL.

### 15. Activation et test des ACL

- **Choix :** entrer les règles sans les activer, tester l'état « avant », lancer `qos apply`, refaire les mêmes tests, et n'enregistrer qu'à la fin. Retour arrière prévu : `qos disable`.
- **Problème :** après l'activation, la passerelle `10.20.40.1` ne répondait plus au ping depuis l'Accueil. Les compteurs de `show active policy rule` montraient que la demande était acceptée (`r_ping_gw`), mais que la dernière règle (`r_bloque`) bloquait aussi des paquets. Les ACL filtrent donc aussi les réponses envoyées par le switch, ce que les règles ne prévoyaient pas.
- **Résolution :** ajout de `r_sw_ping` (réponses au ping) et de `r_sw_dhcp` (relais DHCP, par précaution). Le ping répond de nouveau, et un nouveau bail DHCP a été obtenu par le relais. Configuration enregistrée et certifiée, avec 19 règles.

Résultats depuis le VLAN 80, qui simule un partenaire externe :

| Test | Sans ACL | Avec ACL |
|---|---|---|
| Ping de sa passerelle `10.20.80.1` | OK | OK |
| Ping de SRV-AD | OK | Bloqué |
| SRV-AD : 53, 88, 389, 445 | Ouverts | Bloqués |
| SSH du switch | Ouvert | Bloqué |

Le PC d'administration (`10.20.10.50`) garde l'accès au switch et à SRV-AD. Reste à tester : intranet, extranet, flux du serveur Linux, imprimantes. Le DHCP et l'accès à SRV-AD ont ensuite été validés dans les VLAN 50 et 60 avec les ACL.

### 16. Script de restauration

- **Choix :** un script, `restaurer_switch.py`, qui renvoie toute la configuration par la console si elle est perdue. Il lit les commandes dans `config_switch.md`, pour n'avoir qu'une seule version à tenir à jour.
- **Problème :** la configuration n'existait que sur le switch. La retaper à la main prendrait du temps et risquerait d'ajouter des erreurs.
- **Résolution :** script testé sur un faux switch : toutes les commandes arrivent dans l'ordre, et il s'arrête à la première erreur. Les commandes ont aussi été comparées à `show configuration snapshot all`. Pas encore testé sur le vrai switch remis à zéro.

### 17. Test de redémarrage

- **Choix :** redémarrer le switch avant l'évaluation, pour vérifier que la configuration enregistrée revient seule.
- **Problème :** le switch n'avait jamais été redémarré depuis sa configuration. `CERTIFIED` et `SYNCHRONIZED` indiquaient que tout était enregistré, mais rien ne le prouvait. Il portait aussi encore un ancien nom.
- **Résolution :** switch redémarré et renommé `SW-L3`. La sortie de `show configuration snapshot all` est identique avant et après, sauf le nom. Les VLAN, les 8 adresses IP, le relais DHCP et les 19 règles ACL sont actifs. L'horloge affichait le 31 décembre 2000, ce qui faussait les dates des journaux du switch : elle a été réglée à la main, avec le fuseau CET. À revérifier après chaque coupure de courant.

## Mardi 15 décembre 2026

### 18. Vérification de la configuration après un redémarrage

- **Choix :** vérifier par la console, uniquement avec des commandes `show`, que la configuration du switch correspond toujours à `config_switch.md`.
- **Problème :** la console ne répondait plus avec `screen /dev/cu.usbserial-1140 9600`, parce que le port série s'appelait maintenant `/dev/cu.usbserial-11310`. Le nom change quand le câble est branché sur un autre port USB. Une fois connecté, `show system` montrait que le switch avait redémarré environ 7 minutes plus tôt, et que l'horloge était revenue au 31 décembre 1999.
- **Résolution :** connexion avec le nouveau nom du port (pour le retrouver : `ls /dev/cu.usbserial*`). La sortie de `show configuration snapshot all` a été comparée par un script aux commandes de `config_switch.md` : aucun réglage ne manque. Les seuls écarts sont des valeurs par défaut affichées par le switch. `show running-directory` indique `CERTIFIED` et `SYNCHRONIZED`, et les 8 adresses IP, le relais DHCP et les 19 règles ACL sont actifs. L'horloge a été remise à l'heure avec `system date` et `system time`, puis vérifiée avec `show system`. Elle se réinitialise à chaque coupure de courant : il faut la régler après chaque redémarrage. Point à signaler dans l'audit : les services HTTPS et SNMP du switch sont actifs. Les ACL bloquent leur accès depuis les autres VLAN, sauf pour PC-ADMIN.

### 19. Schéma réseau et export de la configuration finale

- **Choix :** un schéma en Mermaid, écrit directement dans `schema_reseau.md`, avec de courtes explications au-dessus : un schéma des VLAN, avec leurs adresses et leurs ports, et un schéma des flux autorisés par les ACL. La configuration finale est exportée telle que le switch l'affiche avec `show configuration snapshot all`, dans `config_finale_switch.txt`.
- **Problème :** une première version du schéma était un fichier SVG. Un SVG écrit directement dans un fichier `.md` n'est pas affiché par GitHub. Vérifié avec l'API de rendu Markdown de GitHub sur un petit SVG de test : le dessin est supprimé et seul son texte reste.
- **Résolution :** passage à Mermaid, que GitHub dessine à partir du `.md`. La syntaxe a été relue, mais le rendu n'a pas pu être testé localement : il reste à vérifier sur la page GitHub. L'export de la configuration vient du relevé du 15 décembre, comparé à `config_switch.md` (entrée 18). Il ne contient ni mot de passe ni clé. La version SVG du schéma est gardée à côté (`schema_reseau.svg`), comme image pour le dossier et la présentation.

### 20. Tests des flux depuis chaque VLAN

- **Choix :** un script, `tester_reseau.py`, configure le Mac pour un VLAN puis teste les flux attendus : DHCP, DNS, SRV-AD, intranet, extranet, imprimante, SSH du switch. Le Mac est déplacé de port en port et joue tour à tour un poste de chaque département, le partenaire externe et PC-ADMIN. Le script relève aussi les compteurs des règles ACL par la console, pour savoir quelle règle a laissé passer ou bloqué. Les résultats sont dans `resultats_tests.md`.
- **Problème :**
  - Le Mac gardait une route permanente vers `10.20.0.0/16` par `10.20.10.1`, enregistrée sur sa carte USB : changer de VLAN demandait de la refaire à la main.
  - Dans la VM Linux, `nmcli` refusait la commande (`invalid or not allowed setting ' ipv4'`) : les `\` de fin de ligne avaient été tapés sur une seule ligne.
  - Sur SRV-AD, `intranet.inventaire.lan` pointait encore vers `10.20.20.30`, l'adresse de l'ancien plan.
  - Le groupe n'a pas d'imprimante.
  - Le switch ne met ses compteurs ACL à jour que toutes les 50 secondes environ : un premier relevé ne montrait aucun changement.
- **Résolution :**
  - Le script remplace la route à chaque étape (`networksetup -setadditionalroutes`) et vérifie l'adresse obtenue, ce qui prouve que le Mac est sur le bon port.
  - VM Linux : commande retapée sur une ligne. Elle a ses deux adresses (`.10` et `.20`) sur le port 1/2, en VLAN 30, par un commutateur Hyper-V externe.
  - Enregistrement DNS corrigé en `10.20.30.20`.
  - Imprimante simulée par un PC Windows sur le port 1/40, en `10.20.70.11`, avec les ports 9100 et 631 ouverts par PowerShell.
  - Le script attend la mise à jour suivante des compteurs avant de les relever.

| Depuis | DHCP et SRV-AD | Intranet (443) | Imprimante (9100, 631) | Extranet (443) | SSH du switch |
|---|---|---|---|---|---|
| Accueil (1/5) | OK | OK | OK | Bloqué | Bloqué |
| Assemblage (1/16) | OK | OK | OK | Bloqué | Bloqué |
| Réserve (1/28) | OK | OK | OK | Bloqué | Bloqué |
| Externe (1/47) | Bloqué | Bloqué | Bloqué | OK | Bloqué |
| PC-ADMIN (1/3) | | | | | OK |

Tous les résultats sont conformes à l'attendu. Les compteurs confirment les règles utilisées : `r_postes_intra`, `r_postes_impr`, `r_ext_extra`, `r_gestion` et `r_bloque`. L'intranet et l'extranet répondent en HTTPS (code 200), mais les sites eux-mêmes ne sont pas encore terminés : seul l'accès réseau est validé. Restent à tester : les flux de SRV-LINUX vers SRV-AD (DNS, NTP, LDAPS), avec les commandes affichées par `python3 tester_reseau.py liste`, et l'accès de PC-ADMIN à SRV-LINUX, car le PC Linux était débranché pendant l'étape 10. Le compteur `r_lin_dnsu` a déjà augmenté pendant les tests : les requêtes DNS du serveur Linux vers SRV-AD passent.

### 21. Sécurisation du switch

- **Choix :** appliquer toutes les mesures possibles sans mettre à jour le système (AOS). Une mise à jour demande les fichiers du constructeur et l'accord de l'administrateur du matériel, et un échec pourrait rendre le switch inutilisable. Les mesures sont appliquées par lots et testées une à une, sans enregistrer avant la fin : en cas de problème, un redémarrage suffisait à revenir à la configuration certifiée. La syntaxe est vérifiée avec l'aide intégrée du switch (`commande ?`), car le site qui héberge le guide CLI avait un certificat invalide. Le détail est à l'étape 8 de `config_switch.md`.
- **Problème :**
  - SNMP et l'interface web (HTTPS) étaient actifs par défaut, sans qu'on s'en serve.
  - L'horloge revenait en 1999 à chaque coupure de courant.
  - N'importe qui pouvait brancher un appareil à la place d'un poste, un faux serveur DHCP ou un switch.
  - `show qos config` indiquait des modifications d'ACL en attente, d'origine inconnue.
  - La commande `port-security 1/x enable` est refusée par cette version.
  - Un premier test a montré que la sécurité de port, par défaut, oublie l'appareil dès qu'on débranche le câble : on pouvait donc encore remplacer un poste par un autre appareil.
  - Le professeur demande une copie de la configuration extraite du switch, pas seulement les commandes. L'affichage par la console coupe les lignes à 80 caractères : impossible d'en tirer une copie fidèle.
- **Résolution :**
  - SNMP, l'interface web et AMAP sont coupés. Les ports libres 1/4, 1/15, 1/27, 1/39 et 1/48 sont désactivés.
  - Mots de passe : majuscule, minuscule, chiffre et caractère spécial obligatoires au prochain changement. Le compte est bloqué 10 minutes après 5 échecs.
  - Le switch prend l'heure de SRV-AD par NTP, avec une nouvelle règle ACL, `r_sw_ntp`. Vérifié : `synchronization peer`, écart inférieur à 0,01 s.
  - Sur les ports des postes (1/3 à 1/48) : réponses d'un faux DHCP ou DNS et adresses usurpées jetées, port coupé si un switch y est branché. Test : un poste de l'Accueil reçoit toujours son adresse et joint SRV-AD.
  - Les modifications d'ACL en attente ont été annulées avec `qos revert`, après avoir vérifié que les 19 règles actives ne changeaient pas.
  - Sécurité de port activée avec la nouvelle syntaxe (`admin-status enable`) : un appareil par port (deux pour les serveurs Hyper-V). Avec `no-aging` et `learn-as-static`, les appareils retenus sont gardés et enregistrés dans la configuration. PC-ADMIN est attaché au port 1/3. Test : le Mac, retenu sur le port 1/5, est refusé sur le port 1/6 du même VLAN (pas d'adresse, pas d'accès). Ses entrées de test ont ensuite été retirées des ports 1/5 et 1/6.
  - Configuration enregistrée et certifiée (`CERTIFIED`, `SYNCHRONIZED`). Le fichier `/flash/working/boot.cfg` a été copié en SFTP avec `pscp -sftp` (le switch refuse le mode `scp`). Copie de 12 195 octets, la taille indiquée par `ls` sur le switch, et identique à `show configuration snapshot all`. Elle est dans `boot.cfg`, et l'export texte `config_finale_switch.txt` a été mis à jour.
  - Restent dans l'audit : la clé SSH DSA de 512 bits, qui demande une mise à jour d'AOS, et le fait que le changement d'un poste demande maintenant de retirer l'ancien appareil du port (`port-security 1/x no mac`).

## Mercredi 16 décembre 2026

### 22. Réseau visiteurs en DHCP et serveur de sauvegarde

- **Choix :** relire le projet avec le référentiel technique commun. Il demande le DHCP (adresse, masque, passerelle, DNS) pour le réseau visiteurs simulé : le VLAN 80 passe donc en DHCP, avec le DNS de SRV-AD pour trouver l'extranet par son nom. Un PC de sauvegarde AlmaLinux séparé est ajouté dans le VLAN 20 (10.20.20.40, port 1/4) : c'est lui qui va chercher les copies sur le serveur Linux en SSH, pour qu'un extranet piraté ne puisse pas les atteindre. Les ACL restent une règle par flux : sur ce switch, elles sont appliquées par le matériel et leur nombre ne ralentit pas le trafic.
- **Problème :**
  - Le VLAN 80 était en adresse fixe, sans relais DHCP ni accès au DNS.
  - Le port 1/4 était un port libre du VLAN 10, désactivé.
  - Pour tester un poste Windows en VM derrière le Mac (mode pont), la sécurité de port du port 1/5 n'acceptait qu'un appareil.
  - Au test du VLAN 80, l'extranet ne répondait pas, alors que la règle `r_ext_extra` laissait passer les paquets.
- **Résolution :**
  - Relais DHCP du VLAN 80 vers SRV-AD et deux règles DNS (`r_ext_dnst`, `r_ext_dnsu`). L'étendue `10.20.80.0` a été créée sur SRV-AD. Test sur le port 1/47 : adresse `10.20.80.100` reçue, `extranet.inventaire.lan` résolu en `10.20.30.10`, intranet, LDAP, SMB, imprimante et SSH du switch toujours bloqués.
  - Port 1/4 passé dans le VLAN 20 et rallumé, deux appareils maximum, quatre règles pour SRV-BACKUP (SSH vers le serveur Linux, DNS et heure vers SRV-AD). Pas encore testé : le PC n'est pas branché.
  - Port 1/5 passé à deux appareils, sur demande, et enregistré.
  - L'extranet ne répondait pas : le switch joignait la VM Linux (même réseau), mais ni PC-ADMIN ni le VLAN 80 n'y arrivaient, ping et SSH compris. Même symptôme que la veille, quand la VM avait une mauvaise route par défaut. À vérifier sur la VM, puis refaire le test.
  - 26 règles ACL. Configuration enregistrée et certifiée (`CERTIFIED`, `SYNCHRONIZED`). Détail à l'étape 9 de `config_switch.md`.

## Jeudi 17 décembre 2026

### 23. Redémarrage du switch, tests des postes et du VLAN 80

- **Choix :** après le redémarrage du switch, comparer la configuration active à la version du 16 décembre avec des commandes `show` seulement, sans rien modifier.
- **Problème :**
  - Après le redémarrage, il fallait vérifier que rien n'était perdu.
  - SRV-BACKUP, sur le port 1/4, ne pingait pas `10.20.30.1`.
  - Une VM Windows sur le port 1/47 (VLAN 80) ne pouvait pas rejoindre le domaine, et `nslookup` répondait `request timed out`.
  - Un compte partenaire de l'OU externe pouvait ouvrir une session Windows sur un poste interne (port 1/5).
  - Les tests avec le Mac et des VM en mode pont sur le même câble demandaient plus d'appareils par port.
- **Résolution :**
  - Configuration revenue telle quelle après le redémarrage : `CERTIFIED` et `SYNCHRONIZED`, aucun réglage manquant.
  - Le ping de SRV-BACKUP échouait parce que le port 1/2 (serveur Linux) n'avait pas de lien : c'est le seul port du VLAN 30, donc l'interface `DMZ` du switch était `DOWN`. SRV-BACKUP était bien vu sur 1/4, dans le VLAN 20, et ses pings vers les passerelles étaient comptés par `r_ping_gw`.
  - VLAN 80 : rejoindre le domaine est bloqué exprès par les ACL (ni Kerberos, ni LDAP, ni SMB vers SRV-AD). Le DNS passe : sur le port 1/7, les compteurs ont montré 50 demandes autorisées en une minute. Les `timeout` venaient de SRV-AD, qui ne répond pas aux noms extérieurs : le réseau n'a pas d'Internet. Le partenaire se connecte à l'extranet depuis une session Windows locale, avec son compte AD sur le site.
  - Session d'un partenaire sur un poste interne : le switch ne voit pas les comptes, donc les ACL ne peuvent pas l'empêcher. Mesure proposée à l'équipe Windows : une GPO « Interdire l'ouverture d'une session locale » pour le groupe des partenaires, liée à une OU des postes (`_Postes`).
  - Tous les ports cuivre passent à 3 appareils, pour les tests (étape 10 de `config_switch.md`). Ce réglage a été enregistré ensuite (constaté le 18/12).

## Vendredi 18 décembre 2026

### 24. Relevé final de la configuration

- **Choix :** relever la configuration active avec `show configuration snapshot all` pour le dossier, et mettre à jour les documents qui en dépendent.
- **Problème :**
  - `config_finale_switch.txt` datait du 15 décembre : il manquait le port 1/4 en VLAN 20, le relais DHCP du VLAN 80 et 6 règles ACL (20 au lieu de 26).
  - Le schéma réseau indiquait encore 19 règles, et ne montrait ni SRV-BACKUP ni le DHCP du VLAN 80.
- **Résolution :**
  - `show running-directory` : `CERTIFIED` et `SYNCHRONIZED`.
  - `config_finale_switch.txt` est remplacé par le relevé du jour, qui compte 26 règles ACL. Les écarts avec `config_switch.md` sont seulement les réglages de test de l'étape 10 : 3 appareils par port, et les appareils de test retenus sur 1/1 à 1/7 et 1/47.
  - Le schéma réseau a été mis à jour.
  - `boot.cfg`, la copie exacte en SFTP, date du 15 décembre. Pour la refaire, Nicolas doit taper son mot de passe dans `pscp -sftp`. Remplacé ensuite par la configuration de référence (entrée 25).

### 25. Configuration de référence et remise à zéro

- **Choix :** le professeur demande de remettre le switch à zéro, avec le mot de passe d'usine. Avant cela, garder dans le dépôt une configuration de référence complète, étape 9 comprise, sans les réglages de test de l'étape 10.
- **Problème :**
  - `boot.cfg` datait du 15 décembre : il n'avait ni le DHCP et le DNS du VLAN 80, ni SRV-BACKUP sur le port 1/4.
  - Le relevé de l'entrée 24 contient les réglages de test : 3 appareils par port, et une quinzaine d'adresses MAC de test enregistrées. Ce n'est pas la configuration que l'on veut garder.
- **Résolution :**
  - Configuration relevée par la console avec `show configuration snapshot all`.
  - Limites ramenées à deux appareils sur les ports 1/1, 1/2 et 1/4, et à un seul sur les ports 1/3 et 1/5 à 1/48. Seule l'adresse de PC-ADMIN (port 1/3) est gardée. Le reste est repris tel quel : 26 règles ACL, relais DHCP des VLAN 40, 50, 60 et 80, NTP.
  - `boot.cfg` et `config_finale_switch.txt` remplacés par cette version. Ce n'est plus une copie exacte du fichier du switch : c'est la configuration à recharger après la remise à zéro.
  - Remise à zéro par la console : `rm /flash/working/boot.cfg`, `rm /flash/certified/boot.cfg`, `rm /flash/network/userTable5` (comptes) et `rm /flash/network/lockoutSetting` (blocage après 5 échecs), puis `reload`. Sans configuration, le switch cherche la sienne par DHCP sur les VLAN 1 et 127 : c'est normal, et cela s'arrête dès qu'on se connecte à la console.
  - Vérifié après le redémarrage : connexion par la console avec `admin` / `switch`, seul le VLAN 1 existe, aucune adresse IP à part `127.0.0.1`, nom `vxTarget`. `show running-directory` indique `NOT SYNCHRONIZED`, normal puisqu'il n'y a plus de `boot.cfg` : ne pas faire `write memory`, pour laisser le switch à l'état d'usine.
  - Schéma réseau : un seul schéma des VLAN, `schema_reseau.svg` (exporté en `schema_reseau.png`), affiché dans `schema_reseau.md` à la place du doublon en Mermaid. Le schéma des flux reste en Mermaid.

## Modèle d'entrée

```
### N. Titre court

- **Choix :** ce qu'on a décidé, et pourquoi.
- **Problème :** ce qui a bloqué ou posé question.
- **Résolution :** ce qu'on a fait, et comment on l'a vérifié.
```
