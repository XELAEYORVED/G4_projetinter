<?php
/**
 * L'Inventaire — Intranet : tableau de bord (accessible à tous les employés connectés).
 * Pour l'instant : accueil de l'employé. Les blocs par rôle (lots prêts, commandes à valider…)
 * seront ajoutés avec les modules Commandes et Stock.
 */

declare(strict_types=1);

/** GET ?route=dashboard.index */
function dashboard_index(): void
{
    render('intranet/dashboard/index', [
        'titre'   => 'Tableau de bord',
        'employe' => employe_connecte(),
    ]);
}
