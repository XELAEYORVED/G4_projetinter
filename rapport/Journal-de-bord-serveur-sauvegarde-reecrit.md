# Journal de bord — Mise en service du serveur de sauvegarde

**Projet :** L’Inventaire  
**Périmètre :** serveur de sauvegarde de SRV-LINUX  
**Période couverte :** 14 au 18 décembre 2026  
**Heure utilisée :** heure locale de Bruxelles (CET)

---

## 1. Objectif du journal

Dans ce journal, je reprends les étapes que j’ai suivies pour installer et vérifier le serveur de sauvegarde : préparation, essais, problèmes rencontrés, corrections et vérifications. J’ai commencé le lundi 14 décembre 2026 sur SRV-LINUX, où j’ai fait les ajustements nécessaires. J’ai ensuite terminé la configuration sur SRV-BACKUP.

---

## 2. Journal chronologique

| Date | Heure | Étape | Action ou résultat |
|---|---|---|---|
| 14/12/2026 | — | Début sur SRV-LINUX | J’ai commencé sur le serveur web avec les ajustements de configuration et les premières vérifications. J’ai ensuite terminé la mise en place sur SRV-BACKUP. |
| 15/12/2026 | — | Début sur SRV-LINUX | J'ai du m'adapté au changement d'architecture et j'ai fait une première redirection du travail vers un le serveur backup|
| 16/12/2026 | — | Cadrage | J’ai relevé les informations réelles : serveur web SRV-LINUX `10.20.30.10`, deux sites intranet/extranet, MariaDB locale, serveur de sauvegarde physique de 30 Go, réseau `10.20.20.0/24`, administration depuis `10.20.10.50`, réseau final sans Internet. |
| 16/12/2026 | — | Conception | J’ai défini le principe pull, le partitionnement du serveur de sauvegarde, l’installation en deux phases et les données à sauvegarder. |
| 16/12/2026 | — | Adaptation de l’export | J’ai adapté l’export aux deux sites réels `/var/www/intranet` et `/var/www/extranet`, de leurs fichiers `app/config/env.php`, des configurations serveur et des certificats. |
| 16/12/2026 | — | Préparation des scripts | J’ai préparé les scripts de préparation, de finalisation, de préparation de SRV-LINUX, de récupération et de test de restauration. |
| 16/12/2026 | 16:48:09 | Première sauvegarde test | J’ai lancé le service `inventaire-backup.service`. |
| 16/12/2026 | 16:48:24 | Échec réseau | `ssh: connect to host 10.20.30.10 port 22: Connection timed out`. Je n’ai pas réussi à joindre SRV-LINUX depuis le serveur de sauvegarde. |
| 17/12/2026 | 08:01:30 | Nouvelle tentative | Le timer a relancé la sauvegarde. |
| 17/12/2026 | 08:01:45 | Échec réseau | J’ai retrouvé la même erreur de timeout vers `10.20.30.10:22`. |
| 17/12/2026 | 08:30–08:45 | Diagnostic réseau et SSH | J’ai vérifié les adresses, les routes, les clés, les comptes et les restrictions SSH. Le réseau répondait, mais `adminweb` est refusé sans sa clé. |
| 17/12/2026 | 08:51:33 | Sauvegarde manuelle | J’ai réussi la sauvegarde : dump de la base, création et enregistrement de l’archive, puis empreinte SHA-256. |
| 17/12/2026 | 08:51:33 | Archive créée | `inventaire-20261217-085133.tar.gz`, 774 942 octets, accompagnée de son fichier `.sha256`. |
| 17/12/2026 | 09:40:58 | Début du test de restauration | J’ai lancé manuellement `inventaire-restore-test.service`. |
| 17/12/2026 | 09:40:59 | Test de restauration réussi | J’ai restauré les données dans `inventaire_restauration_test` et contrôlé 16 tables, `employe` : 36 lignes, `element` : 16 lignes. J’ai ensuite supprimé la base de test et le dossier temporaire. |
| 17/12/2026 | 09:40:59 | Rapport | J’ai retrouvé le résultat dans `/var/log/inventaire-restore-test.log`. |
| 17/12/2026 | — | Vérification de l’empreinte | J’ai utilisé `sha256sum -c` sur l’archive : résultat `Réussi`. |
| 17/12/2026 | — | Vérification des timers | J’ai vérifié les timers : prochaine sauvegarde le 18/12/2026 à 02:03:35 ; prochain test de restauration le 20/12/2026 à 04:00. |
| 18/12/2026 | — | Documentation | J’ai rédigé le dossier client, la documentation des ajouts sur SRV-LINUX, le bilan post-projet et ce journal de bord. |
| 18/12/2026 | — | Points ouverts | Il me reste à confirmer le déclenchement automatique, à tester une restauration complète sur une VM isolée, à étudier le chiffrement GPG et la copie hors site, et à surveiller le disque. |

---

## 3. Détails des essais

### 3.1 Premier essai — 16 décembre 2026 à 16:48

Commande :

```bash
systemctl start inventaire-backup.service
```

J’ai obtenu un échec avec le code de sortie 1.

Message principal :

```text
ssh: connect to host 10.20.30.10 port 22: Connection timed out
```

J’ai compris que le serveur de sauvegarde n’arrivait pas à établir la connexion TCP vers le port SSH de SRV-LINUX.

### 3.2 Deuxième essai — 17 décembre 2026 à 08:01

Le timer a relancé le service, mais j’ai obtenu la même erreur : timeout vers `10.20.30.10:22`.

### 3.3 Diagnostic et correction

J’ai vérifié les points suivants :

- adresse `10.20.20.40/24` et route par défaut ;
- joignabilité de `10.20.30.10:22` ;
- blocage éventuel par le switch ou par adresse MAC ;
- règle firewalld côté SRV-LINUX ;
- présence du compte `inventaire-backup` ;
- clé publique dans `authorized_keys` ;
- correspondance entre la clé publique et la clé privée ;
- restrictions SSH et pare-feu.

Après ces corrections, j’ai réussi à établir la connexion SSH avec le compte `inventaire-backup`.

### 3.4 Essai réussi — 17 décembre 2026 à 08:51

Commande :

```bash
systemctl start inventaire-backup.service
```

Cette fois, j’ai obtenu `status=0/SUCCESS`.

Sortie fonctionnelle :

```text
[inventaire-export] Dump de la base inventaire...
[inventaire-export] Création de l'archive (27 chemins)...
[inventaire-backup] Sauvegarde enregistrée...
[inventaire-backup] Empreinte SHA-256...
```

J’ai aussi constaté que le service repassait en `inactive (dead)` après son exécution. C’est normal, car c’est un service `oneshot`.

### 3.5 Test de restauration — 17 décembre 2026 à 09:40

Commande :

```bash
systemctl start inventaire-restore-test.service
```

J’ai obtenu un test réussi.

J’ai effectué les contrôles suivants :

- empreinte SHA-256 vérifiée ;
- archive extraite ;
- dump restauré dans `inventaire_restauration_test` ;
- 16 tables contrôlées ;
- tables principales non vides ;
- base de test et dossier temporaire supprimés.

---

## 4. Incidents et corrections

| Incident | Correction |
|---|---|
| Fichier d’export non trouvé dans `source/` | Le script accepte également le fichier placé à côté du script d’installation. |
| `tar` absent sur SRV-LINUX | Vérification obligatoire avant installation. Installation depuis l’ISO AlmaLinux si nécessaire. |
| Risque de perte de règles firewalld | La règle SSH est ajoutée en runtime et en permanent, sans `firewall-cmd --reload`. |
| MariaDB root inaccessible sans mot de passe | Vérification préalable de la connexion socket. Configuration de `/root/.my.cnf` si nécessaire. |
| Restriction SSH `AllowUsers` / `AllowGroups` | Vérification préalable ; arrêt du script avant toute modification si le compte de sauvegarde serait refusé. |
| Timeout réseau | Vérification de l’adresse, de la route, du switch, de l’ACL et du pare-feu. |
| `Permission denied (publickey)` | Utilisation du compte `inventaire-backup` et de sa clé dédiée ; vérification de la clé autorisée. |
| PC hôte de la VM en veille | Point de vigilance : la VM SRV-LINUX doit être allumée à l’heure de la sauvegarde. |

---

## 5. État final

- Sauvegarde manuelle : validée le 17/12/2026.
- Test de restauration local : validé le 17/12/2026.
- Empreinte SHA-256 : vérifiée.
- Timers : actifs.
- Prochaine sauvegarde automatique planifiée : 18/12/2026 à 02:03:35.
- Prochain test de restauration automatique : 20/12/2026 à 04:00.
- Déclenchement automatique sur plusieurs jours : à confirmer.
- Restauration complète sur VM isolée : à réaliser.
- Chiffrement GPG : non activé.
- Copie hors site : non mise en place.
- Disque : occupation à surveiller.

---

## 6. Journaux et emplacements

| Élément | Emplacement |
|---|---|
| Journal du service de sauvegarde | `journalctl -u inventaire-backup.service` |
| Journal du test de restauration | `journalctl -u inventaire-restore-test.service` |
| Rapport de test de restauration | `/var/log/inventaire-restore-test.log` |
| Archives | `/srv/backups/inventaire/` |
| Empreintes SHA-256 | `/srv/backups/inventaire/*.sha256` |
| Journal d’installation de l’accès sur SRV-LINUX | `/var/log/inventaire-backup-source-install.log` |
| Unités et timers | `/etc/systemd/system/inventaire-*` |

---

## 7. Points ouverts

1. Vérifier le résultat de la sauvegarde automatique du 18/12 vers 02:03.
2. Vérifier l’exécution automatique du test de restauration du 20/12 vers 04:00.
3. Tester une restauration complète sur une VM isolée.
4. Mettre en place GPG et une copie hors site si le matériel est disponible.
5. Surveiller l’espace disponible dans `/srv/backups`.
6. S’assurer que l’hôte de la VM est allumé à l’heure planifiée.
