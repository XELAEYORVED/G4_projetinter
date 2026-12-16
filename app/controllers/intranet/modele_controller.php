<?php
/**
 * L'Inventaire — Intranet : modèles de boîte (lecture seule, tous les employés).
 *
 * Répond à la question du CDC : « combien de boîtes peut-on encore faire, et quelle pièce bloque ? »
 * La composition des modèles vient du client (CSV) : pas de création ni de modification ici.
 */

declare(strict_types=1);

/** GET ?route=modele.index — les jeux avec leurs boîtes possibles et leur pièce limitante. */
function modele_index(): void
{
    render('intranet/modele/index', [
        'titre'   => 'Modèles de boîte',
        'modeles' => (new ModeleModel())->findAllAvecBoitesPossibles(),
    ]);
}

/**
 * GET ?route=modele.show&id=N[&nb=X] — composition d'un jeu, pièce limitante,
 * et simulateur « pour X boîtes, il manque… » (lecture seule : rien n'est réservé).
 */
function modele_show(): void
{
    $id = saisie_id($_GET, 'id');
    $modeles = new ModeleModel();
    $modele = $id === null ? null : $modeles->findById($id);
    if ($modele === null) {
        afficher_erreur(404, 'Ce modèle n\'existe pas.');
    }

    $pieces = $modeles->findPiecesAvecBoitesPossibles($id);
    $boitesPossibles = $pieces === [] ? 0 : (int) $pieces[0]['boites_possibles'];

    // Simulateur : seulement si un nombre a été demandé.
    $saisieNb = saisie($_GET, 'nb');
    $simulation = null;
    $erreurs = [];
    if ($saisieNb !== '') {
        $nb = filter_var($saisieNb, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        if ($nb === false) {
            $erreurs['nb'] = 'Indiquez un nombre entier entre 1 et 1000.';
            http_response_code(422);
        } else {
            $simulation = ['nb' => $nb, 'manques' => modele_simuler($pieces, $nb)];
        }
    }

    render('intranet/modele/show', [
        'titre'           => $modele['nom'],
        'modele'          => $modele,
        'pieces'          => $pieces,
        'boitesPossibles' => $boitesPossibles,
        'simulation'      => $simulation,
        'erreurs'         => $erreurs,
        'saisieNb'        => $saisieNb,
    ]);
}

/**
 * Pour $nb boîtes : ce qu'il manque pièce par pièce (seulement les pièces en manque).
 *
 * @param array<int, array<string, mixed>> $pieces lignes de findPiecesAvecBoitesPossibles()
 * @return array<int, array{libelle: string, id_element: int, necessaire: int, libre: int, manque: int}>
 */
function modele_simuler(array $pieces, int $nb): array
{
    $manques = [];
    foreach ($pieces as $p) {
        $necessaire = $p['unites_par_boite'] * $nb;
        $libre = max((int) $p['disponible'], 0);
        if ($necessaire > $libre) {
            $manques[] = [
                'libelle'    => $p['libelle'],
                'id_element' => $p['id_element'],
                'necessaire' => $necessaire,
                'libre'      => $libre,
                'manque'     => $necessaire - $libre,
            ];
        }
    }

    return $manques;
}
