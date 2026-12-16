-- =====================================================================
-- L'Inventaire — Données de test (développement)
-- Réexécutable : vide les tables (TRUNCATE) puis les remplit.
-- Employés, matériel, modèles, éléments et compositions : repris des CSV du client (docs/csv/).
-- Partenaires et commandes : fictifs, pour tester. Dates relatives à CURDATE().
--
--   mysql … inventaire < database/seed.sql
--   mysql … inventaire < database/seed_dev_comptes_locaux.sql   (à relancer après : TRUNCATE vide compte_local)
--
-- Les clés étrangères sont retrouvées par les codes métier (sous-requêtes), jamais par des id écrits en dur.
-- =====================================================================

USE inventaire;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE journal;
TRUNCATE TABLE document;
TRUNCATE TABLE fiche_fabrication;
TRUNCATE TABLE controle;
TRUNCATE TABLE engagement;
TRUNCATE TABLE commande;
TRUNCATE TABLE composition_modele;
TRUNCATE TABLE element;
TRUNCATE TABLE modele;
TRUNCATE TABLE partenaire;
TRUNCATE TABLE organisation;
TRUNCATE TABLE materiel;
TRUNCATE TABLE compte_local;
TRUNCATE TABLE employe;
TRUNCATE TABLE departement;
TRUNCATE TABLE role;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Rôles : le groupe global AD (memberOf) donne le rôle. Noms de l'AD d'Aurélien (inventaire.lan).
-- ---------------------------------------------------------------------
INSERT INTO role (code_role, libelle, groupe_ad) VALUES
    ('ACC', 'Accueil et remises',      'GG_acc'),
    ('ATL', 'Atelier d''assemblage',   'GG_ass'),
    ('RES', 'Réserve et coordination', 'GG_res'),
    ('ADM', 'Administrateur',          'GG_adm');

-- ---------------------------------------------------------------------
-- Départements : l'OU AD où est rangé l'utilisateur donne le département
-- ---------------------------------------------------------------------
INSERT INTO departement (code_departement, libelle, ou_ad) VALUES
    ('ACC', 'Accueil et remises',      'OU=_Accueil,DC=inventaire,DC=lan'),
    ('ATL', 'Assemblage',              'OU=_Assemblage,DC=inventaire,DC=lan'),
    ('RES', 'Réserve et coordination', 'OU=_Reserve,DC=inventaire,DC=lan'),
    ('ADM', 'Administration',          'OU=_Admin,DC=inventaire,DC=lan');

-- ---------------------------------------------------------------------
-- Employés (employes.csv) : le rôle suit le département ; identifiant = identifiant_suggere
-- ---------------------------------------------------------------------
INSERT INTO employe (code_employe, prenom, nom, fonction, identifiant, id_departement, id_role)
SELECT e.code, e.prenom, e.nom, e.fonction, e.identifiant, d.id_departement, r.id_role
FROM (
    SELECT 'EMP-001' AS code, 'Célia' AS prenom, 'Collet' AS nom, 'Responsable' AS fonction, 'ccollet' AS identifiant, 'ACC' AS dep, 'ACC' AS role
    UNION ALL SELECT 'EMP-002', 'Romy', 'Brunet', 'Membre du service', 'rbrunet', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-003', 'Eliott', 'Masson', 'Membre du service', 'emasson', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-004', 'Axel', 'Legrand', 'Référent de permanence', 'alegrand', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-005', 'Lila', 'Hulin', 'Membre du service', 'lhulin', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-006', 'Jonas', 'Rolin', 'Responsable', 'jrolin', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-007', 'Alma', 'Delcourt', 'Membre du service', 'adelcourt', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-008', 'Diane', 'Perret', 'Membre du service', 'dperret', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-009', 'Yanis', 'Thiry', 'Référent de permanence', 'ythiry', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-010', 'Nora', 'Lebrun', 'Membre du service', 'nlebrun', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-011', 'Ilyes', 'Lenain', 'Membre du service', 'ilenain', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-012', 'Ambre', 'Meunier', 'Référent de permanence', 'ameunier', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-013', 'Malo', 'Willems', 'Membre du service', 'mwillems', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-014', 'Nina', 'Bailly', 'Responsable', 'nbailly', 'RES', 'RES'
    UNION ALL SELECT 'EMP-015', 'Ariane', 'Roy', 'Membre du service', 'aroy', 'RES', 'RES'
    UNION ALL SELECT 'EMP-016', 'Nolan', 'Petit', 'Membre du service', 'npetit', 'RES', 'RES'
    UNION ALL SELECT 'EMP-017', 'Safia', 'Bertrand', 'Référent de permanence', 'sbertrand', 'RES', 'RES'
    UNION ALL SELECT 'EMP-018', 'Léo', 'Dumont', 'Membre du service', 'ldumont', 'RES', 'RES'
    UNION ALL SELECT 'EMP-019', 'Maud', 'Adam', 'Agent d’accueil', 'madam', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-020', 'Nils', 'Duflot', 'Agent d’assemblage', 'nduflot', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-021', 'Roxane', 'Gosselin', 'Gestionnaire de réserve', 'rgosselin', 'RES', 'RES'
    UNION ALL SELECT 'EMP-022', 'Lionel', 'Bouvier', 'Agent d’accueil', 'lbouvier', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-023', 'Célia', 'Evrard', 'Agent d’assemblage', 'cevrard', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-024', 'Basile', 'Henrion', 'Gestionnaire de réserve', 'bhenrion', 'RES', 'RES'
    UNION ALL SELECT 'EMP-025', 'Farah', 'Kerckhof', 'Agent d’accueil', 'fkerckhof', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-026', 'Colin', 'Noël', 'Agent d’assemblage', 'cnoel', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-027', 'Sonia', 'Quinet', 'Gestionnaire de réserve', 'squinet', 'RES', 'RES'
    UNION ALL SELECT 'EMP-028', 'Sacha', 'Tournay', 'Agent d’accueil', 'stournay', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-029', 'Eva', 'Wauters', 'Agent d’assemblage', 'ewauters', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-030', 'Idriss', 'Zune', 'Gestionnaire de réserve', 'izune', 'RES', 'RES'
    UNION ALL SELECT 'EMP-031', 'Iris', 'Castel', 'Agent d’accueil', 'icastel', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-032', 'Alexis', 'Flament', 'Agent d’assemblage', 'aflament', 'ATL', 'ATL'
    UNION ALL SELECT 'EMP-033', 'Iman', 'Artois', 'Gestionnaire de réserve', 'iartois', 'RES', 'RES'
    UNION ALL SELECT 'EMP-034', 'Milo', 'Deleval', 'Agent d’accueil', 'mdeleval', 'ACC', 'ACC'
    UNION ALL SELECT 'EMP-035', 'Noor', 'George', 'Agent d’assemblage', 'ngeorge', 'ATL', 'ATL'
) AS e
JOIN departement d ON d.code_departement = e.dep
JOIN role r        ON r.code_role = e.role;

-- Compte administrateur de l'application (hors CSV) : rôle ADM, OU Admin de l'AD
INSERT INTO employe (code_employe, prenom, nom, fonction, identifiant, id_departement, id_role)
SELECT 'ADM-001', 'Admin', 'Application', 'Administrateur de l''application', 'admin.app', d.id_departement, r.id_role
FROM departement d, role r
WHERE d.code_departement = 'ADM' AND r.code_role = 'ADM';

-- ---------------------------------------------------------------------
-- Matériel (materiel.csv) — la colonne « emplacement » est le libellé du département (redondante)
-- ---------------------------------------------------------------------
INSERT INTO materiel (code_materiel, type, `usage`, connecte_reseau, id_departement, id_employe)
SELECT m.code, m.type, m.usage_, m.reseau, d.id_departement, e.id_employe
FROM (
    SELECT 'ACC-FIX-01' AS code, 'poste_fixe' AS type, 'individuel' AS usage_, 1 AS reseau, 'ACC' AS dep, 'EMP-001' AS emp
    UNION ALL SELECT 'ACC-PAR-01', 'poste_partage', 'partage', 1, 'ACC', NULL
    UNION ALL SELECT 'ACC-POR-01', 'portable', 'individuel', 1, 'ACC', 'EMP-002'
    UNION ALL SELECT 'ACC-IMP-01', 'imprimante', 'partage', 1, 'ACC', NULL
    UNION ALL SELECT 'ATL-FIX-01', 'poste_fixe', 'individuel', 1, 'ATL', 'EMP-006'
    UNION ALL SELECT 'ATL-FIX-02', 'poste_fixe', 'individuel', 1, 'ATL', 'EMP-007'
    UNION ALL SELECT 'ATL-PAR-01', 'poste_partage', 'partage', 1, 'ATL', NULL
    UNION ALL SELECT 'ATL-PAR-02', 'poste_partage', 'partage', 1, 'ATL', NULL
    UNION ALL SELECT 'ATL-POR-01', 'portable', 'individuel', 1, 'ATL', 'EMP-008'
    UNION ALL SELECT 'ATL-IMP-01', 'imprimante', 'partage', 1, 'ATL', NULL
    UNION ALL SELECT 'RES-FIX-01', 'poste_fixe', 'individuel', 1, 'RES', 'EMP-014'
    UNION ALL SELECT 'RES-FIX-02', 'poste_fixe', 'individuel', 1, 'RES', 'EMP-015'
    UNION ALL SELECT 'RES-PAR-01', 'poste_partage', 'partage', 1, 'RES', NULL
    UNION ALL SELECT 'RES-POR-01', 'portable', 'individuel', 1, 'RES', 'EMP-016'
    UNION ALL SELECT 'ACC-FIX-02', 'poste_fixe', 'individuel', 1, 'ACC', 'EMP-003'
    UNION ALL SELECT 'ATL-POR-02', 'portable', 'individuel', 1, 'ATL', 'EMP-009'
    UNION ALL SELECT 'RES-PAR-02', 'poste_partage', 'partage', 1, 'RES', NULL
    UNION ALL SELECT 'ACC-FIX-03', 'poste_fixe', 'individuel', 1, 'ACC', 'EMP-004'
    UNION ALL SELECT 'ATL-IMP-02', 'imprimante', 'partage', 1, 'ATL', NULL
    UNION ALL SELECT 'RES-FIX-03', 'poste_fixe', 'individuel', 1, 'RES', 'EMP-017'
    UNION ALL SELECT 'ACC-POR-02', 'portable', 'individuel', 1, 'ACC', 'EMP-005'
    UNION ALL SELECT 'ATL-PAR-03', 'poste_partage', 'partage', 1, 'ATL', NULL
    UNION ALL SELECT 'RES-FIX-04', 'poste_fixe', 'individuel', 1, 'RES', 'EMP-018'
    UNION ALL SELECT 'ACC-IMP-02', 'imprimante', 'partage', 1, 'ACC', NULL
    UNION ALL SELECT 'ATL-FIX-03', 'poste_fixe', 'individuel', 1, 'ATL', 'EMP-010'
    UNION ALL SELECT 'RES-POR-02', 'portable', 'individuel', 1, 'RES', 'EMP-021'
    UNION ALL SELECT 'ACC-PAR-02', 'poste_partage', 'partage', 1, 'ACC', NULL
    UNION ALL SELECT 'ATL-FIX-04', 'poste_fixe', 'individuel', 1, 'ATL', 'EMP-011'
    UNION ALL SELECT 'RES-IMP-01', 'imprimante', 'partage', 1, 'RES', NULL
    UNION ALL SELECT 'ACC-FIX-04', 'poste_fixe', 'individuel', 1, 'ACC', 'EMP-019'
    UNION ALL SELECT 'ATL-POR-03', 'portable', 'individuel', 1, 'ATL', 'EMP-012'
    UNION ALL SELECT 'RES-PAR-03', 'poste_partage', 'partage', 1, 'RES', NULL
    UNION ALL SELECT 'ACC-FIX-05', 'poste_fixe', 'individuel', 1, 'ACC', 'EMP-022'
    UNION ALL SELECT 'ATL-IMP-03', 'imprimante', 'partage', 1, 'ATL', NULL
    UNION ALL SELECT 'RES-FIX-05', 'poste_fixe', 'individuel', 1, 'RES', 'EMP-024'
    UNION ALL SELECT 'ACC-POR-03', 'portable', 'individuel', 1, 'ACC', 'EMP-025'
    UNION ALL SELECT 'ATL-PAR-04', 'poste_partage', 'partage', 1, 'ATL', NULL
    UNION ALL SELECT 'RES-FIX-06', 'poste_fixe', 'individuel', 1, 'RES', 'EMP-027'
    UNION ALL SELECT 'ACC-IMP-03', 'imprimante', 'partage', 1, 'ACC', NULL
) AS m
JOIN departement d   ON d.code_departement = m.dep
LEFT JOIN employe e  ON e.code_employe = m.emp;

-- ---------------------------------------------------------------------
-- Modèles de boîte (modeles.csv) et éléments (elements.csv)
-- ---------------------------------------------------------------------
INSERT INTO modele (code_modele, nom) VALUES
    ('MOD-01', 'Le Passage'),
    ('MOD-02', 'Dernier Tram'),
    ('MOD-03', 'Cartes sur Table'),
    ('MOD-04', 'Les Toits du Campus');

INSERT INTO element (code_element, libelle, unites_en_reserve) VALUES
    ('ELM-01', 'Boîte carton standard', 120),
    ('ELM-02', 'Paquet de cartes Le Passage', 36),
    ('ELM-03', 'Pion bois neutre', 320),
    ('ELM-04', 'Dé à six faces', 110),
    ('ELM-05', 'Livret Le Passage', 42),
    ('ELM-06', 'Paquet de cartes Dernier Tram', 28),
    ('ELM-07', 'Plateau Dernier Tram', 30),
    ('ELM-08', 'Livret Dernier Tram', 29),
    ('ELM-09', 'Paquet de cartes Cartes sur Table', 48),
    ('ELM-10', 'Livret Cartes sur Table', 53),
    ('ELM-11', 'Boîte compacte', 60),
    ('ELM-12', 'Plateau Les Toits du Campus', 24),
    ('ELM-13', 'Paquet de cartes Les Toits du Campus', 26),
    ('ELM-14', 'Livret Les Toits du Campus', 26),
    ('ELM-15', 'Jeton rond', 375),
    ('ELM-16', 'Sachet de rangement', 105);

-- Composition des modèles (composition_modele.csv)
INSERT INTO composition_modele (id_modele, id_element, unites_par_boite)
SELECT m.id_modele, el.id_element, c.unites
FROM (
    SELECT 'MOD-01' AS modele, 'ELM-01' AS element, 1 AS unites
    UNION ALL SELECT 'MOD-01', 'ELM-02', 1
    UNION ALL SELECT 'MOD-01', 'ELM-03', 4
    UNION ALL SELECT 'MOD-01', 'ELM-04', 2
    UNION ALL SELECT 'MOD-01', 'ELM-05', 1
    UNION ALL SELECT 'MOD-01', 'ELM-16', 1
    UNION ALL SELECT 'MOD-02', 'ELM-01', 1
    UNION ALL SELECT 'MOD-02', 'ELM-03', 5
    UNION ALL SELECT 'MOD-02', 'ELM-06', 1
    UNION ALL SELECT 'MOD-02', 'ELM-07', 1
    UNION ALL SELECT 'MOD-02', 'ELM-08', 1
    UNION ALL SELECT 'MOD-02', 'ELM-15', 6
    UNION ALL SELECT 'MOD-03', 'ELM-09', 1
    UNION ALL SELECT 'MOD-03', 'ELM-10', 1
    UNION ALL SELECT 'MOD-03', 'ELM-11', 1
    UNION ALL SELECT 'MOD-03', 'ELM-15', 8
    UNION ALL SELECT 'MOD-04', 'ELM-01', 1
    UNION ALL SELECT 'MOD-04', 'ELM-03', 4
    UNION ALL SELECT 'MOD-04', 'ELM-04', 1
    UNION ALL SELECT 'MOD-04', 'ELM-12', 1
    UNION ALL SELECT 'MOD-04', 'ELM-13', 1
    UNION ALL SELECT 'MOD-04', 'ELM-14', 1
    UNION ALL SELECT 'MOD-04', 'ELM-15', 10
    UNION ALL SELECT 'MOD-04', 'ELM-16', 1
) AS c
JOIN modele m   ON m.code_modele = c.modele
JOIN element el ON el.code_element = c.element;
-- ---------------------------------------------------------------------
-- Organisations clientes et leurs représentants (fictifs).
-- Chaque représentant a un compte AD dans OU=_Externe (groupe GG_externe), login = identifiant.
-- La Ludothèque a DEUX représentants : ils voient les mêmes commandes (droits par organisation).
-- Le mot de passe '!' ne correspond à aucun hash : sans AD, le compte ne peut pas se connecter
-- tant que seed_dev_comptes_locaux.sql ne l'a pas remplacé.
-- ---------------------------------------------------------------------
INSERT INTO organisation (nom) VALUES
    ('Ludothèque du campus'),
    ('Association Les Dés Rieurs'),
    ('BDE Informatique');

INSERT INTO partenaire (identifiant, prenom, nom, email, mot_de_passe_hash, telephone, actif, cree_le, id_organisation)
SELECT p.identifiant, p.prenom, p.nom, p.email, '!', p.telephone, p.actif, CURDATE() - INTERVAL p.jours DAY, o.id_organisation
FROM (
    SELECT 'cverhaegen' AS identifiant, 'Camille' AS prenom, 'Verhaegen' AS nom, 'camille.verhaegen@ludo-campus.test' AS email,
           '065 00 00 01' AS telephone, 1 AS actif, 60 AS jours, 'Ludothèque du campus' AS orga
    UNION ALL SELECT 'lfontaine', 'Lucie', 'Fontaine', 'lucie.fontaine@ludo-campus.test', NULL,           1, 20, 'Ludothèque du campus'
    UNION ALL SELECT 'hlambert',  'Hugo',  'Lambert',  'hugo.lambert@desrieurs.test',     NULL,           1, 45, 'Association Les Dés Rieurs'
    UNION ALL SELECT 'imoreau',   'Inès',  'Moreau',   'ines.moreau@bde-info.test',       '065 00 00 03', 0, 30, 'BDE Informatique'
) AS p
JOIN organisation o ON o.nom = p.orga;
-- Inès (BDE) est désactivée (actif = 0) : sert à tester le refus de connexion d'un compte inactif.

-- ---------------------------------------------------------------------
-- Commandes : une par statut, pour tester tout le cycle de vie
--   0001 remise · 0002 controlee · 0003 en_preparation (validation partielle 6/8, contrôle refusé)
--   0004 validee · 0005 demandee · 0006 annulee
-- ---------------------------------------------------------------------
INSERT INTO commande (code_commande, nb_boites_demandees, nb_boites_validees, statut,
                      date_demande, date_validation, date_remise,
                      id_partenaire, id_modele, id_validateur, id_remettant)
SELECT c.code, c.demandees, c.validees, c.statut,
       NOW() - INTERVAL c.j_demande DAY,
       IF(c.j_validation IS NULL, NULL, NOW() - INTERVAL c.j_validation DAY),
       IF(c.j_remise IS NULL, NULL, NOW() - INTERVAL c.j_remise DAY),
       p.id_partenaire, m.id_modele, v.id_employe, rm.id_employe
FROM (
    SELECT 'CMD-2026-0001' AS code, 10 AS demandees, 10 AS validees, 'remise' AS statut,
           20 AS j_demande, 18 AS j_validation, 5 AS j_remise,
           'camille.verhaegen@ludo-campus.test' AS email, 'MOD-01' AS modele, 'EMP-014' AS valid, 'EMP-001' AS remet
    UNION ALL SELECT 'CMD-2026-0002', 5,  5,    'controlee',      10, 8,    NULL, 'hugo.lambert@desrieurs.test',        'MOD-02', 'EMP-014', NULL
    UNION ALL SELECT 'CMD-2026-0003', 8,  6,    'en_preparation',  6, 4,    NULL, 'lucie.fontaine@ludo-campus.test',    'MOD-04', 'EMP-021', NULL
    UNION ALL SELECT 'CMD-2026-0004', 12, 12,   'validee',         3, 1,    NULL, 'hugo.lambert@desrieurs.test',        'MOD-03', 'EMP-014', NULL
    UNION ALL SELECT 'CMD-2026-0005', 15, NULL, 'demandee',        1, NULL, NULL, 'camille.verhaegen@ludo-campus.test', 'MOD-01', NULL,      NULL
    UNION ALL SELECT 'CMD-2026-0006', 4,  NULL, 'annulee',        15, NULL, NULL, 'ines.moreau@bde-info.test',          'MOD-02', NULL,      NULL
) AS c
JOIN partenaire p   ON p.email = c.email
JOIN modele m       ON m.code_modele = c.modele
LEFT JOIN employe v  ON v.code_employe = c.valid
LEFT JOIN employe rm ON rm.code_employe = c.remet;

-- ---------------------------------------------------------------------
-- Engagements : créés DÈS LA DEMANDE (règle du client) = unités par boîte × boîtes demandées,
-- puis recalculés à la validation avec les boîtes validées.
-- (Les commandes remises gardent leurs lignes comme historique ; elles ne comptent plus dans le disponible.
--  Une commande annulée n'en a pas ici : ses pièces ont été remises en stock.)
-- ---------------------------------------------------------------------
INSERT INTO engagement (id_commande, id_element, quantite_engagee)
SELECT c.id_commande, cm.id_element, cm.unites_par_boite * COALESCE(c.nb_boites_validees, c.nb_boites_demandees)
FROM commande c
JOIN composition_modele cm ON cm.id_modele = c.id_modele
WHERE c.statut IN ('demandee', 'validee', 'en_preparation', 'controlee', 'remise');

-- ---------------------------------------------------------------------
-- Contrôles qualité (par le responsable de l'atelier, EMP-006)
-- ---------------------------------------------------------------------
INSERT INTO controle (date_controle, nb_boites_controlees, nb_boites_conformes, resultat, remarque, id_commande, id_employe)
SELECT NOW() - INTERVAL k.jours DAY, k.controlees, k.conformes, k.resultat, k.remarque, c.id_commande, e.id_employe
FROM (
    SELECT 'CMD-2026-0001' AS code, 7 AS jours, 10 AS controlees, 10 AS conformes, 'conforme' AS resultat, NULL AS remarque
    UNION ALL SELECT 'CMD-2026-0002', 2, 5, 5, 'conforme', 'RAS'
    UNION ALL SELECT 'CMD-2026-0003', 1, 6, 4, 'non_conforme', 'Deux boîtes sans livret : retour en préparation.'
) AS k
JOIN commande c ON c.code_commande = k.code
JOIN employe e  ON e.code_employe = 'EMP-006';

-- ---------------------------------------------------------------------
-- Fiche de fabrication : consignes de l'atelier pour la série en préparation
-- ---------------------------------------------------------------------
INSERT INTO fiche_fabrication (consignes, id_commande)
SELECT 'Vérifier que chaque boîte contient son livret avant de la fermer (contrôle du 1er essai : 2 livrets manquants).\nPoser le plateau en premier, puis les pions dans le sachet.', c.id_commande
FROM commande c
WHERE c.code_commande = 'CMD-2026-0003';

-- ---------------------------------------------------------------------
-- Journal : quelques entrées pour que la page ne soit pas vide
-- ---------------------------------------------------------------------
INSERT INTO journal (date_action, action, cible, adresse_ip, details, id_employe)
SELECT NOW() - INTERVAL 18 DAY, 'COMMANDE_VALIDER', CONCAT('commande#', c.id_commande), '127.0.0.1', '10 boîtes validées', e.id_employe
FROM commande c JOIN employe e ON e.code_employe = 'EMP-014'
WHERE c.code_commande = 'CMD-2026-0001';

-- Aucun document en test : un fichier (LONGBLOB) s'ajoute par l'application, pas en SQL.
