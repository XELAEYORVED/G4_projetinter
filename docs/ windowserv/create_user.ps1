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
