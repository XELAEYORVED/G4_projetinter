<?php
/**
 * L'Inventaire — Intranet : consultation du journal des actions (lecture seule).
 *
 * Réservé à l'administrateur (ADM) : le journal contient les connexions, les adresses IP
 * et les actions de tout le personnel. Le journal est en ajout seul : aucune action ne le modifie.
 */

declare(strict_types=1);

/** Nombre maximum de lignes affichées (au-delà, il faut affiner les filtres). */
const JOURNAL_LIMITE = 200;

/** GET ?route=journal.index[&action=X][&id_employe=N][&date_debut=AAAA-MM-JJ][&date_fin=AAAA-MM-JJ] */
function journal_index(): void
{
    require_role(['ADM']);

    $journal = new JournalModel();
    $actions = $journal->findActions();
    $employes = (new EmployeModel())->findAllAvecDepartementEtRole();

    // Saisie des filtres (GET : l'URL d'une recherche peut être gardée en favori)
    $saisie = [
        'action'     => saisie($_GET, 'action'),
        'id_employe' => saisie($_GET, 'id_employe'),
        'date_debut' => saisie($_GET, 'date_debut'),
        'date_fin'   => saisie($_GET, 'date_fin'),
    ];
    $erreurs = [];
    $filtres = [];

    // Action : liste blanche = actions déjà présentes dans le journal
    if ($saisie['action'] !== '') {
        if (in_array($saisie['action'], $actions, true)) {
            $filtres['action'] = $saisie['action'];
        } else {
            $erreurs['action'] = 'Action inconnue : choisissez-la dans la liste.';
        }
    }

    // Employé : doit exister dans la liste
    if ($saisie['id_employe'] !== '') {
        $idEmploye = saisie_id($_GET, 'id_employe');
        $existe = $idEmploye !== null
            && in_array($idEmploye, array_column($employes, 'id_employe'), true);
        if ($existe) {
            $filtres['id_employe'] = $idEmploye;
        } else {
            $erreurs['id_employe'] = 'Employé inconnu : choisissez-le dans la liste.';
        }
    }

    // Dates : format AAAA-MM-JJ et date réelle (refuse le 31/02)
    foreach (['date_debut', 'date_fin'] as $champ) {
        if ($saisie[$champ] === '') {
            continue;
        }
        if (date_valide($saisie[$champ])) {
            $filtres[$champ] = $saisie[$champ];
        } else {
            $erreurs[$champ] = 'Date invalide (format attendu : jj/mm/aaaa).';
        }
    }
    if (isset($filtres['date_debut'], $filtres['date_fin']) && $filtres['date_debut'] > $filtres['date_fin']) {
        $erreurs['date_fin'] = 'La date de fin doit être après la date de début.';
        unset($filtres['date_fin']);
    }

    // On demande une ligne de plus que la limite : si elle existe, la liste est tronquée.
    $lignes = $journal->findRecents(JOURNAL_LIMITE + 1, $filtres);
    $tronque = count($lignes) > JOURNAL_LIMITE;

    http_response_code($erreurs === [] ? 200 : 422);
    render('intranet/journal/index', [
        'titre'    => 'Journal',
        'lignes'   => array_slice($lignes, 0, JOURNAL_LIMITE),
        'tronque'  => $tronque,
        'actions'  => $actions,
        'employes' => $employes,
        'saisie'   => $saisie,
        'erreurs'  => $erreurs,
        'filtre'   => $filtres !== [],
    ]);
}
