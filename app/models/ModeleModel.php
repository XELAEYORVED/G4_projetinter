<?php
/**
 * L'Inventaire — Table modele : un modèle de boîte de jeu (ex. « Le Passage »).
 *
 * Calcule le nombre de boîtes encore réalisables et la pièce limitante :
 * pour chaque pièce du modèle, boîtes possibles = disponible ÷ unités par boîte (arrondi vers le bas) ;
 * le modèle est limité par la pièce qui en permet le MOINS.
 */

declare(strict_types=1);

class ModeleModel extends Model
{
    protected string $table      = 'modele';
    protected string $primaryKey = 'id_modele';
    protected array  $colonnes   = ['code_modele', 'nom'];

    /**
     * Boîtes possibles par pièce du modèle (une ligne par élément), de la plus limitante à la moins limitante.
     * Disponible = réserve − pièces réservées par les commandes en cours.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findPiecesAvecBoitesPossibles(int $idModele): array
    {
        return $this->query("
            SELECT el.id_element, el.code_element, el.libelle, cm.unites_par_boite, d.disponible,
                   FLOOR(GREATEST(d.disponible, 0) / cm.unites_par_boite) AS boites_possibles
            FROM composition_modele cm
            JOIN element el ON el.id_element = cm.id_element
            JOIN (
                SELECT e.id_element,
                       e.unites_en_reserve - COALESCE(SUM(en.quantite_engagee), 0) AS disponible
                FROM element e
                LEFT JOIN engagement en ON en.id_element = e.id_element
                    AND en.id_commande IN (SELECT id_commande FROM commande
                                           WHERE statut IN (" . CommandeModel::sqlStatutsEngages() . "))
                GROUP BY e.id_element
            ) AS d ON d.id_element = el.id_element
            WHERE cm.id_modele = :modele
            ORDER BY boites_possibles, el.code_element", ['modele' => $idModele])->fetchAll();
    }

    /**
     * Tous les modèles avec leur nombre de boîtes possibles et leur pièce limitante.
     *
     * @return array<int, array<string, mixed>> chaque ligne : id_modele, code_modele, nom, nb_pieces,
     *                                           boites_possibles, piece_limitante, id_piece_limitante
     */
    public function findAllAvecBoitesPossibles(): array
    {
        $modeles = $this->findAll('nom');
        foreach ($modeles as &$modele) {
            $pieces = $this->findPiecesAvecBoitesPossibles($modele['id_modele']);
            // Pièces triées de la plus limitante à la moins limitante : la première fixe le maximum.
            $modele['boites_possibles']   = $pieces === [] ? 0 : (int) $pieces[0]['boites_possibles'];
            $modele['piece_limitante']    = $pieces === [] ? null : $pieces[0]['libelle'];
            $modele['id_piece_limitante'] = $pieces === [] ? null : $pieces[0]['id_element'];
            $modele['nb_pieces']          = count($pieces);
        }
        unset($modele);   // casse la référence créée par le foreach (&$modele)

        return $modeles;
    }
}
