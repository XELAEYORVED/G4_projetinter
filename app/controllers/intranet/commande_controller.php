<?php
/**
 * L'Inventaire — Intranet : module Commandes.
 *
 * Lecture (liste, fiche) : tous les employés connectés.
 * Actions (valider, préparer, contrôler, remettre, annuler) : selon le rôle — étapes suivantes.
 */

declare(strict_types=1);

/** GET ?route=commande.index[&statut=validee] — liste, filtrable par statut. */
function commande_index(): void
{
    $statut = saisie($_GET, 'statut');
    // Liste blanche : un statut inconnu dans l'URL est ignoré (on affiche tout).
    if (!array_key_exists($statut, CommandeModel::STATUTS)) {
        $statut = '';
    }

    $commandes = new CommandeModel();

    render('intranet/commande/index', [
        'titre'          => 'Commandes',
        'commandes'      => $commandes->findAllAvecDetails($statut === '' ? null : $statut),
        'compteParStatut' => $commandes->compterParStatut(),
        'statutActif'    => $statut,
    ]);
}

/** GET ?route=commande.show&id=N — fiche d'une commande. */
function commande_show(): void
{
    $id = saisie_id($_GET, 'id');
    $commandes = new CommandeModel();
    $commande = $id === null ? null : $commandes->findDetail($id);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    render('intranet/commande/show', [
        'titre'     => 'Commande ' . $commande['code_commande'],
        'commande'  => $commande,
        'pieces'    => $commandes->findPieces($id),
        'controles' => $commandes->findControles($id),
    ]);
}
