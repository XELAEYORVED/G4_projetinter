<?php
/**
 * L'Inventaire — Intranet : module Commandes.
 *
 * Lecture (liste, fiche) : tous les employés connectés.
 * Actions (valider, préparer, contrôler, remettre, annuler) : selon le rôle — étapes suivantes.
 */

declare(strict_types=1);

/** GET ?route=commande.index[&statut=validee][&q=texte] — liste, filtrable par statut et par recherche. */
function commande_index(): void
{
    $statut = saisie($_GET, 'statut');
    // Liste blanche : un statut inconnu dans l'URL est ignoré (on affiche tout).
    if (!array_key_exists($statut, CommandeModel::STATUTS)) {
        $statut = '';
    }

    // Recherche libre (« retrouver un lot ») : limitée en longueur, passée en paramètre préparé.
    $recherche = mb_substr(saisie($_GET, 'q'), 0, 100);

    $commandes = new CommandeModel();

    render('intranet/commande/index', [
        'titre'           => 'Commandes',
        'commandes'       => $commandes->findAllAvecDetails($statut === '' ? null : $statut, $recherche),
        'compteParStatut' => $commandes->compterParStatut(),
        'statutActif'     => $statut,
        'recherche'       => $recherche,
    ]);
}

/** GET ?route=commande.show&id=N — fiche d'une commande. */
function commande_show(): void
{
    $id = saisie_id($_GET, 'id');
    commande_afficher_fiche($id ?? 0);
}

/**
 * POST ?route=commande.valider&id=N — la réserve valide la commande (totalement ou partiellement)
 * et réserve les pièces. Rôles : RES, ADM.
 */
function commande_valider(): void
{
    // Sécurité d'abord, dans cet ordre : méthode, jeton, droits.
    exiger_post();
    csrf_verifier();
    require_role(['RES', 'ADM']);

    $id = saisie_id($_GET, 'id');
    $commandes = new CommandeModel();
    $commande = $id === null ? null : $commandes->findDetail($id);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    // Cas normal d'une commande déjà traitée (double clic, autre onglet) : message et retour à la fiche.
    if ($commande['statut'] !== 'demandee') {
        flash('warning', "La commande {$commande['code_commande']} n'est plus à valider.");
        redirect('commande.show', ['id' => $id]);
    }

    // Validation côté serveur : entier entre 1 et le nombre de boîtes demandées.
    $saisie = ['nb_boites_validees' => saisie($_POST, 'nb_boites_validees')];
    $nbBoites = filter_var($saisie['nb_boites_validees'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => $commande['nb_boites_demandees']],
    ]);
    if ($nbBoites === false) {
        commande_afficher_fiche($id, [
            'nb_boites_validees' => 'Indiquez un nombre entier entre 1 et ' . $commande['nb_boites_demandees'] . '.',
        ], $saisie, 422);
        return;
    }

    // Le modèle vérifie le statut et le stock, puis réserve les pièces (transaction).
    $erreurs = $commandes->valider($id, $nbBoites, employe_connecte()['id']);
    if ($erreurs !== []) {
        commande_afficher_fiche($id, ['validation' => $erreurs], $saisie, 422);
        return;
    }

    journaliser('COMMANDE_VALIDER', 'commande#' . $id,
        "$nbBoites boîte(s) validée(s) sur {$commande['nb_boites_demandees']} demandée(s)");
    flash('success', "Commande {$commande['code_commande']} validée pour $nbBoites boîte(s) sur {$commande['nb_boites_demandees']} demandée(s).");
    redirect('commande.show', ['id' => $id]);   // Post/Redirect/Get
}

/**
 * Commande de l'URL (?id=N) ou page 404. Utilisée par toutes les actions.
 *
 * @return array<string, mixed>
 */
function commande_charger(CommandeModel $commandes): array
{
    $id = saisie_id($_GET, 'id');
    $commande = $id === null ? null : $commandes->findDetail($id);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    return $commande;
}

/** POST ?route=commande.preparer&id=N — l'atelier commence l'assemblage. Rôles : ATL, ADM. */
function commande_preparer(): void
{
    exiger_post();
    csrf_verifier();
    require_role(['ATL', 'ADM']);

    $commandes = new CommandeModel();
    $commande = commande_charger($commandes);

    if ($commandes->changerStatut($commande['id_commande'], ['validee'], 'en_preparation')) {
        journaliser('COMMANDE_PREPARER', 'commande#' . $commande['id_commande']);
        flash('success', "Commande {$commande['code_commande']} : préparation lancée.");
    } else {
        flash('warning', "La commande {$commande['code_commande']} n'est pas au statut « validée ».");
    }
    redirect('commande.show', ['id' => $commande['id_commande']]);
}

/**
 * POST ?route=commande.controler&id=N — contrôle qualité du lot. Rôles : ATL, ADM.
 * Réponse 4 du client : le contrôle est fait par le responsable qualité, qui fait partie de l'atelier.
 * Conforme si toutes les boîtes validées sont conformes ; sinon remarque obligatoire.
 */
function commande_controler(): void
{
    exiger_post();
    csrf_verifier();
    require_role(['ATL', 'ADM']);

    $commandes = new CommandeModel();
    $commande = commande_charger($commandes);
    $id = $commande['id_commande'];

    if ($commande['statut'] !== 'en_preparation') {
        flash('warning', "La commande {$commande['code_commande']} n'est pas en préparation.");
        redirect('commande.show', ['id' => $id]);
    }

    $saisie = [
        'nb_boites_conformes' => saisie($_POST, 'nb_boites_conformes'),
        'remarque'            => saisie($_POST, 'remarque'),
    ];
    $erreurs = [];

    $nbConformes = filter_var($saisie['nb_boites_conformes'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => $commande['nb_boites_validees']],
    ]);
    if ($nbConformes === false) {
        $erreurs['nb_boites_conformes'] = 'Indiquez un nombre entier entre 0 et ' . $commande['nb_boites_validees'] . '.';
    } elseif ($nbConformes < $commande['nb_boites_validees'] && $saisie['remarque'] === '') {
        $erreurs['remarque'] = 'Expliquez le problème : le lot n\'est pas entièrement conforme.';
    }
    if (mb_strlen($saisie['remarque']) > 1000) {
        $erreurs['remarque'] = 'La remarque ne peut pas dépasser 1000 caractères.';
    }

    if ($erreurs !== []) {
        commande_afficher_fiche($id, $erreurs, $saisie, 422);
        return;
    }

    $erreur = $commandes->enregistrerControle($id, $nbConformes,
        $saisie['remarque'] === '' ? null : $saisie['remarque'], employe_connecte()['id']);
    if ($erreur !== null) {
        flash('warning', $erreur);
        redirect('commande.show', ['id' => $id]);
    }

    $conforme = $nbConformes === $commande['nb_boites_validees'];
    journaliser('COMMANDE_CONTROLER', 'commande#' . $id,
        ($conforme ? 'conforme' : 'non conforme') . " : $nbConformes / {$commande['nb_boites_validees']}");
    $conforme
        ? flash('success', "Lot {$commande['code_commande']} conforme : il est prêt à être remis.")
        : flash('warning', "Lot {$commande['code_commande']} non conforme : il reste en préparation.");
    redirect('commande.show', ['id' => $id]);
}

/** POST ?route=commande.remettre&id=N — l'accueil remet le lot contrôlé au partenaire. Rôles : ACC, ADM. */
function commande_remettre(): void
{
    exiger_post();
    csrf_verifier();
    require_role(['ACC', 'ADM']);

    $commandes = new CommandeModel();
    $commande = commande_charger($commandes);
    $id = $commande['id_commande'];

    $erreur = $commandes->remettre($id, employe_connecte()['id']);
    if ($erreur !== null) {
        flash('warning', $erreur);
    } else {
        journaliser('COMMANDE_REMETTRE', 'commande#' . $id, "remise à {$commande['organisation']}");
        flash('success', "Lot {$commande['code_commande']} remis à {$commande['organisation']}. Le stock a été mis à jour.");
    }
    redirect('commande.show', ['id' => $id]);
}

/**
 * POST ?route=commande.annuler&id=N — annule une commande pas encore remise. Rôles : RES, ADM.
 * Les pièces réservées sont libérées : une commande « annulee » ne compte plus dans le stock engagé.
 */
function commande_annuler(): void
{
    exiger_post();
    csrf_verifier();
    require_role(['RES', 'ADM']);

    $commandes = new CommandeModel();
    $commande = commande_charger($commandes);

    if ($commandes->changerStatut($commande['id_commande'], CommandeModel::STATUTS_ANNULABLES, 'annulee')) {
        journaliser('COMMANDE_ANNULER', 'commande#' . $commande['id_commande'], "statut précédent : {$commande['statut']}");
        flash('success', "Commande {$commande['code_commande']} annulée. Les pièces réservées sont libérées.");
    } else {
        flash('warning', "La commande {$commande['code_commande']} ne peut plus être annulée.");
    }
    redirect('commande.show', ['id' => $commande['id_commande']]);
}

/**
 * Affiche la fiche (utilisée par show et, en cas d'erreur, par les actions POST
 * pour réafficher le formulaire avec le code 422, les erreurs et la saisie).
 *
 * @param array<string, string|string[]> $erreurs
 * @param array<string, string>          $saisie
 */
function commande_afficher_fiche(int $id, array $erreurs = [], array $saisie = [], int $code = 200): void
{
    $commandes = new CommandeModel();
    $commande = $commandes->findDetail($id);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    http_response_code($code);
    render('intranet/commande/show', [
        'titre'     => 'Commande ' . $commande['code_commande'],
        'commande'  => $commande,
        'pieces'    => $commandes->findPieces($id),
        'controles' => $commandes->findControles($id),
        'documents' => (new DocumentModel())->findDeCommande($id),   // feature/documents (Nicolas)
        'erreurs'   => $erreurs,
        'saisie'    => $saisie,
    ]);
}
