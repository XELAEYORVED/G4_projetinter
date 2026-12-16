-- =====================================================================
-- L'Inventaire — Migration « représentants externes dans l'AD » (16/12)
--
-- Pour une base DÉJÀ installée (les serveurs) : garde les données existantes.
-- Sur une base neuve, inutile : schema.sql et seed.sql contiennent déjà ces changements.
--
--   mysql -u root -p inventaire < database/migration_ad_externes.sql
--
-- Ce qui change :
--   1. nouvelle table organisation (les droits de l'extranet se donnent par organisation) ;
--   2. partenaire.organisation (texte) devient une clé étrangère id_organisation ;
--   3. partenaire.identifiant = login AD (sAMAccountName) du représentant, dans OU=Externes.
-- =====================================================================

USE inventaire;

-- 1. Table organisation, remplie avec les organisations déjà saisies
CREATE TABLE organisation (
    id_organisation     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom                 VARCHAR(150) NOT NULL,
    CONSTRAINT pk_organisation PRIMARY KEY (id_organisation),
    CONSTRAINT uq_organisation_nom UNIQUE (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO organisation (nom) SELECT DISTINCT organisation FROM partenaire;

-- 2. Lien partenaire → organisation, puis suppression de l'ancienne colonne texte
ALTER TABLE partenaire ADD COLUMN id_organisation INT UNSIGNED NULL;
UPDATE partenaire p JOIN organisation o ON o.nom = p.organisation SET p.id_organisation = o.id_organisation;
ALTER TABLE partenaire
    MODIFY id_organisation INT UNSIGNED NOT NULL,
    ADD CONSTRAINT fk_partenaire_organisation FOREIGN KEY (id_organisation)
        REFERENCES organisation (id_organisation) ON UPDATE CASCADE ON DELETE RESTRICT,
    DROP COLUMN organisation;

-- 3. Login AD des représentants (doit correspondre aux comptes créés dans OU=Externes)
ALTER TABLE partenaire ADD COLUMN identifiant VARCHAR(64) NULL AFTER id_partenaire;
UPDATE partenaire SET identifiant = 'cverhaegen' WHERE email = 'camille.verhaegen@ludo-campus.test';
UPDATE partenaire SET identifiant = 'hlambert'   WHERE email = 'hugo.lambert@desrieurs.test';
UPDATE partenaire SET identifiant = 'imoreau'    WHERE email = 'ines.moreau@bde-info.test';
ALTER TABLE partenaire
    MODIFY identifiant VARCHAR(64) NOT NULL,
    ADD CONSTRAINT uq_partenaire_identifiant UNIQUE (identifiant);

-- 4. Second représentant de la Ludothèque (démonstration des droits par organisation)
INSERT INTO partenaire (identifiant, prenom, nom, email, mot_de_passe_hash, telephone, actif, cree_le, id_organisation)
SELECT 'lfontaine', 'Lucie', 'Fontaine', 'lucie.fontaine@ludo-campus.test', '!', NULL, 1, NOW(), id_organisation
FROM organisation WHERE nom = 'Ludothèque du campus';

-- 5. Droits du compte de l'extranet : lecture de la nouvelle table (serveur de base uniquement ;
--    en local, ce compte n'existe pas : l'erreur sur cette dernière ligne est sans effet)
GRANT SELECT ON inventaire.organisation TO 'inventaire_extra'@'10.20.30.10';
