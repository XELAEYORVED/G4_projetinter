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
    protected array  $colonnes   = ['consignes', 'id_commande'];

    /** Longueur maximale des consignes (garde-fou ; la colonne TEXT accepte 65 535 octets). */
    public const CONSIGNES_MAX = 5000;

    /**
     * La fiche d'une commande, ou null si l'atelier n'a pas encore écrit de consignes.
     *
     * @return array<string, mixed>|null
     */
    public function findDeCommande(int $idCommande): ?array
    {
        $ligne = $this->query(
            'SELECT * FROM fiche_fabrication WHERE id_commande = :c',
            ['c' => $idCommande]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Crée la fiche de la commande ou remplace ses consignes (une seule requête :
     * la contrainte UNIQUE sur id_commande transforme l'INSERT en UPDATE si la fiche existe).
     * L'auteur de la modification est noté dans le journal par le contrôleur.
     */
    public function enregistrer(int $idCommande, string $consignes): void
    {
        $this->query(
            'INSERT INTO fiche_fabrication (consignes, id_commande)
             VALUES (:consignes, :commande)
             ON DUPLICATE KEY UPDATE consignes = :consignes2',
            // Marqueur répété sous un autre nom : VALUES() est obsolète en MySQL 8.
            ['consignes' => $consignes, 'commande' => $idCommande, 'consignes2' => $consignes]
        );
    }
}
