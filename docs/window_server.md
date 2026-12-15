# Documentation : Active Directory, DNS et DHCP (L'Inventaire)

## 1. Objectif et architecture

- Domaine : `inventaire.lan`
- Serveur : **SRV-AD** (Windows Server, VM Hyper-V), IP `10.20.20.10`
- Roles installés : Active Directory (AD DS), DNS, DHCP
- Clients : VLAN 40 (ACC), 50 (ATL), 60 (RES), adresses données par DHCP

![Schéma du réseau](screens/00_schema_reseau.png)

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

![Installation du rôle AD DS](screens/02_install_adds.png)
![Promotion en contrôleur de domaine](screens/03_promotion_dc.png)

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

![Serveur DHCP autorisé](screens/04_dhcp_autorise.png)
![Liste des étendues](screens/05_etendues_dhcp.png)
![Options de l'étendue du VLAN 40](screens/06_options_vlan40.png)

Relais DHCP sur le switch (à faire sur le switch réel) :

```
ip helper address 10.20.20.10
write memory
```

## 5. DNS

Enregistrements A créés dans la zone `inventaire.lan` :

| Nom | Adresse |
|---|---|
| intranet.inventaire.lan | 10.20.30.20 |
| extranet.inventaire.lan | 10.20.30.10 |

Pas de zone inverse : elle n'est pas demandée.

![Enregistrements DNS](screens/07_dns_enregistrements.png)
![Test nslookup](screens/08_nslookup.png)

## 6. Unités d'organisation et utilisateurs

Une UO par département : `ACC`, `ATL`, `RES`.

![Arborescence des UO](screens/09_uo.png)

Les 35 utilisateurs sont créés par script à partir du fichier `employe.txt` (séparateur `;`, colonnes `prenom`, `nom`, `code_departement`). Identifiant : `prenom.nom` en minuscules.

```powershell
$employes = Import-Csv -Delimiter ";" -Path "C:\Users\Administrator\Documents\employe.txt"
$motDePasse = ConvertTo-SecureString "MotDePasseInitial" -AsPlainText -Force

$uoParDepartement = @{
    "ACC" = "ACC";
    "ATL" = "ATL";
    "RES" = "RES";
}

foreach ($employe in $employes) {
    $uo = $uoParDepartement[$employe.code_departement]
    $identifiant = "$($employe.prenom).$($employe.nom)".ToLower()

    $parametres = @{
        Name                  = $employe.prenom + " " + $employe.nom
        GivenName             = $employe.prenom
        Surname               = $employe.nom
        SamAccountName        = $identifiant
        UserPrincipalName     = $identifiant + "@inventaire.lan"
        Path                  = "OU=$uo,DC=inventaire,DC=lan"
        AccountPassword       = $motDePasse
        Enabled               = $true
        ChangePasswordAtLogon = $true
    }

    New-ADUser @parametres
}
```

> Adapte les valeurs du tableau `$uoParDepartement` au nom exact de tes UO. Le mot de passe est à changer à la première connexion.

![Utilisateurs dans l'UO ACC](screens/10_utilisateurs_acc.png)

## 7. Groupes (méthode AGDLP)

Les utilisateurs vont dans des **groupes globaux (GG)**, les GG dans des **groupes locaux (GL)**, et les droits sont donnés aux GL.

| Groupe global | Membres | Groupe local | Droit |
|---|---|---|---|
| GG_ATL | employés ATL | GL_atl_rw | Modification |
| GG_ACC | employés ACC | GL_acc_r | Lecture |
| GG_RES | employés RES | (à définir) | à confirmer avec le client |

Ces droits viennent des réponses du client : l'atelier modifie les fiches de fabrication, l'accueil les lit.

![Membres de GG_ATL](screens/11_gg_atl.png)
![Membres de GL_atl_rw](screens/12_gl_atl_rw.png)

## 8. Dossier partagé des fiches de fabrication

- Dossier : `C:\Partages\FichesFabrication`
- Partage : Contrôle total pour `Utilisateurs authentifiés` (les vrais droits sont côté NTFS)
- Droits NTFS (héritage désactivé) :

| Groupe | Droit |
|---|---|
| GL_atl_rw | Modification |
| GL_acc_r | Lecture et exécution |
| Administrateurs | Contrôle total |

![Droits NTFS](screens/13_droits_ntfs.png)
![Accès effectif d'un utilisateur ACC](screens/14_acces_effectif.png)

## 9. Profils itinérants (optionnel)

Intérêt : 12 employés utilisent les postes partagés et retrouvent leur bureau sur n'importe quel poste.

- Dossier `C:\Profils`, partagé en `Profils$`
- `Utilisateurs du domaine` : *Liste du dossier* et *Création de dossiers*, sur **ce dossier uniquement**
- `CREATEUR PROPRIETAIRE` : Contrôle total, sur **sous-dossiers et fichiers uniquement**
- Chemin du profil de chaque utilisateur : `\\SRV-AD\Profils$\%username%`

![Chemin du profil](screens/15_chemin_profil.png)

## 10. GPO : fond d'écran

- GPO `Background`, liée aux UO `ACC`, `ATL`, `RES`
- Configuration utilisateur > Modèles d'administration > Bureau > Bureau > **Papier peint du Bureau** : *Activé*, chemin réseau de l'image (`\\SRV-AD\Fond\fond.jpg`)
- L'image est sur un partage en lecture pour `Utilisateurs du domaine`

![GPO Background](screens/16_gpo_background.png)
![Résultat sur le client](screens/17_fond_client.png)

## 11. Tests

| Test | Commande | Résultat attendu |
|---|---|---|
| Adresse reçue en DHCP | `ipconfig /all` | IP dans la plage, DNS `10.20.20.10` |
| Résolution DNS | `nslookup intranet.inventaire.lan` | `10.20.30.20` |
| Contrôleur de domaine joignable | `nltest /dsgetdc:inventaire.lan` | SRV-AD |
| GPO appliquée | `gpresult /r /scope user` | `Background` listée |
| Droits sur le partage | Accès effectif | ATL modifie, ACC lit |

![Test DHCP](screens/18_test_dhcp.png)

## 12. Points à confirmer

- Droits de la réserve (`GG_RES`) sur les fiches de fabrication
- Test du relais DHCP avec le vrai switch (sans lui, test réalisé avec une étendue temporaire)
