<?php
/**
 * L'Inventaire — Intranet : fiche de fabrication d'une commande (document INTERNE).
 *
 * Réponse 15 du client : l'atelier la modifie, l'accueil la lit. La réserve (coordination)
 * et l'administrateur la lisent aussi (matrice des droits, docs/navigation.md).
 * Le partenaire ne la voit jamais (réponse 13) : elle n'existe pas dans l'extranet.
 *
 * La fiche est construite à partir de la base (modèle, boîtes, pièces à réunir) :
 * n'importe quel poste peut la réimprimer si le poste de préparation tombe en panne.
 * Seules les consignes écrites par l'atelier sont stockées (table fiche_fabrication).
 */

declare(strict_types=1);

/** Rôles qui lisent la fiche, et rôles qui modifient ses consignes. */
const FICHE_ROLES_LECTURE = ['ACC', 'ATL', 'RES', 'ADM'];
const FICHE_ROLES_MODIFICATION = ['ATL', 'ADM'];

/** GET ?route=fiche.show&id=N (N = id de la commande) — fiche de fabrication, imprimable. */
function fiche_show(): void
{
    require_role(FICHE_ROLES_LECTURE);
    fiche_afficher(saisie_id($_GET, 'id') ?? 0);
}

/** POST ?route=fiche.update&id=N — l'atelier enregistre les consignes d'assemblage. Rôles : ATL, ADM. */
function fiche_update(): void
{
    exiger_post();
    csrf_verifier();
    require_role(FICHE_ROLES_MODIFICATION);

    $id = saisie_id($_GET, 'id');
    $commande = $id === null ? null : (new CommandeModel())->findDetail($id);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    // Une commande remise ou annulée est terminée : sa fiche reste consultable, plus modifiable.
    if (!fiche_modifiable($commande)) {
        flash('warning', "La commande {$commande['code_commande']} est terminée : sa fiche ne se modifie plus.");
        redirect('fiche.show', ['id' => $id]);
    }

    $saisie = ['consignes' => saisie($_POST, 'consignes')];
    $erreurs = [];
    if ($saisie['consignes'] === '') {
        $erreurs['consignes'] = 'Écrivez les consignes d\'assemblage.';
    } elseif (mb_strlen($saisie['consignes']) > FicheFabricationModel::CONSIGNES_MAX) {
        $erreurs['consignes'] = 'Les consignes ne peuvent pas dépasser ' . FicheFabricationModel::CONSIGNES_MAX . ' caractères.';
    }
    if ($erreurs !== []) {
        fiche_afficher($id, $erreurs, $saisie, 422);
        return;
    }

    (new FicheFabricationModel())->enregistrer($id, $saisie['consignes'], employe_connecte()['id']);

    journaliser('FICHE_MODIFIER', 'commande#' . $id, mb_strlen($saisie['consignes']) . ' caractère(s) de consignes');
    flash('success', "Fiche de fabrication de {$commande['code_commande']} enregistrée.");
    redirect('fiche.show', ['id' => $id]);
}

/** Les consignes se modifient tant que la commande n'est ni remise ni annulée. */
function fiche_modifiable(array $commande): bool
{
    return in_array($commande['statut'], CommandeModel::STATUTS_ANNULABLES, true);
}

/**
 * Affiche la fiche (utilisée par show et, en cas d'erreur, par update avec le code 422).
 *
 * @param array<string, string> $erreurs
 * @param array<string, string> $saisie
 */
function fiche_afficher(int $id, array $erreurs = [], array $saisie = [], int $code = 200): void
{
    $commandes = new CommandeModel();
    $commande = $commandes->findDetail($id);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    http_response_code($code);
    render('intranet/fiche/show', [
        'titre'        => 'Fiche de fabrication ' . $commande['code_commande'],
        'commande'     => $commande,
        'pieces'       => $commandes->findPieces($id),
        'controles'    => $commandes->findControles($id),
        'fiche'        => (new FicheFabricationModel())->findDeCommande($id),
        'peutModifier' => a_le_role(FICHE_ROLES_MODIFICATION) && fiche_modifiable($commande),
        'erreurs'      => $erreurs,
        'saisie'       => $saisie,
    ]);
}
