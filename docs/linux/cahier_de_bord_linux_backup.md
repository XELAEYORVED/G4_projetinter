# Journal de bord — Mise en service du serveur de sauvegarde

**Projet interdisciplinaire — BAC2 HEH — Groupe 4**

- **Projet :** L'Inventaire
- **Périmètre :** serveur de sauvegarde (SRV-BACKUP, `10.20.20.40`) de SRV-LINUX
- **Période couverte :** 14 au 18 décembre 2026
- **Heure utilisée :** heure locale de Bruxelles (CET). L'horloge de SRV-BACKUP n'est pas synchronisée (voir l'état final) : les heures relevées dans ses journaux peuvent être légèrement décalées.
- **Rédaction du fichier de base :** Tom Huvenne
- **Relecture et corrections :** Nicolas Nauts (18 décembre 2026, détail en fin de document)

Ce journal a été recoupé avec les cahiers de bord de Nicolas (`docs/linux/cahier_de_bord_srv_backup.md`, `docs/switch/cahier_de_bord_switch.md`) : les ajouts qui en viennent sont signalés par « (cahier srv-backup, entrée N) » ou « (cahier du switch, entrée N) ».

---

## 1. Objectif du journal

Dans ce journal, je reprends les étapes que j'ai suivies pour installer et vérifier le serveur de sauvegarde : préparation, essais, problèmes rencontrés, corrections et vérifications. J'ai commencé le lundi 14 décembre 2026 sur SRV-LINUX, où j'ai fait les ajustements nécessaires. J'ai ensuite terminé la configuration sur SRV-BACKUP.

---

## 2. Journal chronologique

| Date | Heure | Étape | Action ou résultat |
|---|---|---|---|
| 14/12/2026 | — | Travail sur SRV-LINUX | J'ai commencé sur le serveur web avec les ajustements de configuration et les premières vérifications. |
| 15/12/2026 | — | Changement d'architecture | J'ai dû m'adapter au changement d'architecture (une seule VM pour l'intranet, l'extranet et la base) et j'ai réorienté le travail vers un serveur de sauvegarde séparé. |
| 16/12/2026 | — | Cadrage | J'ai relevé les informations réelles : serveur web SRV-LINUX `10.20.30.10`, deux sites intranet/extranet, MariaDB locale, serveur de sauvegarde de 30 Go, réseau `10.20.20.0/24`, administration depuis `10.20.10.50`, réseau final sans Internet. Côté switch, le port 1/4 est passé dans le VLAN 20 et quatre règles ACL ont été ajoutées pour SRV-BACKUP : SSH vers `10.20.30.10`, DNS et heure vers SRV-AD (cahier du switch, entrée 22). |
| 16/12/2026 | — | Conception | J'ai défini le principe pull (SRV-BACKUP va chercher les données, SRV-LINUX ne peut pas modifier les copies), le partitionnement du serveur de sauvegarde, l'installation en deux phases et les données à sauvegarder. |
| 16/12/2026 | — | Adaptation de l'export | J'ai adapté l'export aux deux sites réels `/var/www/intranet` et `/var/www/extranet`, à leurs fichiers `app/config/env.php`, aux configurations serveur et aux certificats. |
| 16/12/2026 | — | Préparation des scripts | J'ai préparé les scripts de préparation, de finalisation, de préparation de SRV-LINUX, de récupération et de test de restauration. Après relecture, deux points bloquants ont été corrigés : le fichier d'export n'était pas dans `source/`, et `mariadb-dump -uroot` ne marche que par le socket Unix (cahier srv-backup, entrée 3). |
| 16/12/2026 | 16:22 | Accès sur SRV-LINUX | Le compte `inventaire-backup` et le script `/usr/local/sbin/inventaire-backup-export` ont été installés sur SRV-LINUX (cahier srv-backup, entrée 3). |
| 16/12/2026 | 16:48:09 | Première sauvegarde test | J'ai lancé le service `inventaire-backup.service`. |
| 16/12/2026 | 16:48:24 | Échec réseau | `ssh: connect to host 10.20.30.10 port 22: Connection timed out`. Je n'ai pas réussi à joindre SRV-LINUX depuis le serveur de sauvegarde. |
| 17/12/2026 | 08:01:30 | Nouvelle tentative | Le timer a relancé la sauvegarde. |
| 17/12/2026 | 08:01:45 | Échec réseau | J'ai retrouvé la même erreur de timeout vers `10.20.30.10:22`. |
| 17/12/2026 | 08:30–08:45 | Diagnostic réseau et SSH | J'ai vérifié les adresses, les routes, les clés, les comptes et les restrictions SSH. Cause du timeout : le port 1/2 du switch, celui du PC de SRV-LINUX, n'avait pas de lien. Le VLAN 30 n'ayant aucun autre port actif, l'interface DMZ du switch était `DOWN` et `10.20.30.1` ne répondait pas. Côté SRV-BACKUP, tout était bon : lien sur le port 1/4, deux appareils acceptés, pings vers les passerelles (cahier srv-backup, entrée 4). Une fois le PC de SRV-LINUX allumé et rebranché, le VLAN 30 est revenu. Deuxième problème : le compte `adminweb` était refusé sans sa clé ; la sauvegarde utilise le compte `inventaire-backup` et sa clé dédiée. |
| 17/12/2026 | 08:51:33 | Sauvegarde manuelle | J'ai réussi la sauvegarde : dump de la base, création et enregistrement de l'archive, puis empreinte SHA-256. |
| 17/12/2026 | 08:51:33 | Archive créée | `inventaire-20261217-085133.tar.gz`, 774 942 octets, accompagnée de son fichier `.sha256`. |
| 17/12/2026 | 09:40:58 | Début du test de restauration | J'ai lancé manuellement `inventaire-restore-test.service`. |
| 17/12/2026 | 09:40:59 | Test de restauration réussi | J'ai restauré les données dans `inventaire_restauration_test` et contrôlé 16 tables, `employe` : 36 lignes, `element` : 16 lignes. J'ai ensuite supprimé la base de test et le dossier temporaire. |
| 17/12/2026 | 09:40:59 | Rapport | J'ai retrouvé le résultat dans `/var/log/inventaire-restore-test.log`. |
| 17/12/2026 | — | Vérification de l'empreinte | J'ai utilisé `sha256sum -c` sur l'archive, depuis `/srv/backups/inventaire/` : résultat `Réussi`. Lancée depuis un autre dossier, la commande échoue, car les fichiers `.sha256` contiennent des noms sans chemin (cahier srv-backup, entrée 6). |
| 17/12/2026 | — | Vérification des timers | J'ai vérifié les timers : prochaine sauvegarde le 18/12/2026 à 02:03:35 ; prochain test de restauration le 20/12/2026 à 04:00. |
| 17/12/2026 | 14:28:37 | Deuxième sauvegarde | `inventaire-20261217-142837.tar.gz` (1,2 Mo) (cahier srv-backup, entrée 6). |
| 18/12/2026 | 08:54:08 | Sauvegarde rattrapée | La machine était éteinte à 02:03 : la sauvegarde n'a pas tourné à l'heure prévue. Elle a été rattrapée au démarrage de 08:50, comme prévu par le timer : `inventaire-20261218-085408.tar.gz` (1,2 Mo), avec son empreinte. Trois archives sont présentes, en `root`, mode `600` (cahier srv-backup, entrées 5 et 6). |
| 18/12/2026 | — | Relevé de la configuration | Relevé en lecture, puis en root, depuis PC-ADMIN : SELinux `Enforcing`, timers activés, veille et hibernation désactivées, volume `/srv/backups` de 9 Go (3 % utilisés). Plusieurs problèmes relevés, listés dans l'état final (cahier srv-backup, entrées 5 et 6). |
| 18/12/2026 | — | Documentation | J'ai rédigé le dossier client, la documentation des ajouts sur SRV-LINUX, le bilan post-projet et ce journal de bord. |

---

## 3. Détails des essais

### 3.1 Premier essai — 16 décembre 2026 à 16:48

Commande :

```bash
systemctl start inventaire-backup.service
```

J'ai obtenu un échec avec le code de sortie 1.

Message principal :

```text
ssh: connect to host 10.20.30.10 port 22: Connection timed out
```

J'ai compris que le serveur de sauvegarde n'arrivait pas à établir la connexion TCP vers le port SSH de SRV-LINUX.

### 3.2 Deuxième essai — 17 décembre 2026 à 08:01

Le timer a relancé le service, mais j'ai obtenu la même erreur : timeout vers `10.20.30.10:22`.

### 3.3 Diagnostic et correction

J'ai vérifié les points suivants :

- adresse `10.20.20.40/24` et route par défaut ;
- joignabilité de `10.20.30.10:22` ;
- blocage éventuel par le switch ou par adresse MAC ;
- règle firewalld côté SRV-LINUX ;
- présence du compte `inventaire-backup` ;
- clé publique dans `authorized_keys` ;
- correspondance entre la clé publique et la clé privée ;
- restrictions SSH et pare-feu.

La cause du timeout n'était pas sur SRV-BACKUP : le PC de SRV-LINUX n'avait pas de lien sur le port 1/2 du switch, donc tout le VLAN 30 était coupé. Une fois ce PC allumé et rebranché, et la sauvegarde passée par le compte `inventaire-backup` avec sa clé dédiée, la connexion SSH a fonctionné.

### 3.4 Essai réussi — 17 décembre 2026 à 08:51

Commande :

```bash
systemctl start inventaire-backup.service
```

Cette fois, j'ai obtenu `status=0/SUCCESS`.

Sortie fonctionnelle :

```text
[inventaire-export] Dump de la base inventaire...
[inventaire-export] Création de l'archive (27 chemins)...
[inventaire-backup] Sauvegarde enregistrée...
[inventaire-backup] Empreinte SHA-256...
```

J'ai aussi constaté que le service repassait en `inactive (dead)` après son exécution. C'est normal, car c'est un service `oneshot`.

### 3.5 Test de restauration — 17 décembre 2026 à 09:40

Commande :

```bash
systemctl start inventaire-restore-test.service
```

J'ai obtenu un test réussi.

J'ai effectué les contrôles suivants :

- empreinte SHA-256 vérifiée ;
- archive extraite ;
- dump restauré dans `inventaire_restauration_test` ;
- 16 tables contrôlées ;
- tables principales non vides ;
- base de test et dossier temporaire supprimés.

Le 18/12, `journalctl -u inventaire-restore-test.service` était vide : le journal système n'est pas conservé entre deux redémarrages (pas de `/var/log/journal`), donc il ne garde aucune trace du test du 17/12. La preuve du test est le fichier `/var/log/inventaire-restore-test.log`. **À joindre au rendu : le contenu de ce fichier.**

---

## 4. Incidents et corrections

| Incident | Correction |
|---|---|
| Fichier d'export non trouvé dans `source/` | Le script accepte également le fichier placé à côté du script d'installation. |
| `tar` absent sur SRV-LINUX | Vérification obligatoire avant installation. Installation depuis l'ISO AlmaLinux si nécessaire. |
| Risque de perte de règles firewalld | La règle SSH est ajoutée en runtime et en permanent, sans `firewall-cmd --reload`. |
| MariaDB root inaccessible sans mot de passe | Vérification préalable de la connexion socket. Configuration de `/root/.my.cnf` si nécessaire. |
| Restriction SSH `AllowUsers` / `AllowGroups` | Vérification préalable ; arrêt du script avant toute modification si le compte de sauvegarde serait refusé. |
| Timeout réseau vers `10.20.30.10:22` | Cause : le PC de SRV-LINUX n'avait pas de lien sur le port 1/2, donc le VLAN 30 était coupé. PC allumé et rebranché. |
| `Permission denied (publickey)` | Utilisation du compte `inventaire-backup` et de sa clé dédiée ; vérification de la clé autorisée. |
| PC hôte de la VM en veille | Point de vigilance : la VM SRV-LINUX doit être allumée à l'heure de la sauvegarde. Le 18/12, SRV-BACKUP était aussi éteint à 02:03 : la sauvegarde a été rattrapée au démarrage. |

---

## 5. État final

- Sauvegarde manuelle : validée le 17/12/2026.
- Test de restauration local : validé le 17/12/2026 (preuve : `/var/log/inventaire-restore-test.log`).
- Empreinte SHA-256 : vérifiée le 17/12 sur la première archive.
- Timers : actifs.
- Sauvegarde automatique : le 18/12, rattrapée au démarrage à 08:54 (machine éteinte à 02:03). Trois archives présentes : 17/12 08:51, 17/12 14:28, 18/12 08:54.
- Prochain test de restauration automatique : 20/12/2026 à 04:00.
- Restauration complète sur VM isolée : à réaliser.
- Chiffrement GPG : non activé.
- Copie hors site : non mise en place.
- Disque : `/srv/backups` 9 Go, 3 % utilisés au 18/12, à surveiller.

**Problèmes relevés le 18/12, pas encore corrigés** (cahier srv-backup, entrées 5 et 6) :

- **Matériel :** SRV-BACKUP est une VM Hyper-V, pas un PC physique séparé comme prévu. Si elle tourne sur le même PC que SRV-LINUX, une panne de ce PC emporte à la fois le serveur et ses sauvegardes.
- **Heure :** chrony interroge bien `10.20.20.10`, mais SRV-AD ne répond pas (`Reach 0`) : l'horloge n'est pas synchronisée.
- **Journal système non conservé :** `/var/log/journal` n'existe pas, donc `journalctl` perd tout à chaque redémarrage.
- **SSH :** ouvert à toutes les adresses dans la zone `public` de firewalld (la règle réservée à PC-ADMIN ne sert donc à rien) ; connexion par mot de passe autorisée (`passwordauthentication yes`) ; `root` peut se connecter par clé (`permitrootlogin without-password`). Le switch ne laisse arriver jusqu'au VLAN 20 que PC-ADMIN, mais SRV-AD, dans le même VLAN, peut s'y connecter.
- **Cockpit :** ouvert (port 9090) alors qu'il n'est pas utilisé.
- **MariaDB :** écoute sur toutes les adresses (`0.0.0.0:3306`) alors qu'il ne sert qu'aux tests de restauration. Le pare-feu bloque le port 3306, mais il faudrait `bind-address=127.0.0.1`.
- **Nom d'hôte :** la machine s'appelle `localhost.localdomain`.

---

## 6. Journaux et emplacements

| Élément | Emplacement |
|---|---|
| Journal du service de sauvegarde | `journalctl -u inventaire-backup.service` (effacé à chaque redémarrage tant que le journal n'est pas persistant) |
| Journal du test de restauration | `journalctl -u inventaire-restore-test.service` (même remarque) |
| Rapport de test de restauration | `/var/log/inventaire-restore-test.log` |
| Archives | `/srv/backups/inventaire/` |
| Empreintes SHA-256 | `/srv/backups/inventaire/*.sha256` (à vérifier depuis ce dossier) |
| Journal d'installation de l'accès sur SRV-LINUX | `/var/log/inventaire-backup-source-install.log` |
| Unités et timers | `/etc/systemd/system/inventaire-*` |

---

## 7. Points ouverts

1. Vérifier l'exécution automatique du test de restauration du 20/12 vers 04:00.
2. Vérifier les empreintes des archives du 17/12 14:28 et du 18/12 08:54 (`sha256sum -c` depuis `/srv/backups/inventaire/`).
3. Tester une restauration complète sur une VM isolée.
4. Mettre en place GPG et une copie hors site si le matériel est disponible.
5. Surveiller l'espace disponible dans `/srv/backups`.
6. S'assurer que l'hôte de la VM SRV-LINUX et SRV-BACKUP sont allumés à l'heure planifiée.
7. Corriger les problèmes relevés le 18/12 : journal persistant, SSH (mots de passe, `root`, zone `public`), Cockpit, `bind-address` de MariaDB, NTP, nom d'hôte.

---

## Corrections apportées le 18 décembre 2026 (Nicolas Nauts)

Fichier de base rédigé par Tom Huvenne. Corrections faites à la relecture, sans changer les faits qu'il a relevés :

1. **En-tête :** ajout du groupe, des auteurs, et d'une remarque sur l'horloge non synchronisée de SRV-BACKUP.
2. **« Serveur de sauvegarde physique » :** retiré du cadrage. Au relevé du 18/12, SRV-BACKUP est une VM Hyper-V (ajouté dans l'état final).
3. **Lignes du 14 et du 15/12 :** titres distincts (elles portaient toutes les deux « Début sur SRV-LINUX ») et fautes corrigées.
4. **Cause des timeouts des 16 et 17/12 :** ajoutée. Le PC de SRV-LINUX n'avait pas de lien sur le port 1/2, donc le VLAN 30 était coupé.
5. **Lignes ajoutées au journal :** règles du switch pour SRV-BACKUP (16/12), correction des scripts et installation du compte `inventaire-backup` (16/12), sauvegarde du 17/12 à 14:28, sauvegarde rattrapée du 18/12 à 08:54, relevé du 18/12.
6. **Sauvegarde automatique du 18/12 :** le point ouvert « vérifier la sauvegarde de 02:03 » est fermé (rattrapée à 08:54). Le point « déclenchement automatique à confirmer » est remplacé par ce résultat.
7. **Test de restauration :** ajout de la raison pour laquelle `journalctl` ne le montre plus, et de la preuve à joindre (`/var/log/inventaire-restore-test.log`).
8. **Empreintes :** précision sur le dossier depuis lequel lancer `sha256sum -c`, et point ouvert pour les deux archives non vérifiées.
9. **Problèmes de sécurité et d'exploitation relevés le 18/12 :** ajoutés à l'état final et aux points ouverts.
