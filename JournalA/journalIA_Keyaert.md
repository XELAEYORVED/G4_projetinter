# Journal d'utilisation de l'IA : projet L'Inventaire

- **Projet** : infrastructure de L'Inventaire (Windows Server : AD, DNS, DHCP, GPO, sauvegarde ; sécurité LDAPS)
- **Période couverte** : du 14 au 16 décembre 2026
- **Outil** : Claude (Anthropic), en conversation
- **Ma partie** : tout le côté Windows Server (AD, DNS, DHCP, groupes, GPO, sauvegarde, certificat LDAPS)

## 1. Comment j'ai utilisé l'IA

Je connaissais déjà les étapes de mise en place (vues en cours, et appliquées sur ma VM). Je n'ai donc pas utilisé l'IA pour me dicter la procédure. Je l'ai utilisée pour :

- **Clarifier** des notions que je ne comprenais pas bien (relais DHCP, LDAPS, comptes externes, DNSSEC)
- **Vérifier** mes choix par rapport au plan d'adressage et aux réponses du client
- **Comprendre des erreurs** quand une commande ou un test ne donnait pas le résultat attendu
- **Mettre en forme** la documentation

Pour le code (script PowerShell), j'ai écrit moi-même la structure et j'ai demandé des directions, pas un script prêt à l'emploi, pour comprendre chaque ligne.

## 2. Détail par sujet

| Sujet | Mon point de départ | Ce que j'ai demandé à l'IA | Résultat |
|---|---|---|---|
| **DHCP** | Je connaissais la méthode de mon cours (une plage complète et des exclusions) | Comment ça s'applique quand le serveur est dans un autre VLAN, et pourquoi il n'y a pas d'exclusion ici | J'ai compris le relais et la plage `.100 à .200` ; j'ai créé les étendues moi-même |
| **AD et DNS** | Je connaissais l'ordre et les étapes, j'ai souvent fait le DHCP en premier | Confirmer l'ordre, et le DNS à mettre sur SRV-AD (`127.0.0.1` ou `10.20.20.10`) | DNS mis à `10.20.20.10`, cohérent avec mon plan |
| **Enregistrements DNS** | J'avais créé les hôtes | Ce qui change après la mise à jour du plan, et la zone inverse | Hôtes corrigés, zone inverse ajoutée |
| **Utilisateurs** | J'avais écrit la structure du script (`Import-Csv`, `foreach`, paramètres) | Les cmdlets à utiliser, et la relecture de mon script (mot de passe, noms d'UO, test avec `-WhatIf`) | Script corrigé ; j'ai trouvé seul pourquoi rien n'était créé avec `-WhatIf` |
| **Groupes** | J'avais déjà créé les GG et GL et ajouté les utilisateurs | Confirmer la logique AGDLP et les droits d'après les réponses du client | Groupes d'administration ajoutés de mon côté |
| **Partages, profils, GPO** | Je savais ce que je voulais mettre en place | Où trouver un paramètre, quels droits NTFS, et le diagnostic d'un fond d'écran noir | Vérifications sur mon client (`ipconfig`, `nltest`, `gpresult`) |
| **Sécurité** | J'avais activé DNSSEC et les clichés instantanés | Ce que DNSSEC fait concrètement, et comment récupérer un fichier avec un cliché | Je sais les expliquer et les démontrer |
| **Sauvegarde** | Je voulais mettre en place des backups | Quoi sauvegarder et où (second disque) | Disque `D:` créé, première sauvegarde réussie |
| **LDAPS et certificat** | Je voulais comprendre le rôle du port 636 | Explication de LDAPS, erreurs `certutil` et `openssl`, transfert du certificat | Certificat installé sur Linux avec l'aide d'un camarade |
| **Externes et responsables** | La feuille de route demandait de les séparer | Un éclaircissement, car je ne comprenais pas | Reformulation plus simple ; je crée 2 comptes de test |
| **Documentation** | Je savais ce qu'elle devait contenir | Un squelette `.md` et un schéma des groupes | Captures et choix du contenu faits par moi |
| **Entraînement oral** | Je n'ai pas écrit le code PHP | Des questions sur des extraits pour me préparer | Réponses personnelles, corrigées ensuite |

## 3. Erreurs ou imprécisions de l'IA, et corrections

| Problème | Comment je l'ai détecté | Correction |
|---|---|---|
| Elle a d'abord indiqué `127.0.0.1` comme DNS de SRV-AD | Incohérence avec mon plan | DNS mis à `10.20.20.10` |
| Elle a présenté les 12 employés sans poste comme un argument pour les profils itinérants | J'ai demandé d'où venait cette information | Elle venait du plan, pas d'une demande du client ; c'est resté une option |
| Mot de passe de mon script non converti | Relecture avec elle | Conversion en `SecureString` |
| Commandes Debian pour installer le certificat | Mon Linux utilise `ca-trust` | Commandes adaptées à la famille RHEL |
| `certutil -ca.cert` sans guillemets | Erreur dans PowerShell | Guillemets autour de l'option |
| Explication trop compliquée de la séparation des externes | Je n'ai pas compris | Reformulée plus simplement |

## 4. Ce que j'ai vérifié par moi-même

- Chaque configuration a été testée sur mon serveur ou sur ma VM cliente (`ipconfig /all`, `nslookup`, `nltest`, `gpresult`, `Test-NetConnection`, `openssl s_client`).
- Les valeurs (adresses, noms de groupes, OU) ont été comparées à mon plan d'adressage et aux réponses du client.
- Quand une réponse ne correspondait pas à ce que je voyais, je l'ai signalé.

## 5. Ce que j'ai appris ou consolidé

- Pourquoi une étendue DHCP par VLAN, et le rôle du relais
- AGDLP : utilisateurs, groupes globaux, groupes locaux, droits
- La différence entre un bail et une réservation DHCP
- LDAPS : le certificat et la confiance envers l'autorité de certification
- Clichés instantanés (récupérer un fichier) et sauvegarde (récupérer un serveur)
- Un VLAN sépare des réseaux, pas des comptes : restreindre les ouvertures de session passe par une GPO

## 6. Limites

- L'IA n'a pas accès à mon serveur : ce qu'elle propose est à tester et à adapter.
- Elle ne connaît que ce que je lui donne : en cas de doute, le plan d'adressage et l'énoncé font foi.
- Je reste responsable de ce que je rends et je dois pouvoir expliquer chaque configuration à l'oral.