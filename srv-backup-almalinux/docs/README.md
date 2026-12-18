# Documentation — sauvegarde et restauration de L'Inventaire

## Vue d'ensemble

Le serveur de sauvegarde est une **machine physique AlmaLinux** à l'adresse
**`10.20.20.40/24`**, avec un disque de 30 Go. Il sauvegarde **SRV-LINUX**
(`10.20.30.10`), le serveur qui héberge l'extranet, l'intranet et la base
MariaDB locale. Le switch n'autorise que `10.20.30.10` en SSH depuis le
serveur de sauvegarde ; `10.20.30.20` est bloqué.

Le modèle retenu est un modèle **pull** : c'est le serveur de sauvegarde qui ouvre
une session SSH vers SRV-LINUX, récupère une archive complète, la vérifie, la
stocke et la purge. Sur SRV-LINUX, le compte SSH dédié ne peut exécuter qu'une
seule commande d'export.

```text
Demande planifiée (systemd, 02:00)
        │
        ▼
Serveur de sauvegarde 10.20.20.40
        │  ssh -i clé inventaire-backup@10.20.30.10
        ▼
SRV-LINUX : commande forcée sudo /usr/local/sbin/inventaire-backup-export
        │  MariaDB dump + tar.gz vers stdout
        ▼
Serveur de sauvegarde : /srv/backups/inventaire/inventaire-AAAA-MM-JJ-HHMMSS.tar.gz
```

## Fiches

1. [01-politique-sauvegarde.md](01-politique-sauvegarde.md) — périmètre, fréquence, emplacement, rétention, cible de test, sécurité.
2. [02-installation.md](02-installation.md) — installation du serveur de sauvegarde et préparation de SRV-LINUX.
3. [03-restauration.md](03-restauration.md) — test de restauration et procédure de récupération complète.
4. [04-depannage.md](04-depannage.md) — diagnostics, tests des accès SSH, erreurs courantes.
5. [05-partitionnement-serveur-sauvegarde.md](05-partitionnement-serveur-sauvegarde.md) — plan de partitionnement 30 Go et installation en deux phases.

## Fichiers importants

| Chemin | Rôle |
|---|---|
| `prepare-backup-server.sh` | phase 1 : préparation avec Internet (paquets, clé, services) |
| `finalize-backup-server-network.sh` | phase 2 : réseau final, pare-feu, NTP, activation des timers |
| `install-backup-source.sh` | préparation de SRV-LINUX (compte SSH + commande forcée) |
| `server/inventaire-backup-pull.sh.tmpl` | script de récupération/stockage (rendu à l'installation) |
| `server/inventaire-restore-test.sh` | test de restauration sur base locale de test |
| `source/inventaire-backup-export.sh` | commande exécutée sur SRV-LINUX pour produire l'archive |
| `server/systemd/` | services et timers systemd |

## Résumé de la politique

- **Fréquence** : sauvegarde tous les jours à 02:00 ; test de restauration chaque
  dimanche à 04:00.
- **Emplacement** : `/srv/backups/inventaire` sur `10.20.20.40`, accessible
  uniquement à root.
- **Rétention** : 30 jours.
- **Cible de test** : base MariaDB locale `inventaire_restauration_test` +
  dossier temporaire sur le serveur de sauvegarde ; rien n'est écrit sur
  SRV-LINUX.
- **Administration** : SSH uniquement depuis PC-ADMIN `10.20.10.50`.
- **Archives** : non chiffrées par défaut (GPG recommandé) ; pas de copie hors
  site possible sur ce réseau.
