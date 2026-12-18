# Guide utilisateur : L'Inventaire

> Ce guide explique **comment utiliser** chaque partie du système, au quotidien.
> Il s'appuie sur le code de l'application et sur les documents de l'équipe (`docs/switch/`, `docs/ windowserv/`, `docs/installation-serveur.md`).
> **Aucun mot de passe n'est écrit ici** : ils sont remis à part, en main propre.

| Partie | Pour qui |
|---|---|
| [1. Site intranet](#1-site-intranet-employés) | Employés : accueil, atelier, réserve, administrateur |
| [2. Site extranet](#2-site-extranet-partenaires) | Partenaires (associations) |
| [3. Switch](#3-switch-réseau) | Administrateur réseau |
| [4. Serveur Linux : web, base de données, sauvegardes](#4-serveur-linux--web-base-de-données-et-sauvegardes) | Administrateur système |
| [5. Windows Server](#5-windows-server--active-directory-dns-dhcp) | Administrateur Windows |

```
               Partenaire (VLAN 80)                     Postes employés (VLAN 40/50/60)
                    │ HTTPS 443                                │ HTTPS 443
                    ▼                                          ▼
 ┌──────────────── SW-L3 (switch Alcatel) : routage + filtrage entre VLAN ────────────────┐
                    ▼                                          ▼
          extranet 10.20.30.10      SRV-LINUX (VLAN 30)         intranet 10.20.30.20
                                     MariaDB (locale)
                    │ LDAPS 636                                ▲ SSH 22
                    ▼                                          │
          SRV-AD 10.20.20.10 (AD, DNS, DHCP)           SRV-BACKUP 10.20.20.40
```

---

# 1. Site intranet (employés)

**Adresse :** `https://intranet.inventaire.lan` (depuis un poste de l'accueil, de l'atelier ou de la réserve).

## 1.1 Se connecter

1. Ouvrir l'adresse de l'intranet.
2. Entrer son **identifiant Windows** (le même que pour ouvrir sa session) et son **mot de passe**.
3. Cliquer sur **Se connecter**.

| Message | Que faire |
|---|---|
| « Identifiant ou mot de passe incorrect » | Vérifier la saisie. Le message est volontairement le même que le compte existe ou non |
| « Trop de tentatives échouées. Réessayez dans 15 minutes. » | Après 5 échecs, le compte est bloqué 15 minutes : attendre |
| Retour à la page de connexion après un moment | Déconnexion automatique après **30 minutes sans activité** |

> **Poste partagé** : toujours cliquer sur **Se déconnecter** en partant.

## 1.2 Ce que chaque rôle peut faire

| Action | Accueil | Atelier | Réserve | Admin |
|---|:-:|:-:|:-:|:-:|
| Voir les commandes, le stock, les modèles | Oui | Oui | Oui | Oui |
| Lire la fiche de fabrication | Oui | Oui | Oui | Oui |
| **Valider** / **annuler** une commande | | | Oui | Oui |
| **Entrée** et **correction** de stock | | | Oui | Oui |
| **Lancer la préparation**, **contrôler**, **écrire la fiche** | | Oui | | Oui |
| **Remettre** le lot | Oui | | | Oui |
| Imprimer le **bon de retrait** | Oui | | Oui | Oui |
| Déposer un **document** | Oui | Oui | Oui | Oui |
| **Journal** et **parc informatique** | | | | Oui |

Ton rôle vient de ton **groupe Windows** : si tu changes d'équipe, l'administrateur te change de groupe et tes accès suivent à ta prochaine connexion.

## 1.3 Le tableau de bord

C'est la page d'accueil après connexion. Elle montre **ton travail du jour** selon ton rôle :

| Rôle | Ce qui s'affiche |
|---|---|
| Réserve | Demandes à valider, pièces en stock bas |
| Atelier | Commandes à lancer, commandes à contrôler |
| Accueil | Lots prêts à remettre |
| Admin | Tout, plus les dernières lignes du journal |

## 1.4 La vie d'une commande

```
Demandée     ──► Validée   ──► En préparation ──► Contrôlée ──► Remise
(partenaire)     (Réserve)     (Atelier)          (Atelier)     (Accueil)
    └────────────── Annulée (Réserve / Admin) ───────────────────────┘
```

**Valider une demande (Réserve)**
1. **Commandes** (ou le tableau de bord) → ouvrir une commande **demandée**.
2. Indiquer le **nombre de boîtes validées** (entre 1 et le nombre demandé).
3. **Valider**. Si tu valides moins que demandé, les pièces en trop sont **libérées**.

**Préparer (Atelier)**
1. Ouvrir une commande **validée** → **Lancer la préparation**.
2. Ouvrir la **fiche de fabrication** : elle donne les pièces × quantités. Tu peux y écrire des **consignes**.

**Contrôler (Atelier)**
1. Sur une commande **en préparation** → **Contrôler**.
2. Indiquer le **nombre de boîtes conformes** (sur le nombre de boîtes validées).
   - **Toutes conformes** → la commande passe en **contrôlée**.
   - **Au moins une non conforme** → elle **reste en préparation** et une **remarque est obligatoire** (ex. « il manque un dé »). Corriger, puis recontrôler.

**Remettre le lot (Accueil)**
1. **Commandes** → rechercher par **code** (ex. `CMD-2026-0002`) ou par **organisation**.
2. Sur une commande **contrôlée** → **Bon de retrait** → imprimer (Ctrl + P).
3. Remettre le lot, puis cliquer sur **Remettre**. Le stock en réserve diminue.

> La remise est **impossible** sans un dernier contrôle **conforme** : c'est voulu.

**Annuler (Réserve / Admin)**
Possible tant que la commande n'est pas remise. Les pièces réservées redeviennent disponibles. La commande reste dans l'historique.

## 1.5 Le stock (Réserve)

**Menu Stock (éléments)** : pour chaque pièce, on voit :

| Colonne | Signification |
|---|---|
| En réserve | Ce qu'il y a physiquement sur les étagères |
| Réservé | Ce qui est déjà promis à des commandes en cours |
| **Libre** | En réserve − réservé : ce qu'on peut vraiment utiliser |
| Boîtes possibles | Combien de boîtes on peut encore faire avec cette pièce |

- **Entrée de stock** : fiche d'une pièce → indiquer la quantité reçue.
- **Correction** : fiche d'une pièce → **quantité comptée** + **motif obligatoire** (ex. « inventaire du 18/12 »).
- **Stock bas** : une pièce est signalée quand elle permet **moins de 5 boîtes**.

## 1.6 Les modèles de boîtes

**Menu Modèles** : pour chaque jeu, le nombre de **boîtes réalisables** et la **pièce limitante** (celle qui manquera en premier : c'est elle qu'il faut recommander).

**Simulateur** (fiche d'un modèle) : taper un nombre de boîtes → l'application dit si c'est possible, et sinon **quelle pièce manque et combien**.

## 1.7 Les documents

Sur la fiche d'une commande, partie **Documents** :
- **Déposer** un fichier **PDF, PNG ou JPG**, **10 Mo maximum**.
- Cocher **Visible par le partenaire** pour qu'il le voie sur l'extranet (sinon il reste interne).
- **Supprimer** : l'auteur du document, la Réserve ou l'Admin.

Un fichier dont le contenu ne correspond pas à l'extension (ex. un `.txt` renommé en `.pdf`) est **refusé**.

## 1.8 Administration (Admin)

- **Journal** : tout ce qui s'est passé (connexions, commandes, stock, documents, fiches), avec **qui, quand, quelle adresse IP**. Filtres par action, employé et dates. Le journal **ne peut pas être modifié**.
- **Parc informatique** : les 39 équipements par département et par type (lecture seule).

---

# 2. Site extranet (partenaires)

**Adresse :** `https://extranet.inventaire.lan`

## 2.1 Sans être connecté
La page d'accueil montre les **jeux disponibles** et **combien de boîtes** on peut demander.

## 2.2 Se connecter
1. **Se connecter** → identifiant et mot de passe fournis par l'atelier.
2. Mêmes règles que l'intranet : blocage 15 min après 5 échecs, déconnexion après 30 min.

> Pas encore de compte ? Contacter l'atelier : il n'y a pas d'inscription en ligne (le compte est créé par l'administrateur).

## 2.3 Demander une série
1. **Demander une série**.
2. Choisir le **jeu** et le **nombre de boîtes**.
3. **Envoyer**. Les pièces sont **réservées immédiatement** pour toi.

Si tu demandes plus que possible, le message indique **le maximum** (« … au maximum »).

## 2.4 Suivre ses commandes
- **Mes commandes** : toutes les commandes de **ton organisation** (y compris celles de tes collègues), avec la colonne « Demandée par ».
- Ouvrir une commande : **statut**, **quantité confirmée** par l'atelier, documents partagés.

| Statut | Signification pour le partenaire |
|---|---|
| Demandée | En attente de validation par l'atelier |
| Validée | Quantité confirmée (peut être inférieure à la demande) |
| En préparation | L'atelier assemble les boîtes |
| Contrôlée | Prête : tu peux venir la retirer |
| Remise | Retirée |
| Annulée | Annulée par l'atelier |

## 2.5 Documents et bon de retrait
- **Envoyer un document** sur sa commande : PDF, PNG ou JPG, 10 Mo max.
- **Télécharger** les documents que l'atelier a rendus visibles.
- **Bon de retrait** : disponible quand la commande est **contrôlée**. L'imprimer ou le montrer à l'accueil.

---

# 3. Switch (réseau)

**Matériel :** Alcatel-Lucent **OS6450-P48L** (AOS 6.6.5), nom **SW-L3**. Il est la **passerelle** (`.1`) de chaque VLAN, route entre les VLAN et filtre le trafic avec des **ACL** (26 règles).
Documents complets : `docs/switch/` (`config_switch.md`, `plan_adressage.md`, `cahier_de_bord_switch.md`).

## 3.1 Les VLAN et les ports

| VLAN | Nom | Réseau | Ports | Branchement |
|---|---|---|---|---|
| 10 | MGMT | 10.20.10.0/24 | 1/3 | PC-ADMIN (10.20.10.50) |
| 20 | SERVEURS | 10.20.20.0/24 | 1/1, 1/4 | SRV-AD (.10), SRV-BACKUP (.40) |
| 30 | DMZ | 10.20.30.0/24 | 1/2 | SRV-LINUX (.10 extranet, .20 intranet) |
| 40 | ACCUEIL | 10.20.40.0/24 | 1/5 à 1/15 | Postes de l'accueil (DHCP) |
| 50 | ASSEMBLAGE | 10.20.50.0/24 | 1/16 à 1/27 | Postes de l'atelier (DHCP) |
| 60 | RESERVE | 10.20.60.0/24 | 1/28 à 1/39 | Postes de la réserve (DHCP) |
| 70 | IMPRIMANTES | 10.20.70.0/24 | 1/40 à 1/46 | 7 imprimantes (adresses fixes) |
| 80 | EXTERNE | 10.20.80.0/24 | 1/47 à 1/48 | Partenaires (DHCP) |
| 999 | INUTILISE | — | 1/49 à 1/50 | Ports désactivés |

**Brancher un nouveau poste :** sur un port libre du VLAN de son département. Il reçoit son adresse automatiquement (DHCP de SRV-AD, relayé par le switch).

> **Sécurité de port :** un seul appareil par port (deux sur 1/1, 1/2 et 1/4, pour les PC avec une VM). Brancher un autre appareil sur un port déjà utilisé le **bloque**. Les machines virtuelles doivent être en **mode pont (bridge)**.

## 3.2 Se connecter au switch
- **Uniquement depuis PC-ADMIN** (port 1/3) en SSH, ou par le **câble console** (9600 bauds).
- Mac/Linux : `screen /dev/cu.usbserial-XXXX 9600` ; Windows : PuTTY (Serial, 9600).
- Invite du switch : `->`

## 3.3 Commandes utiles

| Commande | À quoi elle sert |
|---|---|
| `show vlan port` | Quel port est dans quel VLAN |
| `show ip interface` | Les passerelles de chaque VLAN |
| `show ip helper` | Le relais DHCP vers 10.20.20.10 |
| `show running-directory` | Doit afficher **CERTIFIED** (config enregistrée) |

## 3.4 Enregistrer une modification
Après **chaque** changement validé :
```
write memory
copy working certified
show running-directory      ← doit afficher CERTIFIED
```
Sans `copy working certified`, le switch peut **redémarrer sur l'ancienne configuration**.

## 3.5 Restaurer la configuration
Si le switch a perdu sa configuration :
```
python3 docs/switch/restaurer_switch.py              # affiche les commandes, n'envoie rien
python3 docs/switch/restaurer_switch.py --envoyer    # les envoie par la console (Mac/Linux)
```
Ouvrir d'abord la console avec `screen` et se connecter. Le script n'enregistre rien : terminer par `write memory` et `copy working certified`.
Tester ensuite avec `python3 docs/switch/tester_reseau.py` depuis un poste de chaque VLAN.

## 3.6 Ce qui est autorisé entre les VLAN

| De | Vers | Pour |
|---|---|---|
| Postes (40, 50, 60) | SRV-AD | Connexion Windows, DNS, DHCP |
| Postes (40, 50, 60) | Intranet 10.20.30.20, port 443 | Site intranet |
| Postes (40, 50, 60) | Imprimantes (VLAN 70) | Impression |
| Partenaires (80) | Extranet 10.20.30.10, port 443 + DNS de SRV-AD | Site extranet |
| SRV-LINUX | SRV-AD : DNS, heure, LDAPS 636 | Vérifier les mots de passe |
| SRV-BACKUP | SRV-LINUX, SSH 22 | Récupérer les sauvegardes |
| PC-ADMIN | Tout | Administration |

**Tout le reste est bloqué.** Un partenaire ne peut joindre ni l'intranet, ni SRV-AD (sauf le DNS), ni les imprimantes.

---

# 4. Serveur Linux : web, base de données et sauvegardes

**SRV-LINUX** : AlmaLinux 10.3 (VM), VLAN 30, **deux adresses** sur la même carte (10.20.30.10 extranet, 10.20.30.20 intranet).
Il porte **Apache + PHP 8.4 (PHP-FPM)** (les deux sites) et **MariaDB 10.11** (la base `inventaire`).
Document complet : `docs/installation-serveur.md`.

## 4.1 Se connecter
Depuis **PC-ADMIN uniquement** (les autres sont bloqués par le switch) :
```bash
ssh adminweb@10.20.30.10
```
(`root` ne peut pas se connecter en SSH : on utilise `sudo`. Seuls les membres du groupe `wheel` sont acceptés, avec une clé SSH.)

## 4.2 Le serveur web (Apache + PHP)

| Élément | Emplacement |
|---|---|
| Code de l'intranet | `/var/www/intranet/` (site : `public_intranet/`) |
| Code de l'extranet | `/var/www/extranet/` (site : `public_extranet/`) |
| Configuration Apache | `/etc/httpd/conf.d/inventaire.conf` (un site par adresse IP, en HTTPS) |
| Réglages de l'application | `app/config/env.php` de **chaque** copie (compte de la base, mode AD, `APP_ENV = prod`) |
| Erreurs de l'application | `storage/logs/php_errors.log` de chaque copie |

**Commandes courantes :**
```bash
sudo systemctl status httpd php-fpm        # les services tournent ?
sudo systemctl restart httpd php-fpm       # redémarrer après une modification
sudo apachectl configtest                  # vérifier la configuration Apache (Syntax OK)
sudo httpd -S                              # chaque site sur sa propre adresse
sudo tail -f /var/www/intranet/storage/logs/php_errors.log   # suivre les erreurs
```

**Mettre à jour le site** (nouvelle version du code) : sur PC-ADMIN, `git archive` du dépôt, copie sur la VM avec `scp`, puis copie dans `/var/www/intranet` **et** `/var/www/extranet` **sans écraser `env.php`** (voir `installation-serveur.md`, section 2).

## 4.3 La base de données (MariaDB)

- Elle écoute **seulement en local** (`127.0.0.1`) : on ne peut pas la joindre depuis le réseau.
- Deux comptes : `inventaire_intra` (lecture/écriture) et `inventaire_extra` (droits réduits).

```bash
sudo systemctl status mariadb              # le service tourne ?
sudo mariadb inventaire                    # ouvrir la base (en root local)
```
```sql
SELECT code_commande, statut FROM commande ORDER BY date_demande DESC LIMIT 10;   -- dernières commandes
SELECT date_action, action, cible, adresse_ip FROM journal ORDER BY id_journal DESC LIMIT 20;
```

> **Jamais** `schema.sql` ou `seed.sql` sur la base de production : ils **effacent** les données. **Jamais** `seed_dev_comptes_locaux.sql` en production.

## 4.4 Les sauvegardes (SRV-BACKUP)

**SRV-BACKUP (10.20.20.40)** est une VM AlmaLinux du VLAN 20 (port 1/4). Il va **lui-même** chercher la sauvegarde sur SRV-LINUX en SSH : c'est toujours lui qui se connecte, **jamais l'inverse**. Si l'extranet est piraté, l'attaquant ne peut ni atteindre ni effacer les copies.
Documentation complète : `srv-backup-almalinux/docs/` (branche `srv-backup`).

**Comment ça marche**

| Quoi | Détail |
|---|---|
| Sauvegarde complète | **Chaque nuit à 2 h** (timer `inventaire-backup.timer`). Si la VM était éteinte, la sauvegarde est faite au démarrage suivant |
| Test de restauration | **Chaque dimanche à 4 h** (timer `inventaire-restore-test.timer`) : restaure la dernière archive dans une base de test, vérifie les tables, puis l'efface. La production n'est jamais touchée |
| Emplacement | `/srv/backups/inventaire/inventaire-AAAAMMJJ-HHMMSS.tar.gz`, avec un fichier `.sha256` (empreinte) par archive |
| Contenu | La base `inventaire` (**documents compris**, ils sont dans la base), le code et les `env.php` des deux sites, les configurations Apache, PHP, MariaDB, SSH et pare-feu, les certificats |
| Conservation | **30 jours** : les archives plus anciennes sont supprimées après chaque sauvegarde réussie. Le client demandait 1 an : **à régler** (changer `RETENTION_DAYS` ou copier les archives ailleurs) |
| Accès à SRV-LINUX | Compte `inventaire-backup`, clé SSH dédiée, utilisable seulement depuis `10.20.20.40` et seulement pour la commande d'export |

> Les archives contiennent des secrets (base, `env.php`, clés TLS) : elles sont réservées à `root` (dossier en `700`). Ne pas les copier sur une clé USB ou un partage sans les chiffrer.

**Commandes courantes (sur SRV-BACKUP, en `root`) :**
```bash
systemctl list-timers 'inventaire-*'                       # prochaines sauvegarde et test
systemctl start inventaire-backup.service                  # sauvegarde manuelle tout de suite
journalctl -u inventaire-backup.service -n 50 --no-pager   # résultat de la dernière sauvegarde
ls -lht /srv/backups/inventaire/ | head                    # dernières archives
systemctl start inventaire-restore-test.service            # test de restauration à la main
cat /var/log/inventaire-restore-test.log                   # résultat du test
```

**Vérifier une archive :**
```bash
cd /srv/backups/inventaire && sha256sum -c inventaire-AAAAMMJJ-HHMMSS.tar.gz.sha256
```

**Restaurer après une panne :** la procédure complète (copie de l'archive, arrêt des services, restauration des fichiers puis de la base, vérifications) est dans `srv-backup-almalinux/docs/03-restauration.md`. Elle se fait sur une VM de test ou de remplacement, **jamais** sur la production en marche, et jamais avec les adresses `10.20.30.10`/`.20` tant que l'ancien serveur est branché.
Après une restauration : connexion à l'intranet, la dernière commande est présente.

## 4.5 Dépannage rapide

| Symptôme | Cause probable | Où regarder |
|---|---|---|
| « Erreur interne » | Voir le message exact | `storage/logs/php_errors.log` |
| Retour permanent à la page de connexion | Site ouvert en `http://` au lieu de `https://` | Barre d'adresse |
| Employé refusé alors que son mot de passe est bon | Pas dans le bon groupe `GG_` ou la bonne OU | Ligne `[auth]` dans `php_errors.log` |
| `Can't contact LDAP server` | SRV-AD injoignable, port 636, certificat | Ligne `[auth_ldap]`, `openssl s_client -connect srv-ad.inventaire.lan:636` |
| `SQLSTATE[HY000] [2002]` | MariaDB arrêté ou SELinux | `systemctl status mariadb`, `getsebool httpd_can_network_connect_db` |
| Document de plus de 2 Mo refusé | Limite d'envoi de PHP | `php -i \| grep upload_max_filesize` (doit valoir 10M) |
| Le partenaire n'atteint pas l'extranet | Route par défaut de la VM (relevé au test du 16/12) | `ip route` sur SRV-LINUX : passerelle 10.20.30.1 |
| « Impossible de se connecter » en tapant l'adresse sans `https://` | Pas de redirection de HTTP vers HTTPS sur le serveur | Toujours taper `https://` |
| Pas de nouvelle archive sur SRV-BACKUP | Lien du port 1/2 ou 1/4 coupé, ou SRV-LINUX éteint (cas du 16/12 : délai SSH dépassé) | `journalctl -u inventaire-backup.service`, puis `ping 10.20.30.10` |

---

# 5. Windows Server : Active Directory, DNS, DHCP

**SRV-AD** : Windows Server (VM Hyper-V), **10.20.20.10**, domaine **`inventaire.lan`**.
Rôles : **AD DS**, **DNS**, **DHCP**, **AD CS** (certificat pour LDAPS).
Document complet : `docs/ windowserv/window_server.md`.

## 5.1 Ce que l'application attend de l'AD

| Pour | Rangé dans l'OU | Membre direct du groupe |
|---|---|---|
| Employé de l'accueil | `OU=_Accueil` | `GG_acc` |
| Employé de l'atelier | `OU=_Assemblage` | `GG_ass` |
| Employé de la réserve | `OU=_Reserve` | `GG_res` |
| Administrateur de l'appli | `OU=_Admin` | `GG_adm` |
| Partenaire (extranet) | `OU=_Externe` | `GG_externe` **uniquement** |

- Le **groupe** donne le **rôle** dans l'application, l'**OU** donne le **département**. Ils sont relus **à chaque connexion**.
- Le **login Windows** doit être **identique** à l'identifiant enregistré dans l'application.
- Les groupes `GL_*` servent aux partages de fichiers ; l'application les ignore.

> `window_server.md` mentionne encore les anciens noms (`ACC`, `ATL`, `RES`, `GG_ATL`, `GG_ACC`). L'application attend les noms **avec `_`** et les groupes **`GG_acc` / `GG_ass` / `GG_res` / `GG_adm` / `GG_externe`** : à harmoniser avec Aurélien.

## 5.2 Tâches courantes (Utilisateurs et ordinateurs Active Directory)

**Créer un employé**
1. Clic droit sur son OU (ex. `_Accueil`) → **Nouveau → Utilisateur**.
2. Prénom, nom, **nom d'ouverture de session** = son identifiant dans l'application.
3. Mot de passe provisoire, cocher **« L'utilisateur doit changer le mot de passe »**.
4. **Propriétés → Membre de → Ajouter** : son groupe (`GG_acc`…).
5. Le profil itinérant : `\\SRV-AD\Profiles$\%username%` (onglet **Profil**).
6. Sa fiche doit aussi exister dans l'application (table `employe`) avec le **même identifiant**.

> Pour créer beaucoup de comptes d'un coup : le script PowerShell `docs/ windowserv/create_user.ps1`. Il lit `employe.txt` (colonnes séparées par `;`) et demande le mot de passe initial au lancement.

**Changer quelqu'un d'équipe**
1. **Déplacer** le compte dans la nouvelle OU (clic droit → Déplacer).
2. **Membre de** : retirer l'ancien `GG_`, ajouter le nouveau.
3. L'employé se **déconnecte et se reconnecte** à l'intranet → nouveaux droits.

**Réinitialiser un mot de passe / débloquer**
Clic droit sur le compte → **Réinitialiser le mot de passe** (cocher « Déverrouiller le compte » si besoin).

**Désactiver un départ**
Clic droit → **Désactiver le compte**. Il ne peut plus se connecter, ni à Windows ni à l'application. (Ne pas le supprimer : son nom reste dans l'historique des commandes.)

**Créer un compte partenaire**
1. Dans `OU=_Externe` → nouvel utilisateur (login = identifiant prévu dans l'application).
2. Membre de **`GG_externe` uniquement**.
3. **Décocher** « L'utilisateur doit changer le mot de passe » (sinon la connexion à l'extranet est refusée, code `773`).
4. Il doit aussi être enregistré dans l'application (table `partenaire`, rattaché à son **organisation**).

## 5.3 DHCP
Une étendue par VLAN de postes. Les adresses fixes (`.1` à `.99`) sont hors des plages.

| VLAN | Plage | Passerelle | DNS |
|---|---|---|---|
| 40 Accueil | 10.20.40.100 à .200 | 10.20.40.1 | 10.20.20.10 |
| 50 Assemblage | 10.20.50.100 à .200 | 10.20.50.1 | 10.20.20.10 |
| 60 Réserve | 10.20.60.100 à .200 | 10.20.60.1 | 10.20.20.10 |
| 80 Externe | 10.20.80.100 à .200 | 10.20.80.1 | 10.20.20.10 |

Durée des baux : 9 h pour les postes, 4 h pour le VLAN 80. Il n'y a **pas** de DHCP dans les VLAN 10, 20, 30 et 70 (adresses fixes).

Voir les baux : **Outils → DHCP → IPv4 → Étendue → Baux d'adresses**.

## 5.4 DNS
Zone `inventaire.lan`, enregistrements utilisés par les sites :

| Nom | Adresse |
|---|---|
| `intranet.inventaire.lan` | 10.20.30.20 |
| `extranet.inventaire.lan` | 10.20.30.10 |
| `srv-ad.inventaire.lan` | 10.20.20.10 (utilisé pour LDAPS) |
| `srv-backup.inventaire.lan` | 10.20.20.40 (à ajouter sur SRV-AD : présent dans l'export du package, pas encore sur le serveur au 18/12) |

## 5.5 Partages, profils et GPO
- **Fiches de fabrication** : partage `\\SRV-AD\FichesFrabication` (nom réel, avec la faute) → l'atelier (`GL_ass_rw`) et l'administration (`GL_adm_rw`) modifient, l'accueil (`GL_acc_r`) lit.
- **Profils itinérants** : `\\SRV-AD\Profiles$` → chaque employé retrouve son bureau sur n'importe quel poste partagé.
- **GPO `Background`** : fond d'écran commun (`\\srv-ad\FichesFrabication\ITM.jpg`). Au 18/12, elle n'est liée qu'à l'OU `_Accueil` : la lier aussi à `_Assemblage` et `_Reserve` pour qu'elle s'applique partout.

## 5.6 LDAPS (connexion sécurisée de l'application)
L'application vérifie les mots de passe sur **`ldaps://srv-ad.inventaire.lan:636`** (chiffré).
Vérifier sur SRV-AD : `Test-NetConnection localhost -Port 636` → `True`.
Si le certificat de l'autorité (`inventaire-SRV-AD-CA`) est renouvelé, il faut le **réinstaller sur SRV-LINUX** (`docs/ windowserv/window_server.md`, section 12).

## 5.7 Tests rapides depuis un poste

| Test | Commande | Résultat attendu |
|---|---|---|
| Adresse reçue | `ipconfig /all` | IP dans la plage du VLAN, DNS 10.20.20.10 |
| DNS | `nslookup intranet.inventaire.lan` | 10.20.30.20 |
| Domaine | `nltest /dsgetdc:inventaire.lan` | SRV-AD |
| GPO | `gpresult /r` | `Background` appliquée (postes de l'accueil seulement, voir 5.5) |
