# Cahier de bord : switch OS6450-P48L

Chaque entrée suit le même modèle : **choix**, **problème**, **résolution**. Le modèle à recopier est en bas de page.

Documents liés : [plan d'adressage](plan_adressage.md), [configuration du switch](config_switch.md), [journal IA](journal_ia.md).

## État au 14 décembre 2026

| Étape | État |
|---|---|
| Accès console | Fait |
| Plan d'adressage | Fait, en attente de réponses sur les portables et le matériel |
| VLAN et ports | À appliquer et à vérifier sur le switch |
| Adresses IP et routage | À faire |
| Relais DHCP | À faire, dépend de SRV-AD |
| Accès administrateur sécurisé | À faire |
| ACL | Préparées, pas encore testées |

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
- **Résolution :** règle `established` pour le retour TCP, et règle sur les ports sources de SRV-AD pour le retour UDP. Préparé dans `config_switch.md`, pas encore testé.

## Modèle d'entrée

```
### N. Titre court

- **Choix :** ce qu'on a décidé, et pourquoi.
- **Problème :** ce qui a bloqué ou posé question.
- **Résolution :** ce qu'on a fait, et comment on l'a vérifié.
```
