# Documentation : Active Directory, DNS et DHCP (L'Inventaire)

## 1. Objectif et architecture

- Domaine : `inventaire.lan`
- Serveur : **SRV-AD** (Windows Server, VM Hyper-V), IP `10.20.20.10`, Vlan 20
- Roles installés : Active Directory (AD DS), DNS, DHCP
- Clients : VLAN 40 (ACC), 50 (ATL), 60 (RES), adresses données par DHCP

```mermaid
flowchart LR
    U1[Utilisateurs Accueil] --> GG_acc
    U2[Utilisateurs Assemblage] --> GG_ass
    U3[Utilisateurs Reserve] --> GG_res
    U4[Comptes Admin] --> GG_adm
    GG_acc --> GL_acc_r
    GG_ass --> GL_ass_rw
    GG_adm --> GL_adm_rw
    GL_acc_r -->|Lecture| D[Fiches de fabrication]
    GL_ass_rw -->|Modification| D
    GL_adm_rw -->|Modification| D
```

## 2. Préparation de SRV-AD

| Paramètre | Valeur |
|---|---|
| Nom | SRV-AD |
| IP | 10.20.20.10 / 255.255.255.0 |
| Passerelle | 10.20.20.1 |
| DNS | 10.20.20.10 |

<img width="425" height="259" alt="image" src="https://github.com/user-attachments/assets/bc88c53b-5d7b-423f-bd4b-a1750476656a" />

## 3. Installation de l'Active Directory

1. Gestionnaire de serveur > Ajouter des rôles et fonctionnalités > **Services de domaine Active Directory**
2. Promotion en contrôleur de domaine : **nouvelle forêt** `inventaire.lan`, DNS installé avec, nom NetBIOS `INVENTAIRE`
3. Redémarrage, connexion avec `INVENTAIRE\Administrateur`

## 4. DHCP

Le serveur DHCP est dans le VLAN 20, les clients dans d'autres VLAN : le switch relaie les demandes vers `10.20.20.10` (`ip helper address`). Il y a **une étendue par VLAN** qui utilise le DHCP.

| VLAN | Nom | Plage | Passerelle | DNS | Domaine |
|---|---|---|---|---|---|
| 40 | ACCUEIL | 10.20.40.100 à .200 | 10.20.40.1 | 10.20.20.10 | inventaire.lan |
| 50 | ASSEMBLAGE | 10.20.50.100 à .200 | 10.20.50.1 | 10.20.20.10 | inventaire.lan |
| 60 | RESERVE | 10.20.60.100 à .200 | 10.20.60.1 | 10.20.20.10 | inventaire.lan |

- Aucune exclusion : les adresses fixes (`.1` à `.99`) sont en dehors de la plage distribuée.
- Le VLAN 70 (imprimantes) et les VLAN 10, 20, 30, 80 n'ont pas d'étendue : adresses fixes.
- Le rôle DHCP est **autorisé dans l'AD**.

<img width="283" height="158" alt="image" src="https://github.com/user-attachments/assets/264dbcbd-5cc7-451d-8c20-0999ace341ea" />

Relais DHCP sur le switch

## 5. DNS

Enregistrements (A) créés dans la zone `inventaire.lan` :

| Nom | Adresse |
|---|---|
| intranet.inventaire.lan | 10.20.30.20 |
| extranet.inventaire.lan | 10.20.30.10 |

Zones Inverse Créée
DNSSEC Activé sur la zone primaire

<img width="423" height="77" alt="image" src="https://github.com/user-attachments/assets/881f2453-7ab4-47e0-ab35-cacf6f41762c" />

## 6. Unités d'organisation et utilisateurs

Une UO par département : `ACC`, `ATL`, `RES`.

<img width="161" height="115" alt="image" src="https://github.com/user-attachments/assets/db79bed4-b802-462f-87e9-b857730baf18" />

Les 35 utilisateurs sont créés par script à partir du fichier `employe.txt` (séparateur `;`, colonnes `prenom`, `nom`, `code_departement`). Identifiant : `prenom.nom` en minuscules.

```powershell
$employe = Import-Csv -Delimiter ";" -Path "C:\Users\Administrator\Documents\employe.txt"
$password = ConvertTo-SecureString "Lukaku09" -AsPlainText -Force
$possibleUO = @{
    "ACC" = "Accueil";
    "ATL" = "Assemblage";
    "RES" = "Reserve";
}
foreach ($line in $employe) {
    $uo = $possibleUO[$line.code_departement]
    $sam = "$($line.prenom).$($line.nom)".ToLower()
	$params = @{
        Name = $line.prenom + " " + $line.nom
        GivenName = $line.prenom
        Surname = $line.nom
        SamAccountName = $sam
        UserPrincipalName = $sam + "@inventaire.lan"
        Path = "OU=$uo,DC=inventaire,DC=lan"
        AccountPassword = $password
        Enabled = $true
        ChangePasswordAtLogon = $true
	}
    New-ADUser @params
}
```

## 7. Groupes (GG & GL)

Les utilisateurs vont dans des **GG**, les GG dans des **GL**, et les droits sont donnés aux GL.

| Groupe global | Membres | Groupe local | Droit |
|---|---|---|---|
| GG_ATL | employés ATL | GL_atl_rw | Modification |
| GG_ACC | employés ACC | GL_acc_r | Lecture |

Ces droits viennent des réponses du client : l'atelier modifie les fiches de fabrication, l'accueil les lit.

<img width="480" height="445" alt="image" src="https://github.com/user-attachments/assets/1ce3a3c7-7841-4055-b751-a20a417d94d4" />
<img width="482" height="196" alt="image" src="https://github.com/user-attachments/assets/a89b53cd-7313-4d6c-9dc0-8ac7229ca518" />

## 8. Dossier partagé des fiches de fabrication

- Dossier : `C:\Partages\FichesFabrication`
- Partage : Contrôle total pour `Utilisateurs authentifiés` (les vrais droits sont côté NTFS)
- Droits NTFS (héritage désactivé) :

| Groupe | Droit |
|---|---|
| GL_atl_rw | Modification |
| GL_acc_r | Lecture et exécution |
| Administrateurs | Contrôle total |

## 9. Profils itinérants

Intérêt : 12 employés utilisent les postes partagés et retrouvent leur bureau sur n'importe quel poste.

- Dossier `C:\Profiles`, partagé en `Profiles$`
- `Domain Users` : *Liste du dossier* et *Création de dossiers*, sur **ce dossier uniquement**
- `Creator Owner` : Contrôle total, sur **sous-dossiers et fichiers uniquement**
- Chemin du profil de chaque utilisateur : `\\SRV-AD\Profiles$\%username%`

## 10. GPO : fond d'écran

- GPO `Background`, liée aux UO `ACC`, `ATL`, `RES`
- Configuration utilisateur > Modèles d'administration > Bureau > Bureau > **Papier peint du Bureau** : *Activé*, chemin réseau de l'image (`\\SRV-AD\Fond\fond.jpg`)
- L'image est sur un partage en lecture pour `Domain Users`

## 11. Tests

| Test | Commande | Résultat attendu |
|---|---|---|
| Adresse reçue en DHCP | `ipconfig /all` | IP dans la plage, DNS `10.20.20.10` |
| Résolution DNS | `nslookup intranet.inventaire.lan` | `10.20.30.20` |
| Contrôleur de domaine joignable | `nltest /dsgetdc:inventaire.lan` | SRV-AD |
| GPO appliquée |  |
| Droits sur le partage | Accès effectif | ATL modifie, ACC lit |

## 12. LDAPS (certificat de l'autorité de certification)

**Pourquoi** : l'intranet (serveur Linux) vérifie les identifiants dans l'AD. En LDAP classique (port 389), les mots de passe circulent en clair. LDAPS (port 636) chiffre la connexion, et la règle `SRV-LINUX > SRV-AD : TCP 636` du plan l'autorise.

**Côté SRV-AD**
- Rôle installé : Services de certificats Active Directory, service de rôle **Autorité de certification** uniquement
- Configuration : AC d'entreprise, AC racine, RSA 2048 / SHA256, nom `inventaire-SRV-AD-CA`
- Le contrôleur de domaine reçoit automatiquement son certificat
- Vérification : `Test-NetConnection localhost -Port 636` doit renvoyer `True`

**Côté serveur Linux** : il doit faire confiance à l'AC.
1. Exporter le certificat de l'AC (partie publique) : `certutil "-ca.cert" C:\ca-inventaire.cer`
2. Le convertir en texte : `certutil -encode C:\ca-inventaire.cer C:\ca-inventaire.pem`
3. Le copier sur Linux (copier-coller, car les ACL bloquent le SSH de SRV-AD vers le VLAN 30)
4. L'installer :
   ```
   sudo cp inventaire-ca.crt /etc/pki/ca-trust/source/anchors/
   sudo update-ca-trust
   ```

**Test** depuis le serveur Linux :
`openssl s_client -connect 10.20.20.10:636`, avec `Verify return code: 0 (ok)`.
