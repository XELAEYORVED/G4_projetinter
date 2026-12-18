# Cahier de bord : srv-backup (SRV-BACKUP)

Auteur : Nicolas Nauts, groupe 4.

Serveur AlmaLinux de sauvegarde, en `10.20.20.40` (VLAN 20, port 1/4 du switch). Il va chercher chaque nuit une copie de ServerWeb. Les scripts et la doc détaillée de la sauvegarde sont ceux de Tom, sur la branche `srv_backup` : dossier `srv-backup-almalinux/`. Ce cahier ne les recopie pas.

Documents liés : [documentation technique](documentation_technique_linux.md), [cahier de bord de ServerWeb](cahier_de_bord_serverweb.md), [cahier de bord du switch](../switch/cahier_de_bord_switch.md) (entrée 22).

## Mercredi 16 décembre 2026

### 1. Un serveur de sauvegarde à part, dans le VLAN 20

- **Choix :** sauvegarder ServerWeb sur une machine séparée, pas sur le PC de SRV-AD. Elle est en `10.20.20.40`, dans le VLAN des serveurs internes et **pas dans la DMZ** : si l'extranet est piraté, l'attaquant ne doit pas pouvoir atteindre les copies. C'est srv-backup qui ouvre la connexion vers ServerWeb (il « tire » les données), en SSH sur `10.20.30.10`.
- **Problème :** le port 1/4 était un port d'administration libre du VLAN 10, désactivé. Il n'y avait aucune règle ACL pour ce serveur.
- **Résolution :** côté switch, le port 1/4 est passé dans le VLAN 20, avec deux appareils maximum. Quatre règles autorisent SSH vers `10.20.30.10`, ainsi que le DNS et l'heure vers SRV-AD. Le reste est bloqué. Détail dans `docs/switch/config_switch.md`, étape 9.

### 2. Questions de l'équipe sur la sauvegarde

- **Problème :** la personne qui installe le serveur avait deux séries de questions : adresse, nom, passerelle, sources à sauvegarder, réseau temporaire pour installer les paquets.
- **Résolution :** réponses envoyées dans `reponses_srv_backup.md` (fichier local) :
  - sauvegarder par `10.20.30.10`, car le switch bloque `10.20.30.20` ;
  - brancher sur le port 1/4 ;
  - désactiver la mise en veille ;
  - mettre l'adresse fixe avec `nmcli`.

### 3. Vérification du paquet d'installation

- **Choix :** relire les scripts de la branche `srv_backup` avant de les lancer sur ServerWeb, sans les exécuter.
- **Problème :** plusieurs points bloquants ont été relevés le 16/12 après-midi :
  - `install-backup-source.sh` cherchait l'export dans `source/`, alors que le fichier était à côté du script ;
  - `mariadb-dump -uroot` sans mot de passe ne marche que si `root` passe par le socket Unix.
- **Résolution :** Tom a publié une nouvelle version (`srv-backup-almalinux/`). Sur ServerWeb, le compte `inventaire-backup` et le script `/usr/local/sbin/inventaire-backup-export` ont été installés le 16/12 à 16 h 22.

## Jeudi 17 décembre 2026

### 4. srv-backup ne joint pas `10.20.30.1`

- **Problème :** depuis srv-backup, le ping vers `10.20.30.1` ne passait pas.
- **Résolution :** srv-backup n'était pas en cause. Le port 1/2, celui de ServerWeb, n'avait pas de lien : le seul port du VLAN 30 étant éteint, l'interface DMZ du switch était `DOWN`. Côté srv-backup, le switch voyait un lien sur le port 1/4 dans le VLAN 20, ses 2 appareils acceptés, et ses pings vers les passerelles. Une fois le PC de ServerWeb allumé et rebranché, le VLAN 30 est revenu.

## Vendredi 18 décembre 2026

### 5. Relevé de la configuration et première sauvegarde vérifiée

- **Choix :** relevé en lecture seule, en SSH avec le compte `admin` (sans `sudo`), depuis PC-ADMIN.
- **Ce qui est bon :**
  - AlmaLinux 10.3, adresse `10.20.20.40/24`, passerelle `10.20.20.1`, DNS `10.20.20.10` ;
  - SELinux `Enforcing` ; sshd, firewalld, chronyd et auditd actifs ;
  - veille et hibernation désactivées (`sleep`, `suspend` et `hibernate` sont `masked`) ;
  - un volume séparé pour les copies, `/srv/backups` (9 Go, 3 % utilisés) ;
  - les timers `inventaire-backup.timer` (tous les jours à 2 h, rattrapé au démarrage) et `inventaire-restore-test.timer` (dimanche à 4 h) sont activés ;
  - **sauvegarde réussie le 18/12 à 8 h 54**, rattrapée au démarrage de 8 h 50 : dump de la base et archive de 27 chemins, `inventaire-20261218-085408.tar.gz` (1,2 Mo), avec son empreinte SHA-256.
- **Problèmes relevés, pas encore corrigés :**
  - **l'heure n'est pas synchronisée** : chrony interroge bien `10.20.20.10`, mais SRV-AD ne répond pas (`Reach 0`). Le service de temps de Windows ne joue sans doute pas le rôle de serveur NTP ;
  - **pas de nom d'hôte** : la machine s'appelle `localhost.localdomain`. Les journaux et l'invite ne disent pas de quel serveur il s'agit ;
  - **MariaDB écoute sur toutes les adresses** (`0.0.0.0:3306`). Il sert aux tests de restauration et doit rester local (`bind-address=127.0.0.1`). Le pare-feu le bloque (entrée 6) ;
  - **aucune trace d'un test de restauration dans `journalctl`** : le journal de `inventaire-restore-test.service` est vide. Le rapport du 4 janvier demande le résultat de la restauration (voir l'entrée 6 : le test a bien été lancé à la main le 17/12) ;
  - c'est une **VM Hyper-V**, pas un PC physique séparé comme prévu dans le plan. Si elle tourne sur le même PC que ServerWeb, une panne de ce PC emporte à la fois le serveur et ses sauvegardes.

### 6. Vérifications en root

- **Choix :** Nicolas a lancé en root les commandes de lecture de la documentation technique (section 6), puis il en a transmis les résultats.
- **Ce qui est bon :**
  - aucun fichier dans `/etc/sudoers.d/` : seul `admin` (groupe `wheel`) a les droits `sudo` ;
  - le port 3306 de MariaDB n'est pas ouvert dans le pare-feu : la base de test n'est pas joignable depuis le réseau ;
  - **trois sauvegardes** sont présentes dans `/srv/backups/inventaire/`, toutes en `root`, mode `600` :

    | Archive | Taille |
    |---|---|
    | `inventaire-20261217-085133.tar.gz` | 757 Ko |
    | `inventaire-20261217-142837.tar.gz` | 1,2 Mo |
    | `inventaire-20261218-085408.tar.gz` | 1,2 Mo |

- **Problèmes relevés :**
  - **SSH ouvert à tout le réseau.** La zone `public` contient le service `ssh` pour toutes les adresses. La règle qui le réserve à PC-ADMIN (`10.20.10.50`) ne sert donc à rien, contrairement à ce que prévoit la doc de Tom. Le switch ne laisse arriver jusqu'au VLAN 20 que PC-ADMIN, mais le reste du VLAN 20 (SRV-AD) peut s'y connecter.
  - **Cockpit est ouvert** (port 9090), alors qu'il n'est pas utilisé.
  - **Connexion SSH par mot de passe autorisée** (`passwordauthentication yes`), et `root` peut se connecter par clé (`permitrootlogin without-password`).
  - **Journal non conservé** : `/var/log/journal` n'existe pas, donc le journal système est effacé à chaque redémarrage. C'est pour ça que les sauvegardes du 17/12 n'y apparaissent plus. Pour le test de restauration, le journal vide ne prouve rien. Le timer ne tourne que le dimanche, et aucun dimanche n'est passé depuis l'installation du 16/12 : le test n'a donc jamais tourné automatiquement. Il a en revanche été lancé à la main le 17/12 à 9 h 40 et a réussi, d'après le journal de bord de Tom (`cahier_de_bord_linux_backup.md`) ; la preuve est dans `/var/log/inventaire-restore-test.log`, à vérifier.
  - La vérification des empreintes (`sha256sum -c`) a échoué parce qu'elle a été lancée depuis `/root` : les fichiers `.sha256` contiennent des noms sans chemin. Elle n'a pas été refaite le 18/12 : **les empreintes des archives du 17/12 à 14 h 28 et du 18/12 ne sont pas vérifiées**. Celle du 17/12 à 8 h 51 a été vérifiée par Tom le 17/12. Ces vérifications reviennent à la personne qui gère le serveur de sauvegarde.
- **Corrections proposées, pas encore faites :** voir la section 5 de la documentation technique.

## Modèle d'entrée

```
### N. Titre court

- **Choix :** ce qu'on a décidé, et pourquoi.
- **Problème :** ce qui a bloqué ou posé question.
- **Résolution :** ce qu'on a fait, et comment on l'a vérifié.
```
