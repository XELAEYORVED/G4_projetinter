<?php
/**
 * L'Inventaire — Intranet : parc informatique (lecture seule).
 *
 * Réservé à l'administrateur (ADM). Les données viennent de materiel.csv du client ;
 * l'application ne les modifie pas.
 */

declare(strict_types=1);

/** GET ?route=materiel.index[&departement=ACC][&type=portable] — liste du matériel, filtrable. */
function materiel_index(): void
{
    require_role(['ADM']);

    $departements = (new DepartementModel())->findAll('code_departement');

    // Filtres en liste blanche : une valeur inconnue dans l'URL est ignorée (on affiche tout).
    $departement = saisie($_GET, 'departement');
    if (!in_array($departement, array_column($departements, 'code_departement'), true)) {
        $departement = '';
    }
    $type = saisie($_GET, 'type');
    if (!array_key_exists($type, MaterielModel::TYPES)) {
        $type = '';
    }

    $materiel = new MaterielModel();

    render('intranet/materiel/index', [
        'titre'          => 'Parc informatique',
        'materiels'      => $materiel->findAllAvecDetails($departement === '' ? null : $departement, $type === '' ? null : $type),
        'recapitulatif'  => $materiel->compterParDepartementEtType(),
        'departements'   => $departements,
        'departementActif' => $departement,
        'typeActif'      => $type,
    ]);
}
