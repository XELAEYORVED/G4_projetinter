-- =====================================================================
-- L'Inventaire — Migration « OU de l'AD avec préfixe _ » (16/12)
--
-- Pour une base DÉJÀ installée (les serveurs) : les OU des départements
-- ont été renommées dans l'AD (Accueil → _Accueil, etc.). Sans cette mise à jour,
-- un employé rangé dans OU=_Accueil n'est relié à aucun département et sa
-- connexion est refusée (« fiche, groupe ou OU de l'application manquant »).
-- Sur une base neuve, inutile : seed.sql contient déjà les nouveaux noms.
--
--   mysql -u root -p inventaire < database/migration_ou_ad_prefixe.sql
--
-- Réexécutable sans risque : les valeurs sont fixées par code de département.
-- L'OU des comptes externes (OU=_Externe) n'est pas en base : elle se règle
-- dans env.php (LDAP_OU_EXTERNES).
-- =====================================================================

USE inventaire;

UPDATE departement SET ou_ad = 'OU=_Accueil,DC=inventaire,DC=lan'    WHERE code_departement = 'ACC';
UPDATE departement SET ou_ad = 'OU=_Assemblage,DC=inventaire,DC=lan' WHERE code_departement = 'ATL';
UPDATE departement SET ou_ad = 'OU=_Reserve,DC=inventaire,DC=lan'    WHERE code_departement = 'RES';
UPDATE departement SET ou_ad = 'OU=_Admin,DC=inventaire,DC=lan'      WHERE code_departement = 'ADM';

SELECT code_departement, ou_ad FROM departement ORDER BY code_departement;
