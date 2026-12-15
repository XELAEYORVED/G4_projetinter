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
