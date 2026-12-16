<?php
/**
 * L'Inventaire — Extranet : bon de retrait d'une de MES commandes (imprimable).
 *
 * Le partenaire peut l'imprimer et le présenter à l'accueil. Il ne contient que la quantité
 * et le résultat du contrôle, jamais la fiche de fabrication (réponse 13 du client).
 */

declare(strict_types=1);

/** Statuts pour lesquels un bon de retrait existe. */
const BON_STATUTS = ['controlee', 'remise'];

/** GET ?route=bon.show&id=N (N = id d'une commande de mon organisation) */
function bon_show(): void
{
    $id = saisie_id($_GET, 'id');
    $commandes = new CommandeModel();
    // Filtre sur l'organisation de la SESSION : la commande d'une autre donne une 404.
    $commande = $id === null ? null : $commandes->findDetailDeLOrganisation($id, partenaire_connecte()['id_organisation']);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }
    if (!in_array($commande['statut'], BON_STATUTS, true)) {
        flash('info', 'Le bon de retrait sera disponible quand votre lot sera prêt.');
        redirect('commande.show', ['id' => $id]);
    }

    render('impression/bon', [
        'titre'    => 'Bon de retrait ' . $commande['code_commande'],
        'commande' => $commande,
        'controle' => $commandes->findControles($id)[0] ?? null,
        'retour'   => url('commande.show', ['id' => $id]),
    ], 'impression');
}
