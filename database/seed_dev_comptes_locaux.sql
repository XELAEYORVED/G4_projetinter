-- =====================================================================
-- L'Inventaire — Mots de passe de DÉVELOPPEMENT (à lancer APRÈS seed.sql)
--
-- ⚠️  JAMAIS EN PRODUCTION : en prod, les employés se connectent par l'AD (AUTH_MODE=ldap)
--     et ce fichier est exclu de l'archive de déploiement (.gitattributes : export-ignore).
--
-- Mot de passe de tous les comptes de test : Lukaku09
-- Hash bcrypt obtenu par : php -r 'echo password_hash("Lukaku09", PASSWORD_DEFAULT);'
-- =====================================================================

USE inventaire;

SET @hash_dev = '$2y$10$MZ/XONcH0ACaWUYTQNQNzeH/zAaaC3Ov2KQGqLhSRK64CwbQrDW6K';

-- Employés : un compte local par employé (utilisé seulement si AUTH_MODE=local)
DELETE FROM compte_local;
INSERT INTO compte_local (mot_de_passe_hash, id_employe)
SELECT @hash_dev, id_employe FROM employe;

-- Partenaires : remplace le mot de passe '!' (inutilisable) mis par seed.sql
UPDATE partenaire SET mot_de_passe_hash = @hash_dev;
