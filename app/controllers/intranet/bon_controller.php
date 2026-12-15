<?php
/**
 * L'Inventaire — Intranet : bon de retrait d'un lot (imprimable).
 *
 * CDC : « l'accueil doit pouvoir retrouver un lot au moment du retrait et imprimer le bon associé »
 * et « retrouver les bons déjà remis ». Rôles : ACC, RES, ADM (matrice des droits).
 * Le bon existe dès que le lot est contrôlé conforme (statut controlee) et reste réimprimable après la remise.
 * Il est construit à partir de la base : n'importe quel poste peut le réimprimer.
 */

declare(strict_types=1);

/** Statuts pour lesquels un bon de retrait existe. */
const BON_STATUTS = ['controlee', 'remise'];

/** GET ?route=bon.show&id=N (N = id de la commande) */
function bon_show(): void
{
    require_role(['ACC', 'RES', 'ADM']);

    $id = saisie_id($_GET, 'id');
    $commandes = new CommandeModel();
    $commande = $id === null ? null : $commandes->findDetail($id);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }
    if (!in_array($commande['statut'], BON_STATUTS, true)) {
        flash('warning', "Pas encore de bon de retrait pour {$commande['code_commande']} : le lot doit d'abord être contrôlé conforme.");
        redirect('commande.show', ['id' => $id]);
    }

    render('impression/bon', [
        'titre'    => 'Bon de retrait ' . $commande['code_commande'],
        'commande' => $commande,
        'controle' => $commandes->findControles($id)[0] ?? null,
        'retour'   => url('commande.show', ['id' => $id]),
    ], 'impression');
}
