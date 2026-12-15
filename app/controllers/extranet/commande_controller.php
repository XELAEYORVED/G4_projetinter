<?php
/**
 * L'Inventaire — Extranet : les commandes du partenaire connecté.
 *
 * Un partenaire ne voit et ne crée QUE ses propres commandes : l'id du partenaire vient
 * toujours de la session (partenaire_connecte()), jamais du formulaire ni de l'URL.
 * Il voit la quantité confirmée et l'avancement, pas la fiche de fabrication (réponse 13 du client).
 */

declare(strict_types=1);

/** GET ?route=commande.index — mes commandes. */
function commande_index(): void
{
    render('extranet/commande/index', [
        'titre'     => 'Mes commandes',
        'commandes' => (new CommandeModel())->findAllDuPartenaire(partenaire_connecte()['id']),
    ], 'extranet');
}

/** GET ?route=commande.show&id=N — suivi d'une de mes commandes. */
function commande_show(): void
{
    $id = saisie_id($_GET, 'id');
    $commande = $id === null ? null
        : (new CommandeModel())->findDetailDuPartenaire($id, partenaire_connecte()['id']);

    // 404 (et pas 403) pour la commande d'un autre : on ne révèle même pas qu'elle existe.
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    render('extranet/commande/show', [
        'titre'    => 'Commande ' . $commande['code_commande'],
        'commande' => $commande,
    ], 'extranet');
}
