<?php
/**
 * L'Inventaire — Table fiche_fabrication : consignes d'assemblage d'une commande (une fiche au plus par commande).
 *
 * La fiche affichée à l'atelier est surtout CALCULÉE (modèle, nombre de boîtes, pièces à réunir :
 * CommandeModel::findPieces()). Cette table ne garde que la partie écrite par l'atelier.
 * Fiche INTERNE : jamais montrée au partenaire (réponse 13 du client).
 */

declare(strict_types=1);

class FicheFabricationModel extends Model
{
    protected string $table      = 'fiche_fabrication';
    protected string $primaryKey = 'id_fiche';
    protected array  $colonnes   = ['consignes', 'id_commande', 'id_employe'];

    /** Longueur maximale des consignes (garde-fou ; la colonne TEXT accepte 65 535 octets). */
    public const CONSIGNES_MAX = 5000;

    /**
     * La fiche d'une commande, avec le nom du dernier employé qui l'a modifiée, ou null.
     *
     * @return array<string, mixed>|null
     */
    public function findDeCommande(int $idCommande): ?array
    {
        $ligne = $this->query(
            "SELECT f.*, CONCAT(e.prenom, ' ', e.nom) AS employe_nom
             FROM fiche_fabrication f
             LEFT JOIN employe e ON e.id_employe = f.id_employe
             WHERE f.id_commande = :c",
            ['c' => $idCommande]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Crée la fiche de la commande ou remplace ses consignes (une seule requête :
     * la contrainte UNIQUE sur id_commande transforme l'INSERT en UPDATE si la fiche existe).
     */
    public function enregistrer(int $idCommande, string $consignes, int $idEmploye): void
    {
        $this->query(
            'INSERT INTO fiche_fabrication (consignes, id_commande, id_employe)
             VALUES (:consignes, :commande, :employe)
             ON DUPLICATE KEY UPDATE consignes = :consignes2, id_employe = :employe2',
            // Marqueurs répétés sous un autre nom : VALUES() est obsolète en MySQL 8.
            ['consignes' => $consignes, 'commande' => $idCommande, 'employe' => $idEmploye,
             'consignes2' => $consignes, 'employe2' => $idEmploye]
        );
    }
}
