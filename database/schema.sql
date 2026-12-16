-- =====================================================================
-- L'Inventaire — Schéma de la base de données (MySQL 8 / InnoDB / utf8mb4)
-- Obtenu à partir du MLD (docs/conception.md). Réexécutable : supprime puis recrée.
--
--   mysql -uroot -proot -S /Applications/MAMP/tmp/mysql/mysql.sock < database/schema.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS inventaire
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE inventaire;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS journal;
DROP TABLE IF EXISTS document;
DROP TABLE IF EXISTS fiche_fabrication;
DROP TABLE IF EXISTS controle;
DROP TABLE IF EXISTS engagement;
DROP TABLE IF EXISTS commande;
DROP TABLE IF EXISTS composition_modele;
DROP TABLE IF EXISTS element;
DROP TABLE IF EXISTS modele;
DROP TABLE IF EXISTS partenaire;
DROP TABLE IF EXISTS organisation;
DROP TABLE IF EXISTS materiel;
DROP TABLE IF EXISTS compte_local;
DROP TABLE IF EXISTS employe;
DROP TABLE IF EXISTS departement;
DROP TABLE IF EXISTS role;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Personnel et accès
-- ---------------------------------------------------------------------

-- ROLE (id_role, code_role, libelle, groupe_ad)
CREATE TABLE role (
    id_role     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_role   VARCHAR(10)  NOT NULL,
    libelle     VARCHAR(50)  NOT NULL,
    groupe_ad   VARCHAR(100) NOT NULL,          -- groupe AD qui donne ce rôle
    CONSTRAINT pk_role PRIMARY KEY (id_role),
    CONSTRAINT uq_role_code UNIQUE (code_role),
    CONSTRAINT uq_role_groupe_ad UNIQUE (groupe_ad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DEPARTEMENT (id_departement, code_departement, libelle, ou_ad)
CREATE TABLE departement (
    id_departement      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_departement    CHAR(3)      NOT NULL,
    libelle             VARCHAR(50)  NOT NULL,
    ou_ad               VARCHAR(150) NOT NULL,  -- OU AD des employés de ce département
    CONSTRAINT pk_departement PRIMARY KEY (id_departement),
    CONSTRAINT uq_departement_code UNIQUE (code_departement),
    CONSTRAINT uq_departement_ou_ad UNIQUE (ou_ad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- EMPLOYE (id_employe, code_employe, prenom, nom, fonction, identifiant, actif,
--          derniere_connexion?, #id_departement, #id_role)
CREATE TABLE employe (
    id_employe          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_employe        VARCHAR(10)  NOT NULL,
    prenom              VARCHAR(80)  NOT NULL,
    nom                 VARCHAR(80)  NOT NULL,
    fonction            VARCHAR(80)  NOT NULL,
    identifiant         VARCHAR(64)  NOT NULL,  -- identifiant Windows (sAMAccountName)
    actif               TINYINT(1)   NOT NULL DEFAULT 1,
    derniere_connexion  DATETIME     NULL,
    id_departement      INT UNSIGNED NOT NULL,
    id_role             INT UNSIGNED NOT NULL,
    CONSTRAINT pk_employe PRIMARY KEY (id_employe),
    CONSTRAINT uq_employe_code UNIQUE (code_employe),
    CONSTRAINT uq_employe_identifiant UNIQUE (identifiant),
    CONSTRAINT fk_employe_departement FOREIGN KEY (id_departement)
        REFERENCES departement (id_departement) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_employe_role FOREIGN KEY (id_role)
        REFERENCES role (id_role) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- COMPTE_LOCAL (id_compte, mot_de_passe_hash, #id_employe) — DÉVELOPPEMENT UNIQUEMENT
CREATE TABLE compte_local (
    id_compte           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    mot_de_passe_hash   VARCHAR(255) NOT NULL,
    id_employe          INT UNSIGNED NOT NULL,
    CONSTRAINT pk_compte_local PRIMARY KEY (id_compte),
    CONSTRAINT uq_compte_local_employe UNIQUE (id_employe),
    CONSTRAINT fk_compte_local_employe FOREIGN KEY (id_employe)
        REFERENCES employe (id_employe) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- MATERIEL (id_materiel, code_materiel, type, usage, connecte_reseau, #id_departement, #id_employe?)
-- Règle « individuel ⇔ id_employe renseigné » vérifiée en PHP : MySQL refuse un CHECK
-- sur une clé étrangère en ON DELETE SET NULL.
CREATE TABLE materiel (
    id_materiel         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_materiel       VARCHAR(20)  NOT NULL,
    type                ENUM('poste_fixe', 'poste_partage', 'portable', 'imprimante') NOT NULL,
    `usage`             ENUM('individuel', 'partage') NOT NULL,
    connecte_reseau     TINYINT(1)   NOT NULL DEFAULT 1,
    id_departement      INT UNSIGNED NOT NULL,
    id_employe          INT UNSIGNED NULL,
    CONSTRAINT pk_materiel PRIMARY KEY (id_materiel),
    CONSTRAINT uq_materiel_code UNIQUE (code_materiel),
    CONSTRAINT fk_materiel_departement FOREIGN KEY (id_departement)
        REFERENCES departement (id_departement) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_materiel_employe FOREIGN KEY (id_employe)
        REFERENCES employe (id_employe) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ORGANISATION (id_organisation, nom)
-- Organisation cliente (association, ludothèque…). Les droits de l'extranet se donnent
-- par organisation : tous ses représentants voient les mêmes commandes.
CREATE TABLE organisation (
    id_organisation     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom                 VARCHAR(150) NOT NULL,
    CONSTRAINT pk_organisation PRIMARY KEY (id_organisation),
    CONSTRAINT uq_organisation_nom UNIQUE (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PARTENAIRE (id_partenaire, identifiant, prenom, nom, email, mot_de_passe_hash,
--             telephone?, actif, cree_le, #id_organisation)
-- Représentant d'une organisation. Compte AD dans OU=_Externe (groupe GG_externe) :
-- identifiant = sAMAccountName. mot_de_passe_hash ne sert qu'en AUTH_MODE=local (développement).
CREATE TABLE partenaire (
    id_partenaire       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    identifiant         VARCHAR(64)  NOT NULL,  -- login AD (sAMAccountName)
    prenom              VARCHAR(80)  NOT NULL,
    nom                 VARCHAR(80)  NOT NULL,
    email               VARCHAR(150) NOT NULL,
    mot_de_passe_hash   VARCHAR(255) NOT NULL,
    telephone           VARCHAR(20)  NULL,
    actif               TINYINT(1)   NOT NULL DEFAULT 1,
    cree_le             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_organisation     INT UNSIGNED NOT NULL,
    CONSTRAINT pk_partenaire PRIMARY KEY (id_partenaire),
    CONSTRAINT uq_partenaire_identifiant UNIQUE (identifiant),
    CONSTRAINT uq_partenaire_email UNIQUE (email),
    CONSTRAINT fk_partenaire_organisation FOREIGN KEY (id_organisation)
        REFERENCES organisation (id_organisation) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catalogue et stock
-- ---------------------------------------------------------------------

-- MODELE (id_modele, code_modele, nom)
CREATE TABLE modele (
    id_modele       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_modele     VARCHAR(10)  NOT NULL,
    nom             VARCHAR(100) NOT NULL,
    CONSTRAINT pk_modele PRIMARY KEY (id_modele),
    CONSTRAINT uq_modele_code UNIQUE (code_modele)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ELEMENT (id_element, code_element, libelle, unites_en_reserve)
CREATE TABLE element (
    id_element          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code_element        VARCHAR(10)  NOT NULL,
    libelle             VARCHAR(100) NOT NULL,
    unites_en_reserve   INT UNSIGNED NOT NULL DEFAULT 0,   -- stock physique
    CONSTRAINT pk_element PRIMARY KEY (id_element),
    CONSTRAINT uq_element_code UNIQUE (code_element)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- COMPOSITION_MODELE (#id_modele, #id_element, unites_par_boite) — association COMPOSER (n-n)
CREATE TABLE composition_modele (
    id_modele           INT UNSIGNED      NOT NULL,
    id_element          INT UNSIGNED      NOT NULL,
    unites_par_boite    SMALLINT UNSIGNED NOT NULL,
    CONSTRAINT pk_composition_modele PRIMARY KEY (id_modele, id_element),
    CONSTRAINT fk_composition_modele FOREIGN KEY (id_modele)
        REFERENCES modele (id_modele) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_composition_element FOREIGN KEY (id_element)
        REFERENCES element (id_element) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_composition_unites CHECK (unites_par_boite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Commandes, contrôles et documents
-- ---------------------------------------------------------------------

-- COMMANDE (id_commande, code_commande, nb_boites_demandees, nb_boites_validees?, statut,
--           date_demande, date_validation?, date_remise?,
--           #id_partenaire, #id_modele, #id_validateur?, #id_remettant?)
CREATE TABLE commande (
    id_commande         INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    code_commande       VARCHAR(20)       NOT NULL,          -- ex. CMD-2026-0001
    nb_boites_demandees SMALLINT UNSIGNED NOT NULL,
    nb_boites_validees  SMALLINT UNSIGNED NULL,              -- fixé par la coordination
    statut              ENUM('demandee', 'validee', 'en_preparation', 'controlee', 'remise', 'annulee')
                        NOT NULL DEFAULT 'demandee',
    date_demande        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_validation     DATETIME          NULL,
    date_remise         DATETIME          NULL,
    id_partenaire       INT UNSIGNED      NOT NULL,
    id_modele           INT UNSIGNED      NOT NULL,
    id_validateur       INT UNSIGNED      NULL,              -- employé RES qui a validé
    id_remettant        INT UNSIGNED      NULL,              -- employé ACC qui a remis le lot
    CONSTRAINT pk_commande PRIMARY KEY (id_commande),
    CONSTRAINT uq_commande_code UNIQUE (code_commande),
    CONSTRAINT fk_commande_partenaire FOREIGN KEY (id_partenaire)
        REFERENCES partenaire (id_partenaire) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_commande_modele FOREIGN KEY (id_modele)
        REFERENCES modele (id_modele) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_commande_validateur FOREIGN KEY (id_validateur)
        REFERENCES employe (id_employe) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_commande_remettant FOREIGN KEY (id_remettant)
        REFERENCES employe (id_employe) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_commande_demandees CHECK (nb_boites_demandees > 0),
    CONSTRAINT ck_commande_validees CHECK (
        nb_boites_validees IS NULL OR nb_boites_validees BETWEEN 1 AND nb_boites_demandees),
    INDEX idx_commande_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ENGAGEMENT (#id_commande, #id_element, quantite_engagee) — association ENGAGER (n-n)
-- Les pièces sont réservées dès la demande (règle du client).
-- Disponible d'un élément = unites_en_reserve − somme des quantite_engagee des commandes
-- au statut demandee, validee, en_preparation ou controlee.
CREATE TABLE engagement (
    id_commande         INT UNSIGNED NOT NULL,
    id_element          INT UNSIGNED NOT NULL,
    quantite_engagee    INT UNSIGNED NOT NULL,
    CONSTRAINT pk_engagement PRIMARY KEY (id_commande, id_element),
    CONSTRAINT fk_engagement_commande FOREIGN KEY (id_commande)
        REFERENCES commande (id_commande) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_engagement_element FOREIGN KEY (id_element)
        REFERENCES element (id_element) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_engagement_quantite CHECK (quantite_engagee > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CONTROLE (id_controle, date_controle, nb_boites_controlees, nb_boites_conformes, resultat,
--           remarque?, #id_commande, #id_employe)
CREATE TABLE controle (
    id_controle             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    date_controle           DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nb_boites_controlees    SMALLINT UNSIGNED NOT NULL,
    nb_boites_conformes     SMALLINT UNSIGNED NOT NULL,
    resultat                ENUM('conforme', 'non_conforme') NOT NULL,
    remarque                TEXT              NULL,
    id_commande             INT UNSIGNED      NOT NULL,
    id_employe              INT UNSIGNED      NOT NULL,
    CONSTRAINT pk_controle PRIMARY KEY (id_controle),
    CONSTRAINT fk_controle_commande FOREIGN KEY (id_commande)
        REFERENCES commande (id_commande) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_controle_employe FOREIGN KEY (id_employe)
        REFERENCES employe (id_employe) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_controle_nombres CHECK (
        nb_boites_controlees > 0 AND nb_boites_conformes <= nb_boites_controlees)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DOCUMENT (id_document, titre, nom_original, contenu, type_mime, taille, visible_partenaire,
--           depose_le, #id_commande, #id_employe?, #id_partenaire?)
-- Fichier stocké en base (LONGBLOB) : l'intranet et l'extranet sont sur deux serveurs.
-- Règle « déposé par un employé OU un partenaire » vérifiée en PHP (FK en ON DELETE SET NULL).
CREATE TABLE document (
    id_document         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titre               VARCHAR(150) NOT NULL,
    nom_original        VARCHAR(255) NOT NULL,
    contenu             LONGBLOB     NOT NULL,
    type_mime           VARCHAR(100) NOT NULL,
    taille              INT UNSIGNED NOT NULL,          -- en octets
    visible_partenaire  TINYINT(1)   NOT NULL DEFAULT 0,
    depose_le           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_commande         INT UNSIGNED NOT NULL,
    id_employe          INT UNSIGNED NULL,
    id_partenaire       INT UNSIGNED NULL,
    CONSTRAINT pk_document PRIMARY KEY (id_document),
    CONSTRAINT fk_document_commande FOREIGN KEY (id_commande)
        REFERENCES commande (id_commande) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_document_employe FOREIGN KEY (id_employe)
        REFERENCES employe (id_employe) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_document_partenaire FOREIGN KEY (id_partenaire)
        REFERENCES partenaire (id_partenaire) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_document_taille CHECK (taille > 0 AND taille <= 10485760)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FICHE_FABRICATION (id_fiche, consignes, modifie_le, #id_commande)
-- Partie modifiable par l'atelier de la fiche de fabrication (réponse 15 du client) : une fiche
-- au plus par commande. Le reste de la fiche (modèle, pièces, quantités) est calculé à l'affichage.
-- L'auteur de chaque modification est dans le journal (action FICHE_MODIFIER).
CREATE TABLE fiche_fabrication (
    id_fiche            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    consignes           TEXT         NOT NULL,          -- consignes d'assemblage de la série
    modifie_le          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    id_commande         INT UNSIGNED NOT NULL,
    CONSTRAINT pk_fiche_fabrication PRIMARY KEY (id_fiche),
    CONSTRAINT uq_fiche_commande UNIQUE (id_commande),
    CONSTRAINT fk_fiche_commande FOREIGN KEY (id_commande)
        REFERENCES commande (id_commande) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Journal (table technique, ajout seul)
-- ---------------------------------------------------------------------

-- JOURNAL (id_journal, date_action, action, cible, adresse_ip, details?,
--          #id_employe?, #id_partenaire?)
-- Sert aussi à compter les échecs de connexion (blocage après 5 essais en 15 min).
CREATE TABLE journal (
    id_journal      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    date_action     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    action          VARCHAR(50)  NOT NULL,
    cible           VARCHAR(100) NOT NULL,
    adresse_ip      VARCHAR(45)  NOT NULL,
    details         TEXT         NULL,
    id_employe      INT UNSIGNED NULL,
    id_partenaire   INT UNSIGNED NULL,
    CONSTRAINT pk_journal PRIMARY KEY (id_journal),
    CONSTRAINT fk_journal_employe FOREIGN KEY (id_employe)
        REFERENCES employe (id_employe) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_journal_partenaire FOREIGN KEY (id_partenaire)
        REFERENCES partenaire (id_partenaire) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_journal_date (date_action),
    INDEX idx_journal_action_cible (action, cible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
