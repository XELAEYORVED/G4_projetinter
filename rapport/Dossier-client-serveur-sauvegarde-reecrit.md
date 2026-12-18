# Dossier client — Le serveur de sauvegarde de L’Inventaire

**Version :** 1.0  
**Date :** 18 décembre 2026  
**Objet :** fonctionnement du serveur de sauvegarde et sécurités mises en place

---

## 1. En bref

J’ai mis en place pour L’Inventaire un **serveur de sauvegarde dédié**, séparé du serveur web. Je l’ai configuré pour sauvegarder automatiquement :

- la base de données MariaDB de l’application ;
- les deux sites, l’intranet et l’extranet, ainsi que leurs fichiers de configuration ;
- les éléments techniques nécessaires à une remise en service (configuration serveur, certificats, accès de sauvegarde).

J’ai mis en place les éléments suivants :

- une **sauvegarde complète chaque nuit à 02:00** ;
- un **test de restauration chaque dimanche à 04:00** ;
- une **conservation des archives pendant 30 jours** ;
- une vérification d’intégrité par empreinte **SHA-256** ;
- un **journal** permettant de connaître la date et le résultat des sauvegardes et des tests.

J’ai utilisé une machine physique AlmaLinux dédiée, sur le réseau interne. Sur le réseau final, elle n’a pas d’accès Internet.

---

## 2. Architecture simplifiée

```text
              Réseau interne sécurisé

   SRV-LINUX                                SRV-BACKUP
   10.20.30.10                              10.20.20.40
   Serveur web                              Serveur de sauvegarde
   ┌───────────────────┐                    ┌──────────────────────┐
   │ Intranet          │                    │ Sauvegarde 02:00     │
   │ Extranet          │  SSH port 22       │ Test 04:00           │
   │ MariaDB locale    │ <──────────────────│ Archives 30 jours    │
   │ Compte dédié      │   clé SSH          │ Base de test locale  │
   └───────────────────┘                    └──────────────────────┘
```

J’ai choisi le **modèle pull** : le serveur de sauvegarde se connecte lui-même au serveur web pour récupérer les données. De cette façon, le serveur web n’a pas accès aux archives et ne peut pas les supprimer.

---

## 3. Comment se déroule une sauvegarde

1. Le serveur de sauvegarde se connecte à SRV-LINUX avec une **clé SSH dédiée**, via le compte `inventaire-backup`.
2. Ce compte ne peut exécuter qu’une seule commande : l’export de sauvegarde.
3. L’export produit :
   - un dump complet de la base MariaDB ;
   - une archive des deux sites et de leurs fichiers de configuration ;
   - les éléments techniques utiles à la restauration.
4. L’archive est transférée directement vers le serveur de sauvegarde.
5. Le serveur de sauvegarde vérifie le format, enregistre l’archive dans `/srv/backups/inventaire` et calcule son empreinte SHA-256.
6. Les archives de plus de 30 jours sont supprimées automatiquement.

J’ai exclu les journaux applicatifs (`storage/logs`), car ils ne servent pas à restaurer les données fonctionnelles.

---

## 4. Comment se déroule le test de restauration

J’ai programmé un test de restauration chaque dimanche à **04:00**. Pendant ce test, le serveur de sauvegarde :

1. prend la dernière archive ;
2. vérifie l’empreinte SHA-256 ;
3. extrait l’archive ;
4. importe le dump dans une base MariaDB locale de test, `inventaire_restauration_test` ;
5. contrôle la présence des tables et de données dans les tables principales ;
6. supprime la base de test et les fichiers temporaires.

Je fais ce test sans toucher à la base de production. Il me permet de vérifier que la sauvegarde peut réellement être utilisée. Je retrouve le résultat dans :

```text
/var/log/inventaire-restore-test.log
```

---

## 5. Sécurités mises en place

| Mesure | Effet pour le client |
|---|---|
| Serveur de sauvegarde dédié, distinct du serveur web | Les copies ne sont pas stockées sur le serveur qui héberge les sites |
| Modèle pull | Le serveur web ne peut pas supprimer les archives |
| Compte SSH dédié `inventaire-backup` | Pas d’utilisation du compte administrateur pour la sauvegarde |
| Clé SSH obligatoire, mot de passe verrouillé | Pas de mot de passe à stocker ou à transmettre |
| Commande forcée dans `authorized_keys` | Le compte ne peut lancer que l’export, pas un shell |
| Restriction `from="10.20.20.40"` | La clé n’est utilisable que depuis le serveur de sauvegarde |
| Pare-feu du serveur de sauvegarde | SSH uniquement depuis le poste d’administration |
| ACL du switch | Seuls les flux strictement nécessaires sont autorisés |
| Réseau final sans Internet | Les données restent dans l’environnement interne |
| Archive et dossier en droits restrictifs | Seul root peut lire les sauvegardes |
| Empreinte SHA-256 | Toute corruption d’archive peut être détectée |
| Test de restauration automatique | La capacité de restauration est vérifiée régulièrement |
| Volumes séparés | Une saturation de la base ou des journaux ne bloque pas tout le serveur |
| Désactivation de la veille | Le serveur ne s’endort pas avant les sauvegardes planifiées |
| Journal dédié | Les sauvegardes et les tests sont traçables |

Je garde l’accès au serveur de sauvegarde limité, car mes archives contiennent des données sensibles : le dump de la base, des fichiers de configuration et des certificats.

---

## 6. Ce que le service garantit

- Une sauvegarde automatique quotidienne des données et des fichiers du serveur web.
- Une conservation de 30 jours.
- Une vérification d’intégrité des archives.
- Un test régulier de restauration.
- Une traçabilité des exécutions et des résultats.
- Une séparation entre le serveur web et les sauvegardes.
- Une restauration manuelle possible à partir de l’archive.

---

## 7. Limites connues

- **Perte maximale de données : 24 heures.** La sauvegarde est complète une fois par jour, sans journal binaire en continu.
- **Pas de copie hors site.** Le réseau final ne permet pas d’envoyer les archives à l’extérieur.
- **Pas de chiffrement GPG activé.** Les archives sont protégées par les droits d’accès et l’isolation du serveur, mais elles ne sont pas chiffrées avec une clé GPG.
- **Disque de 30 Go limité.** La rétention de 30 jours doit être surveillée.
- **Le test de restauration ne valide pas l’application de bout en bout.** Il valide la base et les fichiers, pas le parcours utilisateur complet.
- **La sauvegarde automatique dépend de la disponibilité du serveur web à 02:00.** Si la VM ou son hôte est éteint ou en veille, la sauvegarde échoue.
- **La restauration est une procédure manuelle.** Elle doit être testée sur une cible isolée avant une remise en service réelle.
- **Active Directory non sauvegardé.** La restauration de SRV-LINUX ne remplace pas la sauvegarde du domaine AD.

---

## 8. Validation réalisée

Le 17 décembre 2026, j’ai effectué les vérifications suivantes :

- sauvegarde manuelle réussie à **08:51:33** ;
- archive `inventaire-20261217-085133.tar.gz` de 774 942 octets ;
- empreinte SHA-256 vérifiée ;
- test de restauration réussi à **09:40:59** ;
- 16 tables restaurées, dont `employe` (36 lignes) et `element` (16 lignes) ;
- base de test et dossier temporaire supprimés après le test.

À ce moment-là, j’avais les prochaines exécutions prévues suivantes :

- sauvegarde automatique : **18/12/2026 à 02:03** ;
- test de restauration automatique : **20/12/2026 à 04:00**.

---

## 9. Recommandations

1. Vérifier chaque semaine le journal des sauvegardes et le rapport de test.
2. S’assurer que l’hôte de la VM SRV-LINUX reste allumé à l’heure de la sauvegarde.
3. Surveiller l’occupation de `/srv/backups` et agrandir le volume si nécessaire.
4. Mettre en place une copie hors site chiffrée (disque USB ou autre support contrôlé).
5. Ajouter le chiffrement GPG des archives dès qu’une clé publique pourra être fournie.
6. Tester périodiquement une restauration complète sur une machine isolée.
7. Prévoir une fenêtre de maintenance pour les mises à jour de sécurité, le réseau final n’ayant pas Internet.

---

## 10. Conclusion

Avec ce système, j’ai mis en place une sauvegarde quotidienne que je peux vérifier et tester, tout en séparant les archives du serveur web. J’ai sécurisé l’ensemble avec le modèle pull, une clé SSH limitée à une seule commande, le pare-feu, le contrôle réseau et un test de restauration automatique.

J’ai aussi noté les limites : la sauvegarde est quotidienne et non continue, je n’ai pas de copie hors site ni de chiffrement GPG, et le disque de 30 Go reste limité. Je pourrai améliorer ces points par la suite.
