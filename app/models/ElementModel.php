<?php
/**
 * L'Inventaire — Table element : une pièce de la réserve (pion, plateau, livret…).
 *
 *   en stock     = unites_en_reserve (ce qu'il y a physiquement sur l'étagère)
 *   réservé      = somme des quantités engagées par les commandes en cours
 *   encore libre = en stock − réservé (calculé, jamais stocké)
 *
 * Entrées et corrections de stock : par la réserve (réponse 8 du client), tracées dans le journal.
 */

declare(strict_types=1);

class ElementModel extends Model
{
    protected string $table      = 'element';
    protected string $primaryKey = 'id_element';
    protected array  $colonnes   = ['code_element', 'libelle', 'unites_en_reserve'];

    /** Plafond d'une saisie de stock (garde-fou contre une faute de frappe). */
    public const QUANTITE_MAX = 100000;

    /**
     * Requête commune : chaque élément avec son réservé, son libre et le nombre minimal
     * de boîtes encore réalisables parmi les jeux qui l'utilisent (NULL s'il n'est dans aucun jeu).
     */
    private function sqlStock(): string
    {
        return "
            SELECT s.*,
                   (SELECT MIN(FLOOR(GREATEST(s.libre, 0) / cm.unites_par_boite))
                    FROM composition_modele cm WHERE cm.id_element = s.id_element) AS boites_min
            FROM (
                SELECT el.id_element, el.code_element, el.libelle, el.unites_en_reserve,
                       COALESCE(SUM(en.quantite_engagee), 0) AS reserve,
                       el.unites_en_reserve - COALESCE(SUM(en.quantite_engagee), 0) AS libre
                FROM element el
                LEFT JOIN engagement en ON en.id_element = el.id_element
                    AND en.id_commande IN (SELECT id_commande FROM commande
                                           WHERE statut IN (" . CommandeModel::sqlStatutsEngages() . "))
                GROUP BY el.id_element
            ) AS s";
    }

    /**
     * Tous les éléments avec leur stock, les alertes en premier.
     *
     * @return array<int, array<string, mixed>> + clé 'alerte' (bool)
     */
    public function findAllAvecStock(): array
    {
        $elements = $this->query($this->sqlStock() . ' ORDER BY s.code_element')->fetchAll();
        foreach ($elements as &$el) {
            $el['alerte'] = self::estEnAlerte($el);
        }
        unset($el);

        // Les pièces en alerte d'abord (tri stable : l'ordre des codes est gardé à l'intérieur de chaque groupe).
        usort($elements, static fn (array $a, array $b): int => $b['alerte'] <=> $a['alerte']);

        return $elements;
    }

    /**
     * Un élément avec son stock, ou null.
     *
     * @return array<string, mixed>|null
     */
    public function findAvecStock(int $id): ?array
    {
        $el = $this->query($this->sqlStock() . ' WHERE s.id_element = :id', ['id' => $id])->fetch();
        if ($el === false) {
            return null;
        }
        $el['alerte'] = self::estEnAlerte($el);

        return $el;
    }

    /**
     * Jeux qui utilisent cet élément, avec les unités par boîte et les boîtes encore réalisables.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findModelesUtilisateurs(int $id, int $libre): array
    {
        $modeles = $this->query('
            SELECT m.id_modele, m.code_modele, m.nom, cm.unites_par_boite
            FROM composition_modele cm
            JOIN modele m ON m.id_modele = cm.id_modele
            WHERE cm.id_element = :id
            ORDER BY m.nom', ['id' => $id])->fetchAll();
        foreach ($modeles as &$m) {
            $m['boites_possibles'] = intdiv(max($libre, 0), $m['unites_par_boite']);
        }
        unset($m);

        return $modeles;
    }

    /** Nombre d'éléments en alerte (pour le tableau de bord). */
    public function compterAlertes(): int
    {
        return count(array_filter($this->findAllAvecStock(), static fn (array $el): bool => $el['alerte']));
    }

    /**
     * Entrée de stock : des pièces arrivent dans la réserve.
     * UPDATE relatif (stock + quantité) : correct même si quelqu'un modifie le stock au même moment.
     */
    public function ajouterStock(int $id, int $quantite): bool
    {
        return $this->query(
            'UPDATE element SET unites_en_reserve = unites_en_reserve + :q WHERE id_element = :id',
            ['q' => $quantite, 'id' => $id]
        )->rowCount() > 0;
    }

    /** Correction après inventaire : on remplace le stock par la quantité réellement comptée. */
    public function corrigerStock(int $id, int $quantiteComptee): bool
    {
        return $this->update($id, ['unites_en_reserve' => $quantiteComptee]);
    }

    /** Règle d'alerte : la pièce ne permet plus STOCK_ALERTE_BOITES boîtes d'un jeu qui l'utilise. */
    private static function estEnAlerte(array $el): bool
    {
        return $el['boites_min'] !== null && (int) $el['boites_min'] < STOCK_ALERTE_BOITES;
    }
}
