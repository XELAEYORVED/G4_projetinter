<?php
/**
 * L'Inventaire — Intranet : module Stock des éléments.
 *
 * Lecture (liste, fiche) : tous les employés.
 * Entrée de stock et correction après inventaire : réserve (RES) et admin (réponse 8 du client).
 */

declare(strict_types=1);

/** GET ?route=element.index — stock de toutes les pièces, alertes en premier. */
function element_index(): void
{
    $elements = (new ElementModel())->findAllAvecStock();

    render('intranet/element/index', [
        'titre'      => 'Stock des éléments',
        'elements'   => $elements,
        'nbAlertes'  => count(array_filter($elements, static fn (array $el): bool => $el['alerte'])),
    ]);
}

/** GET ?route=element.show&id=N — fiche d'une pièce (stock, jeux qui l'utilisent, formulaires). */
function element_show(): void
{
    element_afficher_fiche(saisie_id($_GET, 'id') ?? 0);
}

/** POST ?route=element.entree&id=N — des pièces arrivent dans la réserve. Rôles : RES, ADM. */
function element_entree(): void
{
    exiger_post();
    csrf_verifier();
    require_role(['RES', 'ADM']);

    $elements = new ElementModel();
    $element = element_charger($elements);
    $id = $element['id_element'];

    $saisie = [
        'quantite_entree' => saisie($_POST, 'quantite_entree'),
        'motif_entree'    => saisie($_POST, 'motif_entree'),
    ];
    $erreurs = [];
    $quantite = filter_var($saisie['quantite_entree'], FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => ElementModel::QUANTITE_MAX]]);
    if ($quantite === false) {
        $erreurs['quantite_entree'] = 'Indiquez un nombre entier entre 1 et ' . ElementModel::QUANTITE_MAX . '.';
    }
    if (mb_strlen($saisie['motif_entree']) > 200) {
        $erreurs['motif_entree'] = 'Le motif ne peut pas dépasser 200 caractères.';
    }
    if ($erreurs !== []) {
        element_afficher_fiche($id, $erreurs, $saisie, 422);
        return;
    }

    $elements->ajouterStock($id, $quantite);
    $avant = $element['unites_en_reserve'];
    journaliser('STOCK_ENTREE', 'element#' . $id,
        "+$quantite ($avant → " . ($avant + $quantite) . ')' . ($saisie['motif_entree'] !== '' ? ' : ' . $saisie['motif_entree'] : ''));
    flash('success', "Entrée enregistrée : +$quantite « {$element['libelle']} ».");
    redirect('element.show', ['id' => $id]);
}

/** POST ?route=element.corriger&id=N — correction après inventaire (quantité comptée). Rôles : RES, ADM. */
function element_corriger(): void
{
    exiger_post();
    csrf_verifier();
    require_role(['RES', 'ADM']);

    $elements = new ElementModel();
    $element = element_charger($elements);
    $id = $element['id_element'];

    $saisie = [
        'quantite_comptee' => saisie($_POST, 'quantite_comptee'),
        'motif_correction' => saisie($_POST, 'motif_correction'),
    ];
    $erreurs = [];
    $compte = filter_var($saisie['quantite_comptee'], FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => ElementModel::QUANTITE_MAX]]);
    if ($compte === false) {
        $erreurs['quantite_comptee'] = 'Indiquez un nombre entier entre 0 et ' . ElementModel::QUANTITE_MAX . '.';
    }
    // Une correction modifie le stock sans livraison : il faut toujours dire pourquoi.
    if ($saisie['motif_correction'] === '') {
        $erreurs['motif_correction'] = 'Expliquez la correction (ex. inventaire, pièces abîmées).';
    } elseif (mb_strlen($saisie['motif_correction']) > 200) {
        $erreurs['motif_correction'] = 'Le motif ne peut pas dépasser 200 caractères.';
    }
    if ($erreurs !== []) {
        element_afficher_fiche($id, $erreurs, $saisie, 422);
        return;
    }

    $elements->corrigerStock($id, $compte);
    journaliser('STOCK_CORRIGER', 'element#' . $id,
        "{$element['unites_en_reserve']} → $compte : {$saisie['motif_correction']}");

    if ($compte < $element['reserve']) {
        // Pas bloquant (c'est la réalité de l'étagère), mais il faut le voir tout de suite.
        flash('warning', "Stock corrigé à $compte, mais " . $element['reserve'] . ' sont réservés par des commandes en cours : '
            . ($element['reserve'] - $compte) . ' manquent.');
    } else {
        flash('success', "Stock de « {$element['libelle']} » corrigé : {$element['unites_en_reserve']} → $compte.");
    }
    redirect('element.show', ['id' => $id]);
}

/**
 * Élément de l'URL (?id=N) avec son stock, ou page 404.
 *
 * @return array<string, mixed>
 */
function element_charger(ElementModel $elements): array
{
    $id = saisie_id($_GET, 'id');
    $element = $id === null ? null : $elements->findAvecStock($id);
    if ($element === null) {
        afficher_erreur(404, 'Cette pièce n\'existe pas.');
    }

    return $element;
}

/**
 * Fiche d'une pièce (aussi réaffichée en 422 après une erreur de formulaire).
 *
 * @param array<string, string> $erreurs
 * @param array<string, string> $saisie
 */
function element_afficher_fiche(int $id, array $erreurs = [], array $saisie = [], int $code = 200): void
{
    $elements = new ElementModel();
    $element = $elements->findAvecStock($id);
    if ($element === null) {
        afficher_erreur(404, 'Cette pièce n\'existe pas.');
    }

    http_response_code($code);
    render('intranet/element/show', [
        'titre'    => $element['libelle'],
        'element'  => $element,
        'modeles'  => $elements->findModelesUtilisateurs($id, (int) $element['libre']),
        'erreurs'  => $erreurs,
        'saisie'   => $saisie,
    ]);
}
