<?php
/**
 * L'Inventaire — Extranet : page d'accueil (publique ; contenu adapté si un partenaire est connecté).
 */

declare(strict_types=1);

/** GET ?route=accueil.index */
function accueil_index(): void
{
    render('extranet/accueil/index', [
        'titre'      => 'Accueil',
        'partenaire' => partenaire_connecte(),
    ], 'extranet');
}
