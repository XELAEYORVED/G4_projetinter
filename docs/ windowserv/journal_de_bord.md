# Journal de bord : projet L'Inventaire (partie Windows Server)

**Réalisé par** Keyaert Aurélien - Groupe 4

**Ma partie** : Active Directory, DNS, DHCP, groupes, GPO, sauvegarde, certificat LDAPS.

**Environnement** : SRV-AD (Windows Server, VM Hyper-V, `10.20.20.10`), domaine `inventaire.lan`, un client Windows sur le même commutateur virtuel, un serveur Linux.

## Repères

| Date | Événement |
|---|---|
| 14 décembre 2026 | Plan d'adressage (version du jour) et entretien de démarrage avec le client |
| 15 décembre 2026 | Tests sur le client (bail DHCP obtenu à 09:03, rapport `gpresult` créé à 00:21) |
| 17 décembre 2026 | Interrogation sur le code de l'application |

---

## Étape 1 : préparer SRV-AD

**Date** : 14/12/2026 

**Objectif** : Donner à SRV-AD son nom et son adresse fixe depandant du plan.

- Nom `SRV-AD`, IP `10.20.20.10`, passerelle `10.20.20.1`, redémarrage.
- **Point d'attention** : le plan indique `10.20.20.10` comme DNS, alors que je pensais mettre `127.0.0.1` (localhost). Les deux marchent, mais j'ai choisi `10.20.20.10`, cohérent avec le plan.

**Statut** : ✔

## Étape 2 : Active Directory et DNS

**Date** : 14/12/2026

**Objectif** : créer le domaine `inventaire.lan`.

- Installation du rôle AD DS, promotion en contrôleur de domaine (nouvelle forêt `inventaire.lan`, DNS intégré), redémarrage, connexion en `INVENTAIRE\administrator`.
- **Ordre** : j'ai l'habitude de faire le DHCP avant l'AD, mais l'autorisation du DHCP dans l'AD n'est possible qu'après la promotion.

**Statut** : ✔

## Étape 3 : DHCP

**Date** : 14/12/2026

**Objectif** : distribuer les adresses aux VLAN des postes (40, 50, 60, 80).

| Problème | Explication | Solution |
|---|---|---|
| Je ne voyais pas comment faire à partir du plan | Le serveur (VLAN 20) n'est pas dans le même réseau que les postes : le broadcast ne traverse pas un routeur, donc le switch relaie les demandes (`ip helper address`) | Une étendue par VLAN |
| Mon cours faisait une plage complète avec des exclusions | Ici, la plage de l'étendue est directement `.100 à .200`, donc les adresses fixes (`.1` à `.99`) sont en dehors | Aucune exclusion n'est donc nécessaire |
| Les imprimantes (VLAN 70) | Adresses fixes dans le plan, donc pas de DHCP | Pas d'étendue pour le VLAN 70 |

- Étendues créées pour le VLAN 40 (ACCUEIL), 50 (ASSEMBLAGE), 60 (RESERVE), 80 (EXTERNE) : routeur `.1`, DNS `10.20.20.10`, domaine `inventaire.lan`.

**Statut** : ✔ pour 40, 50, 60, 80

## Étape 4 : UO et utilisateurs

**Date** : 14/12/2026

**Objectif** : créer les UO des départements et les 35 comptes.

- UO créées (ACC, ATL, RES), plus une UO `Admin` ajoutée ensuite.
- Utilisateurs créés par **script PowerShell** à partir d'un fichier texte : `Import-Csv` (séparateur `;`), boucle `foreach`, `New-ADUser` avec `-Path` vers l'UO du département. Identifiant au format `prenom.nom` en minuscules.

| Problème | Cause | Solution |
|---|---|---|
| Le mot de passe est refusé par `New-ADUser` | Il doit être un `SecureString` | `ConvertTo-SecureString` |
| Aucun utilisateur créé | J'avais lancé le script avec `-WhatIf` (simulation) | Retirer `-WhatIf` |
| Compte au nom accentué (`noël`) | Les identifiants ne doivent pas contenir d'accent | `Set-ADUser` pour corriger l'identifiant, l'adresse de connexion et le nom de famille ; `Rename-ADObject` pour le nom affiché |

**Statut** : ✔

## Étape 5 : groupes (méthode AGDLP)

**Date** : 15/12/2026

**Objectif** : donner les droits aux groupes et non aux personnes.

- Groupes globaux (GG) par département : `GG_acc`, `GG_ass`, `GG_res`, plus `GG_adm`.
- Groupes locaux (GL) : `GL_acc_r` (lecture), `GL_ass_rw` / `GL_atl_rw` (modification), `GL_adm_rw`.
- Utilisateurs ajoutés dans leurs GG, GG ajoutés dans les GL (à la souris).
- **Origine des droits** : les réponses du client (l'atelier modifie les fiches de fabrication, l'accueil les lit).
- **Point à confirmer avec le client** : la réserve peut-elle lire les fiches ? `GG_res` n'est rattaché à aucun GL pour l'instant.

**Statut** : ✔

## Étape 6 : dossiers partagés, profils, GPO

**Date** : 15/12/2026

- **Dossier des fiches de fabrication** : partage ouvert aux utilisateurs authentifiés, droits réels côté NTFS (`GL_atl_rw` en Modification, `GL_acc_r` en Lecture et exécution). Droits « spéciaux » pour `Utilisateurs du domaine` sur le dossier des profils (liste du dossier et création de dossiers, ce dossier uniquement).
- **GPO fond d'écran** (`Background`) : paramètre « Desktop Wallpaper » avec un chemin réseau.

| Problème | Piste / solution |
|---|---|
| Fond d'écran noir sur le client | Chemin accessible depuis le client (vérifié). `gpresult` très lent au premier lancement, puis diagnostic par rapport avec `gpresult` et test de l'appartenance à l'UO. Mon client avait le bon DNS et trouvait SRV-AD (`nslookup`, `nltest`) |
| Aucun résultat côté serveur avec `gpresult` | Le test sur `INVENTAIRE\Administrator` ne prouve rien : ce compte est dans `CN=Users`, pas dans une UO où la GPO est liée |

**Statut** : ✔ partage et droits ; ? profils itinérants ; ? fond d'écran (résultat final à confirmer)

## Étape 7 : incident réseau de SRV-AD

**Date** : 16/12/2026

- **Symptôme** : erreur « Naming information cannot be located… The server is not operational » en lançant l'AD ; services ADDS arrêtés, même après redémarrage.
- **Diagnostic** : `Get-NetAdapter` en `Disconnected`, plus d'IP sur SRV-AD.
- **Cause** : le commutateur virtuel externe était lié à un adaptateur physique débranché.
- **Solution** : rebrancher l'adaptateur, puis redémarrer SRV-AD.

**Statut** : ✔

## Étape 8 : DNS et plan mis à jour

**Date** : 15/12/2026

- Le plan a été mis à jour : `intranet.inventaire.lan` → `10.20.30.20`, `extranet.inventaire.lan` → `10.20.30.10`. Les enregistrements A sont à corriger en conséquence.
- **Zone inverse** : non obligatoire d'après le plan, mais ajoutée ensuite (zone `10.20.30`, pointeurs PTR). La case PTR était grisée tant que la zone inverse n'existait pas. [? à confirmer]

**Statut** : ✔ enregistrements ; ? zone inverse

## Étape 9 : tests sur le client

**Date** : 16/12/2026

- Le `ipconfig /renew` restait bloqué : mon client est dans le même réseau que SRV-AD (`10.20.20.x`), pour lequel je n'avais aucune étendue. Solution : étendue de test (`10.20.20.100` à `.200`), à supprimer ensuite (elle n'est pas dans le plan). Le client a reçu `10.20.20.100`, DNS `10.20.20.10`.
- Le compte `Administrateur` local est désactivé par défaut sur un client, le compte `Orel` est le compte local actif.
- Un client en **VLAN 80** n'atteint pas SRV-AD : c'est voulu (le partenaire externe n'a droit qu'à l'extranet). Il ne rejoint pas le domaine.

**Statut** : ✔

## Étape 10 : sécurité

**Date** : 16/12/2026

| Mesure | Statut |
|---|---|
| DNSSEC activé (signature de la zone, preuve : enregistrement `RRSIG`) | ✔ |
| Clichés instantanés sur `C:` (restauration par « Versions précédentes ») | ✔ |
| Politique de mot de passe et verrouillage (Default Domain Policy) | ✔ |
| Corbeille AD | ✔ |

## Étape 11 : sauvegarde

**Date** : 15/12/2026

- Fonctionnalité Windows Server Backup installée, second disque ajouté (volume `F:`, NTFS), sauvegarde unique de l'**état du système** et de `C:\Partages` `C:\Profiles` et .
- **Problème** : la fonctionnalité était dans les « Fonctionnalités », pas les « Rôles ».
- **Limite** : la sauvegarde est sur le même serveur ; il faut en copier une partie ailleurs (PC-ADMIN dans le plan).

**Statut** : ✔ installation et disque

## Étape 12 : LDAPS et certificat

**Date** : 16/12/2026

- **Pourquoi** : l'intranet (serveur Linux) vérifie les comptes dans l'AD en LDAPS (port 636, règle `SRV-LINUX → SRV-AD`).
- Installation du service de certificats (autorité de certification d'entreprise, racine), certificat délivré au contrôleur de domaine.
- Test depuis Linux : la poignée de main TLS 1.3 réussit, mais `Verify return code: 21` : Linux ne connaît pas encore mon autorité de certification.

| Problème | Solution |
|---|---|
| `certutil -ca.cert` donne « Too many arguments » dans PowerShell | Mettre l'option entre guillemets pour eviter 2 arguments avec le . |
| `scp` en timeout vers le serveur Linux | Les ACL du plan n'autorisent pas SRV-AD vers le VLAN 30 en SSH |
| Installation du certificat sur Linux | `update-ca-trust` (famille RHEL, pas `update-ca-certificates`) ; copie faite avec l'aide d'un camarade |

**Statut** : ✔ test TLS ; `Verify return code: 0 (ok)` après installation de l'autorité sur Linux

## Étape 13 : externes, responsables et restrictions

**Date** : 16/12/2026

- **Constat** : un compte de l'Assemblage peut ouvrir une session sur un poste du VLAN 40. Un VLAN sépare des réseaux, pas des comptes.
- **Pistes retenues** : GPO « Autoriser / Interdire l'ouverture d'une session locale » sur des UO de postes par département ; ne pas joindre les machines externes au domaine.
- **Externes** : UO dédiée, groupe `GG_externes` (le « badge » que vérifie l'extranet), 2 comptes de test, société renseignée dans l'onglet Organisation. Les responsables sont désignés par groupe (`GG_resp_*`) et par le champ « Géré par » de l'UO. [? à confirmer ce qui est créé]
- **Limite connue** : un branchement physique non autorisé sur un autre port demande la sécurité de port (adresses MAC) ou 802.1X, côté switch.

**Statut** : ✔

## Étape 14 : documentation et préparation de l'oral

**Date** : 17-18/12/2026

**Statut** : ✔

- Documentation `.md` avec captures (garder seulement celles qui prouvent un résultat), schéma des groupes, journal d'utilisation de l'IA, historique des prompts.
- Préparation à l'interrogation du **17 décembre** sur le code PHP : fonctionnement de `auth_ldap()`, rôle = groupe AD, département = OU, frontière interne / externe, blocage après 5 échecs, filtrage par organisation côté extranet.
- **Vérification à faire** : le code cherche `OU=_Externe` et `GG_externe`, alors que mon AD a `Externes` et `GG_externes`.

**Statut** : ✔
