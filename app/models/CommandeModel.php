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

    /** Statuts dont les pièces sont réservées (comptent dans le stock engagé). */
    public const STATUTS_ENGAGES = ['validee', 'en_preparation', 'controlee'];

    /** Partie commune des requêtes de lecture : la commande avec son partenaire et son modèle. */
    private const SELECT_DETAIL = "
        SELECT c.*,
               p.organisation, p.prenom AS partenaire_prenom, p.nom AS partenaire_nom,
               p.email AS partenaire_email, p.telephone AS partenaire_telephone,
               m.code_modele, m.nom AS modele_nom,
               CONCAT(v.prenom, ' ', v.nom)  AS validateur_nom,
               CONCAT(r.prenom, ' ', r.nom)  AS remettant_nom
        FROM commande c
        JOIN partenaire p   ON p.id_partenaire = c.id_partenaire
        JOIN modele m       ON m.id_modele = c.id_modele
        LEFT JOIN employe v ON v.id_employe = c.id_validateur
        LEFT JOIN employe r ON r.id_employe = c.id_remettant";

    /**
     * Liste des commandes, les plus récentes d'abord, filtrée ou non par statut.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllAvecDetails(?string $statut = null): array
    {
        if ($statut !== null) {
            return $this->query(self::SELECT_DETAIL . ' WHERE c.statut = :statut ORDER BY c.date_demande DESC',
                ['statut' => $statut])->fetchAll();
        }

        return $this->query(self::SELECT_DETAIL . ' ORDER BY c.date_demande DESC')->fetchAll();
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
     * unités par boîte, quantité engagée (si validée) et disponible actuel.
     *
     * Disponible = réserve − pièces engagées par les commandes validées / en préparation / contrôlées.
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
                         AND c2.statut IN ('validee', 'en_preparation', 'controlee')
                   ), 0) AS disponible
            FROM commande c
            JOIN composition_modele cm ON cm.id_modele = c.id_modele
            JOIN element el            ON el.id_element = cm.id_element
            LEFT JOIN engagement en    ON en.id_commande = c.id_commande AND en.id_element = el.id_element
            WHERE c.id_commande = :id
            ORDER BY el.code_element", ['id' => $idCommande])->fetchAll();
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
