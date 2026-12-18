# Bilan post-projet — Serveur de sauvegarde de L’Inventaire

**Version :** 1.0  
**Date :** 18 décembre 2026  
**Périmètre :** mise en place du serveur de sauvegarde de SRV-LINUX  
**Statut :** sauvegarde et test de restauration validés manuellement ; déclenchement automatique à confirmer

---

## 1. Objet du bilan

Dans ce bilan, je reprends ce que j’ai fait pour mettre en place le serveur de sauvegarde de L’Inventaire. Je présente mes objectifs, ce que j’ai installé, les résultats de mes tests, les difficultés rencontrées et ce que je pourrais encore améliorer.

Je n’ai pas réinstallé le serveur web **SRV-LINUX** (`10.20.30.10`). Il héberge déjà l’intranet, l’extranet et leur base MariaDB locale. Pour les sauvegardes, j’ai utilisé une autre machine physique, **SRV-BACKUP** (`10.20.20.40`), avec un disque de 30 Go.

---

## 2. Objectifs fixés

Avec ce projet, je voulais :

- sauvegarder automatiquement la base et les fichiers des deux sites ;
- conserver un historique des archives ;
- vérifier périodiquement la capacité de restauration ;
- isoler les sauvegardes du serveur web ;
- limiter les accès au strict nécessaire ;
- fonctionner sur un réseau final sans Internet ;
- documenter l’installation, les procédures et les limites.

J’ai dû respecter les contraintes suivantes :

- administrateur autorisé : PC-ADMIN `10.20.10.50` ;
- source autorisée : `10.20.30.10` en SSH ;
- réseau final sans Internet ;
- durée de conservation demandée : 30 jours ;
- aucune clé GPG fournie ;
- aucune copie hors site possible sur le réseau final.

---

## 3. Ce qui a été livré

### 3.1 Serveur de sauvegarde

- machine physique AlmaLinux avec disque de 30 Go ;
- partitionnement prévu avec volumes séparés :
  - `/boot/efi`, `/boot`, swap ;
  - `/`, `/var`, `/home`, `/tmp` ;
  - `/var/lib/mysql` pour la base de test locale ;
  - `/srv/backups` pour les archives, avec des options restrictives ;
- installation en deux phases :
  1. préparation avec Internet ;
  2. finalisation sur le réseau définitif ;
- configuration de l’adresse `10.20.20.40/24`, de la passerelle `10.20.20.1` et du DNS `10.20.20.10` ;
- synchronisation de l’heure via `10.20.20.10` ;
- pare-feu n’autorisant l’administration SSH que depuis `10.20.10.50` ;
- désactivation de la veille.

### 3.2 Accès de sauvegarde sur SRV-LINUX

Sur SRV-LINUX, j’ai ajouté :

- compte dédié `inventaire-backup`, sans mot de passe utilisable ;
- clé publique du serveur de sauvegarde dans `authorized_keys` ;
- clé privée conservée uniquement sur le serveur de sauvegarde ;
- restrictions de la clé :
  - `from="10.20.20.40"` ;
  - `restrict` ;
  - commande forcée ;
- commande d’export installée dans `/usr/local/sbin/inventaire-backup-export` ;
- règle `sudoers` limitée à cette seule commande ;
- règle firewalld autorisant SSH depuis `10.20.20.40`.

Je n’ai modifié aucun code de l’intranet ou de l’extranet.

### 3.3 Sauvegarde

- sauvegarde complète quotidienne à **02:00** ;
- archive comprenant :
  - le dump MariaDB de la base `inventaire` ;
  - les deux sites `/var/www/intranet` et `/var/www/extranet` ;
  - les configurations, certificats et éléments de remise en service ;
- exclues : les journaux `storage/logs` ;
- archive nommée `inventaire-AAAAMMJJ-HHMMSS.tar.gz` ;
- empreinte SHA-256 associée ;
- rétention de 30 jours.

### 3.4 Test de restauration

- test hebdomadaire le **dimanche à 04:00** ;
- restauration de la dernière archive dans la base locale `inventaire_restauration_test` ;
- contrôle de toutes les tables et des tables `employe` et `element` ;
- suppression de la base de test et des fichiers temporaires ;
- journal : `/var/log/inventaire-restore-test.log`.

### 3.5 Documentation

- dossier client sur le fonctionnement et les sécurités ;
- documentation des ajouts sur SRV-LINUX ;
- journal de bord ;
- scripts et README du paquet de sauvegarde.

---

## 4. Architecture retenue

```text
SRV-LINUX 10.20.30.10                      SRV-BACKUP 10.20.20.40
┌─────────────────────┐                    ┌──────────────────────┐
│ Intranet             │                    │ Timer 02:00          │
│ Extranet             │  SSH 22, clé       │ Sauvegarde           │
│ MariaDB locale       │ <──────────────────│ Archives /srv/backups│
│ Compte dédié         │  export tar.gz     │ Test dimanche 04:00  │
└─────────────────────┘                    └──────────────────────┘
```

J’ai choisi que le serveur de sauvegarde **récupère** lui-même les données. Ainsi, le serveur web ne peut pas accéder aux archives ni les supprimer.

---

## 5. Validation réalisée

Le 17 décembre 2026, j’ai effectué mes vérifications et obtenu les résultats suivants :

| Test | Résultat |
|---|---|
| Sauvegarde manuelle | Réussie le 17/12/2026 à 08:51:33 |
| Archive créée | `inventaire-20261217-085133.tar.gz`, 774 942 octets |
| Empreinte SHA-256 | Vérifiée avec succès |
| Test de restauration | Réussi le 17/12/2026 à 09:40:59 |
| Base de test | `inventaire_restauration_test` |
| Tables restaurées | 16 tables contrôlées |
| Données de contrôle | `employe` : 36 lignes ; `element` : 16 lignes |
| Nettoyage | Base de test et dossier temporaire supprimés |
| Timer de sauvegarde | Actif ; prochaine exécution affichée le 18/12/2026 à 02:03:35 |
| Timer de test | Actif ; prochaine exécution le 20/12/2026 à 04:00 |
| État du service | Dernière exécution terminée avec `status=0/SUCCESS` |

J’ai constaté que le service affichait `inactive (dead)` après une exécution. C’est normal pour un service de type `oneshot`.

**Point à confirmer :** je dois encore vérifier le déclenchement automatique prévu à 02:00, en regardant le journal et les nouvelles archives. J’ai validé le lancement manuel des scripts, mais pas encore leur exécution automatique sur plusieurs jours.

Je n’ai pas encore réalisé de restauration complète sur une VM isolée. J’ai seulement validé le test local de la base et des fichiers.

---

## 6. Incidents rencontrés et corrections

| Incident | Cause | Traitement |
|---|---|---|
| Chemin d’export introuvable | Script attendu dans `source/`, fichier placé à côté | Le script accepte maintenant les deux emplacements |
| `tar` absent sur SRV-LINUX | Paquet non installé sur le serveur web | Vérification obligatoire avant installation ; installation depuis l’ISO |
| `firewall-cmd --reload` risquait d’effacer des règles runtime | Rechargement complet de firewalld | Règle ajoutée en runtime et en permanent, sans rechargement |
| Connexion MariaDB root impossible | Root MariaDB n’acceptait pas la connexion socket | Vérification préalable ; configuration de `/root/.my.cnf` si nécessaire |
| Risque de blocage par `AllowUsers` / `AllowGroups` | Restriction SSH sur SRV-LINUX | Vérification préalable et arrêt propre du script |
| `Connection timed out` vers `10.20.30.10` | Réseau, MAC, route ou pare-feu | Contrôle de l’adresse, de la route, du switch et du pare-feu |
| `Permission denied (publickey)` | Mauvaise clé ou compte non autorisé | Utilisation du compte `inventaire-backup` et de sa clé dédiée |
| Avertissement sur la veille du PC hôte | La VM SRV-LINUX peut être arrêtée si son hôte dort | Point de vigilance documenté ; hôte à laisser allumé |

---

## 7. Sécurité mise en place

- Séparation physique entre le serveur web et les sauvegardes.
- Modèle pull : le serveur web ne peut pas supprimer les copies.
- Compte SSH dédié, mot de passe verrouillé.
- Authentification par clé uniquement.
- Clé privée conservée sur le serveur de sauvegarde uniquement.
- Commande forcée et `restrict` dans `authorized_keys`.
- Restriction de la clé à l’adresse `10.20.20.40`.
- Règle `sudoers` limitée à la commande d’export.
- Pare-feu du serveur de sauvegarde limité au poste d’administration.
- ACL du switch limitant les flux.
- Réseau final sans Internet.
- Archives et dossier en droits restrictifs.
- Vérification SHA-256.
- Test de restauration automatique.
- Désactivation de la veille.
- Journalisation des sauvegardes et des tests.

---

## 8. Limites et risques

- Perte maximale de données : **24 heures**.
- Pas de copie hors site.
- Pas de chiffrement GPG des archives.
- Disque de 30 Go limité pour 30 jours d’archives.
- La sauvegarde automatique exige que SRV-LINUX et son hôte soient allumés à 02:00.
- Le test de restauration ne valide pas l’application de bout en bout.
- La restauration complète sur une cible isolée reste à tester.
- Active Directory non inclus dans cette sauvegarde.
- Les archives contiennent des secrets et des données personnelles ; l’accès au serveur de sauvegarde doit être strictement limité.
- Le déclenchement automatique du timer n’était pas encore prouvé par une exécution complète au moment du bilan.

---

## 9. Ce qui a bien fonctionné

- La séparation des rôles entre serveur web et serveur de sauvegarde.
- Le modèle pull et l’accès SSH par clé dédiée.
- La vérification des prérequis avant modification du serveur web.
- La détection et la correction des problèmes de chemin, de `tar`, de MariaDB et de SSH.
- La vérification de l’archive et de son empreinte.
- Le test de restauration local avec contrôle des tables.
- La présence des journaux et la possibilité de diagnostiquer les échecs.

---

## 10. Améliorations recommandées

1. Confirmer le déclenchement automatique sur plusieurs jours.
2. Mettre en place une copie hors site chiffrée (disque USB ou autre support).
3. Ajouter le chiffrement GPG des archives avec une clé publique fournie.
4. Étudier LUKS pour le volume des archives.
5. Ajouter une supervision ou une alerte en cas d’échec de sauvegarde.
6. Tester une restauration complète sur une VM isolée.
7. Vérifier régulièrement l’occupation de `/srv/backups`.
8. Laisser l’hôte de la VM SRV-LINUX allumé à l’heure de la sauvegarde.
9. Prévoir des fenêtres de maintenance pour les mises à jour, le réseau final n’ayant pas Internet.

---

## 11. Conclusion

J’ai réussi à faire fonctionner la sauvegarde manuelle et le test de restauration local. Je peux sauvegarder l’intranet, l’extranet et leur base, avec une empreinte SHA-256 et un mécanisme de test.

J’ai mis en place les protections principales : séparation des machines, modèle pull, clé SSH dédiée, commande forcée, pare-feu et contrôle réseau. J’ai aussi identifié les limites : sauvegarde quotidienne et non continue, pas de copie hors site ni de chiffrement GPG, et espace disque limité.

Pour la suite, je dois d’abord confirmer le déclenchement automatique. Ensuite, je voudrais mieux protéger les archives et tester une restauration complète.
