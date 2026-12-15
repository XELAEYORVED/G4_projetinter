<?php
/**
 * L'Inventaire — Table materiel : le parc informatique (repris de materiel.csv du client).
 * Consulté en lecture seule par l'administrateur.
 */

declare(strict_types=1);

class MaterielModel extends Model
{
    protected string $table      = 'materiel';
    protected string $primaryKey = 'id_materiel';
    protected array  $colonnes   = [
        'code_materiel', 'type', 'usage', 'connecte_reseau', 'id_departement', 'id_employe',
    ];

    /** Types de matériel : valeur de l'ENUM SQL => libellé affiché. */
    public const TYPES = [
        'poste_fixe'    => 'Poste fixe',
        'poste_partage' => 'Poste fixe partagé',
        'portable'      => 'Portable',
        'imprimante'    => 'Imprimante réseau',
    ];

    /** Usages : valeur de l'ENUM SQL => libellé affiché. */
    public const USAGES = [
        'individuel' => 'Individuel',
        'partage'    => 'Partagé',
    ];

    /**
     * Le matériel avec son département et la personne à qui il est attribué,
     * filtré ou non par département (code) et par type.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllAvecDetails(?string $codeDepartement = null, ?string $type = null): array
    {
        $conditions = [];
        $params = [];
        if ($codeDepartement !== null) {
            $conditions[] = 'd.code_departement = :dep';
            $params['dep'] = $codeDepartement;
        }
        if ($type !== null) {
            $conditions[] = 'm.type = :type';
            $params['type'] = $type;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return $this->query(
            "SELECT m.*, d.code_departement, d.libelle AS departement_libelle,
                    e.code_employe, CONCAT(e.prenom, ' ', e.nom) AS employe_nom, e.actif AS employe_actif
             FROM materiel m
             JOIN departement d ON d.id_departement = m.id_departement
             LEFT JOIN employe e ON e.id_employe = m.id_employe
             $where
             ORDER BY d.code_departement, m.code_materiel",
            $params
        )->fetchAll();
    }

    /**
     * Nombre de matériels par département et par type (tableau récapitulatif).
     *
     * @return array<string, array<string, int>> ex. ['ACC' => ['poste_fixe' => 3, …], …]
     */
    public function compterParDepartementEtType(): array
    {
        $compte = [];
        $lignes = $this->query(
            'SELECT d.code_departement, m.type, COUNT(*) AS n
             FROM materiel m
             JOIN departement d ON d.id_departement = m.id_departement
             GROUP BY d.code_departement, m.type'
        )->fetchAll();

        foreach ($lignes as $l) {
            $compte[$l['code_departement']] ??= array_fill_keys(array_keys(self::TYPES), 0);
            $compte[$l['code_departement']][$l['type']] = (int) $l['n'];
        }
        ksort($compte);

        return $compte;
    }
}
