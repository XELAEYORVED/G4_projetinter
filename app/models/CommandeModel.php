<?php
/**
 * L'Inventaire — Table commande : une série de boîtes d'UN modèle, demandée par un partenaire.
 *
 * Cycle de vie (colonne statut) :
 *   demandee → validee → en_preparation → controlee → remise
 *   (annulee possible avant la remise ; un contrôle non conforme renvoie en en_preparation)
 */

declare(strict_types=1);

class CommandeModel extends Model
{
    protected string $table      = 'commande';
    protected string $primaryKey = 'id_commande';
    protected array  $colonnes   = [
        'code_commande', 'nb_boites_demandees', 'nb_boites_validees', 'statut',
        'date_demande', 'date_validation', 'date_remise',
        'id_partenaire', 'id_modele', 'id_validateur', 'id_remettant',
    ];

    /** Statuts : code SQL => [libellé affiché, couleur Bootstrap du badge]. Ordre = cycle de vie. */
    public const STATUTS = [
        'demandee'       => ['Demandée',       'secondary'],
        'validee'        => ['Validée',        'primary'],
        'en_preparation' => ['En préparation', 'warning'],
        'controlee'      => ['Contrôlée',      'info'],
        'remise'         => ['Remise',         'success'],
        'annulee'        => ['Annulée',        'dark'],
    ];

    /**
     * Statuts dont les pièces sont réservées (comptent dans le stock engagé).
     * Règle du client : les pièces sont réservées DÈS LA DEMANDE, jusqu'à la remise ou l'annulation.
     */
    public const STATUTS_ENGAGES = ['demandee', 'validee', 'en_preparation', 'controlee'];

    /** Statuts depuis lesquels on peut encore annuler (tout sauf remise et annulee). */
    public const STATUTS_ANNULABLES = ['demandee', 'validee', 'en_preparation', 'controlee'];

    /** Partie commune des requêtes de lecture : la commande avec son représentant, son organisation et son modèle. */
    private const SELECT_DETAIL = "
        SELECT c.*,
               o.nom AS organisation, p.id_organisation,
               p.prenom AS partenaire_prenom, p.nom AS partenaire_nom,
               p.email AS partenaire_email, p.telephone AS partenaire_telephone,
               m.code_modele, m.nom AS modele_nom,
               CONCAT(v.prenom, ' ', v.nom)  AS validateur_nom,
               CONCAT(r.prenom, ' ', r.nom)  AS remettant_nom
        FROM commande c
        JOIN partenaire p   ON p.id_partenaire = c.id_partenaire
        JOIN organisation o ON o.id_organisation = p.id_organisation
        JOIN modele m       ON m.id_modele = c.id_modele
        LEFT JOIN employe v ON v.id_employe = c.id_validateur
        LEFT JOIN employe r ON r.id_employe = c.id_remettant";

    /**
     * Liste des commandes, les plus récentes d'abord, filtrée ou non par statut et par recherche (code ou organisation).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllAvecDetails(?string $statut = null, string $recherche = ''): array
    {
        $conditions = [];
        $params = [];
        if ($statut !== null) {
            $conditions[] = 'c.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($recherche !== '') {
            // Recherche dans le code de la commande ou le nom de l'organisation.
            // addcslashes : un « % » ou « _ » tapé par l'utilisateur est cherché tel quel, pas comme joker.
            $conditions[] = '(c.code_commande LIKE :q1 OR o.nom LIKE :q2)';
            $motif = '%' . addcslashes($recherche, '%_\\') . '%';
            $params['q1'] = $motif;
            $params['q2'] = $motif;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return $this->query(self::SELECT_DETAIL . $where . ' ORDER BY c.date_demande DESC', $params)->fetchAll();
    }

    /**
     * Une commande avec son partenaire, son modèle, son validateur et son remettant.
     *
     * @return array<string, mixed>|null
     */
    public function findDetail(int $id): ?array
    {
        $ligne = $this->query(self::SELECT_DETAIL . ' WHERE c.id_commande = :id', ['id' => $id])->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Commandes d'UNE organisation (extranet), quel que soit le représentant qui les a passées.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllDeLOrganisation(int $idOrganisation): array
    {
        return $this->query(self::SELECT_DETAIL . ' WHERE p.id_organisation = :o ORDER BY c.date_demande DESC',
            ['o' => $idOrganisation])->fetchAll();
    }

    /**
     * Une commande SEULEMENT si elle appartient à cette organisation, sinon null.
     * Le filtre est dans la requête : changer l'id dans l'URL ne montre pas la commande d'une autre organisation.
     *
     * @return array<string, mixed>|null
     */
    public function findDetailDeLOrganisation(int $id, int $idOrganisation): ?array
    {
        $ligne = $this->query(self::SELECT_DETAIL . ' WHERE c.id_commande = :id AND p.id_organisation = :o',
            ['id' => $id, 'o' => $idOrganisation])->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Nombre de commandes par statut (pour les onglets de filtre et le tableau de bord).
     *
     * @return array<string, int> ex. ['demandee' => 1, 'validee' => 1, …] (0 pour les statuts absents)
     */
    public function compterParStatut(): array
    {
        $compte = array_fill_keys(array_keys(self::STATUTS), 0);
        foreach ($this->query('SELECT statut, COUNT(*) AS n FROM commande GROUP BY statut')->fetchAll() as $ligne) {
            $compte[$ligne['statut']] = (int) $ligne['n'];
        }

        return $compte;
    }

    /**
     * Les pièces nécessaires à la commande : pour chaque élément du modèle,
     * unités par boîte, quantité engagée par cette commande et disponible actuel.
     *
     * Disponible = réserve − pièces engagées par les commandes demandées, validées, en préparation ou contrôlées.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findPieces(int $idCommande): array
    {
        return $this->query("
            SELECT el.id_element, el.code_element, el.libelle, el.unites_en_reserve,
                   cm.unites_par_boite,
                   en.quantite_engagee,
                   el.unites_en_reserve - COALESCE((
                       SELECT SUM(e2.quantite_engagee)
                       FROM engagement e2
                       JOIN commande c2 ON c2.id_commande = e2.id_commande
                       WHERE e2.id_element = el.id_element
                         AND c2.statut IN (" . self::sqlStatutsEngages() . ")
                   ), 0) AS disponible
            FROM commande c
            JOIN composition_modele cm ON cm.id_modele = c.id_modele
            JOIN element el            ON el.id_element = cm.id_element
            LEFT JOIN engagement en    ON en.id_commande = c.id_commande AND en.id_element = el.id_element
            WHERE c.id_commande = :id
            ORDER BY el.code_element", ['id' => $idCommande])->fetchAll();
    }

    /**
     * Change le statut SEULEMENT si la commande est dans un des statuts de départ attendus.
     * Une seule requête UPDATE … WHERE statut IN (…) : vérification et modification sont atomiques,
     * deux clics simultanés ne peuvent pas faire deux fois la transition.
     *
     * @param string[] $depuis statuts de départ autorisés
     * @return bool false si la commande n'existe pas ou n'était pas dans un statut de départ
     */
    public function changerStatut(int $id, array $depuis, string $vers): bool
    {
        // Un marqueur :s0, :s1… par statut de départ (jamais de valeur concaténée dans le SQL).
        $marqueurs = [];
        $params = ['vers' => $vers, 'id' => $id];
        foreach (array_values($depuis) as $i => $statut) {
            $marqueurs[] = ":s$i";
            $params["s$i"] = $statut;
        }

        return $this->query(
            'UPDATE commande SET statut = :vers WHERE id_commande = :id AND statut IN (' . implode(', ', $marqueurs) . ')',
            $params
        )->rowCount() > 0;
    }

    /**
     * Crée une commande « demandee » ET réserve tout de suite ses pièces (règle du client :
     * « les pièces sont réservées à la demande »), en UNE transaction.
     *
     * Les lignes des éléments du modèle sont verrouillées (FOR UPDATE) : deux demandes simultanées
     * sur les mêmes pièces passent l'une après l'autre, la seconde voit le stock déjà réservé.
     *
     * @return array{id: ?int, erreurs: string[]} id de la commande créée, ou erreurs (pièces manquantes)
     */
    public function creer(int $idPartenaire, int $idModele, int $nbBoites): array
    {
        $this->db->beginTransaction();
        try {
            $erreurs = $this->verifierStock($idModele, $nbBoites);
            if ($erreurs !== []) {
                $this->db->rollBack();
                return ['id' => null, 'erreurs' => $erreurs];
            }

            $id = $this->create([
                'code_commande'       => $this->prochainCode(),
                'nb_boites_demandees' => $nbBoites,
                'statut'              => 'demandee',
                'id_partenaire'       => $idPartenaire,
                'id_modele'           => $idModele,
            ]);

            // Une ligne d'engagement par pièce : unités par boîte × boîtes demandées.
            $this->query('
                INSERT INTO engagement (id_commande, id_element, quantite_engagee)
                SELECT :id, cm.id_element, cm.unites_par_boite * :nb
                FROM composition_modele cm
                WHERE cm.id_modele = :modele',
                ['id' => $id, 'nb' => $nbBoites, 'modele' => $idModele]);

            $this->db->commit();
            return ['id' => $id, 'erreurs' => []];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * La réserve confirme la commande : nombre de boîtes validé entre 1 et le nombre demandé.
     * Les pièces sont DÉJÀ réservées depuis la demande : si on valide moins de boîtes,
     * les engagements sont recalculés à la baisse et le surplus redevient disponible.
     * Une transaction : engagements et statut changent ensemble, ou pas du tout.
     *
     * @return string[] messages d'erreur ; tableau vide = validée
     */
    public function valider(int $id, int $nbBoites, int $idValidateur): array
    {
        $this->db->beginTransaction();
        try {
            // La commande, verrouillée : son statut ne peut pas changer pendant qu'on travaille.
            $commande = $this->query(
                'SELECT statut FROM commande WHERE id_commande = :id FOR UPDATE',
                ['id' => $id]
            )->fetch();
            if ($commande === false || $commande['statut'] !== 'demandee') {
                $this->db->rollBack();
                return ['Cette commande n\'est plus au statut « demandée » : elle a peut-être déjà été traitée.'];
            }

            // Engagement de chaque pièce = unités par boîte × boîtes validées (≤ demandées : ne peut que baisser).
            $this->query('
                UPDATE engagement en
                JOIN commande c            ON c.id_commande = en.id_commande
                JOIN composition_modele cm ON cm.id_modele = c.id_modele AND cm.id_element = en.id_element
                SET en.quantite_engagee = cm.unites_par_boite * :nb
                WHERE en.id_commande = :id',
                ['nb' => $nbBoites, 'id' => $id]);

            $this->query("
                UPDATE commande
                SET statut = 'validee', nb_boites_validees = :nb, date_validation = NOW(), id_validateur = :v
                WHERE id_commande = :id",
                ['nb' => $nbBoites, 'v' => $idValidateur, 'id' => $id]);

            $this->db->commit();
            return [];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Vérifie que le disponible de chaque pièce du modèle suffit pour $nbBoites boîtes.
     * À appeler DANS une transaction : verrouille les éléments (FOR UPDATE).
     *
     * @return string[] une phrase par pièce manquante ; vide = stock suffisant
     */
    private function verifierStock(int $idModele, int $nbBoites): array
    {
        $pieces = $this->query('
            SELECT el.id_element, el.libelle, el.unites_en_reserve, cm.unites_par_boite
            FROM composition_modele cm
            JOIN element el ON el.id_element = cm.id_element
            WHERE cm.id_modele = :modele
            FOR UPDATE', ['modele' => $idModele])->fetchAll();

        $erreurs = [];
        foreach ($pieces as $p) {
            $engage = (int) $this->query('
                SELECT COALESCE(SUM(en.quantite_engagee), 0)
                FROM engagement en
                JOIN commande c ON c.id_commande = en.id_commande
                WHERE en.id_element = :element AND c.statut IN (' . self::sqlStatutsEngages() . ')',
                ['element' => $p['id_element']])->fetchColumn();

            $disponible = $p['unites_en_reserve'] - $engage;
            $necessaire = $p['unites_par_boite'] * $nbBoites;
            if ($necessaire > $disponible) {
                $erreurs[] = "{$p['libelle']} : il en faut $necessaire, il n'en reste que $disponible de disponible(s).";
            }
        }

        return $erreurs;
    }

    /** Code de la prochaine commande de l'année : CMD-2026-0007. L'UNIQUE en base empêche tout doublon. */
    private function prochainCode(): string
    {
        $prefixe = 'CMD-' . date('Y') . '-';
        $dernier = (int) $this->query(
            'SELECT COALESCE(MAX(CAST(SUBSTRING(code_commande, 10) AS UNSIGNED)), 0)
             FROM commande WHERE code_commande LIKE :prefixe',
            ['prefixe' => $prefixe . '%']
        )->fetchColumn();

        return $prefixe . str_pad((string) ($dernier + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Liste SQL des statuts engagés : 'demandee', 'validee', …
     * Ces valeurs sont des constantes de la classe (jamais une saisie) : on peut les écrire dans le SQL.
     */
    public static function sqlStatutsEngages(): string
    {
        return "'" . implode("', '", self::STATUTS_ENGAGES) . "'";
    }

    /**
     * Enregistre le contrôle du lot complet (toutes les boîtes validées) d'une commande en préparation.
     * Conforme (toutes les boîtes bonnes) → statut « controlee » ; sinon la commande reste en préparation.
     * Le contrôle et le changement de statut sont dans la même transaction.
     *
     * @return string|null message d'erreur, ou null si le contrôle est enregistré
     */
    public function enregistrerControle(int $id, int $nbConformes, ?string $remarque, int $idControleur): ?string
    {
        $this->db->beginTransaction();
        try {
            $commande = $this->query(
                'SELECT statut, nb_boites_validees FROM commande WHERE id_commande = :id FOR UPDATE',
                ['id' => $id]
            )->fetch();
            if ($commande === false || $commande['statut'] !== 'en_preparation') {
                $this->db->rollBack();
                return 'Seule une commande en préparation peut être contrôlée.';
            }

            $conforme = $nbConformes === $commande['nb_boites_validees'];

            // ControleModel utilise la même connexion (singleton Database) : il est dans la transaction.
            (new ControleModel())->create([
                'nb_boites_controlees' => $commande['nb_boites_validees'],
                'nb_boites_conformes'  => $nbConformes,
                'resultat'             => $conforme ? 'conforme' : 'non_conforme',
                'remarque'             => $remarque,
                'id_commande'          => $id,
                'id_employe'           => $idControleur,
            ]);

            if ($conforme) {
                $this->query("UPDATE commande SET statut = 'controlee' WHERE id_commande = :id", ['id' => $id]);
            }

            $this->db->commit();
            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Remet le lot au partenaire : la commande doit être « controlee » ET son dernier contrôle conforme.
     * Les pièces réservées sortent physiquement de la réserve (unites_en_reserve diminue).
     * Le statut passe à « remise » : ses engagements ne comptent plus dans le stock engagé.
     *
     * @return string|null message d'erreur, ou null si le lot est remis
     */
    public function remettre(int $id, int $idRemettant): ?string
    {
        $this->db->beginTransaction();
        try {
            $commande = $this->query(
                'SELECT statut FROM commande WHERE id_commande = :id FOR UPDATE',
                ['id' => $id]
            )->fetch();
            if ($commande === false || $commande['statut'] !== 'controlee') {
                $this->db->rollBack();
                return 'Seul un lot contrôlé peut être remis.';
            }

            // Règle du CDC : jamais de remise sans contrôle conforme (on regarde le DERNIER contrôle).
            $dernier = $this->query(
                'SELECT resultat FROM controle WHERE id_commande = :id ORDER BY date_controle DESC, id_controle DESC LIMIT 1',
                ['id' => $id]
            )->fetchColumn();
            if ($dernier !== 'conforme') {
                $this->db->rollBack();
                return 'Le dernier contrôle de ce lot n\'est pas conforme : remise impossible.';
            }

            // Sortie de stock : une mise à jour par pièce engagée.
            // La condition « >= » empêche le stock de devenir négatif (colonne UNSIGNED).
            $engagements = $this->query(
                'SELECT id_element, quantite_engagee FROM engagement WHERE id_commande = :id',
                ['id' => $id]
            )->fetchAll();
            foreach ($engagements as $en) {
                $ok = $this->query('
                    UPDATE element SET unites_en_reserve = unites_en_reserve - :q
                    WHERE id_element = :e AND unites_en_reserve >= :q2',
                    ['q' => $en['quantite_engagee'], 'q2' => $en['quantite_engagee'], 'e' => $en['id_element']]
                )->rowCount();
                if ($ok === 0) {
                    $this->db->rollBack();
                    return 'Stock physique insuffisant pour une des pièces : vérifiez la réserve avant de remettre le lot.';
                }
            }

            $this->query("
                UPDATE commande SET statut = 'remise', date_remise = NOW(), id_remettant = :r
                WHERE id_commande = :id", ['r' => $idRemettant, 'id' => $id]);

            $this->db->commit();
            return null;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Contrôles qualité de la commande, du plus récent au plus ancien.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findControles(int $idCommande): array
    {
        return $this->query("
            SELECT ct.*, CONCAT(e.prenom, ' ', e.nom) AS controleur_nom
            FROM controle ct
            JOIN employe e ON e.id_employe = ct.id_employe
            WHERE ct.id_commande = :id
            ORDER BY ct.date_controle DESC", ['id' => $idCommande])->fetchAll();
    }
}
