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
        'titre'     => 'Commande ' . $commande['code_commande'],
        'commande'  => $commande,
        // feature/documents (Nicolas) : documents visibles de cette commande
        'documents' => (new DocumentModel())->findVisiblesDuPartenaire($id, partenaire_connecte()['id']),
    ], 'extranet');
}

/** Nombre maximum de boîtes par demande (garde-fou ; la colonne SQL est un SMALLINT). */
const COMMANDE_MAX_BOITES = 1000;

/** GET ?route=commande.create — formulaire de demande d'une série. */
function commande_create(): void
{
    commande_afficher_formulaire();
}

/** POST ?route=commande.store — enregistre la demande et réserve les pièces. */
function commande_store(): void
{
    exiger_post();
    csrf_verifier();

    $saisie = [
        'id_modele'           => saisie($_POST, 'id_modele'),
        'nb_boites_demandees' => saisie($_POST, 'nb_boites_demandees'),
    ];
    $erreurs = [];

    // Le modèle doit exister (liste blanche : on ne fait pas confiance à la valeur du <select>).
    $idModele = saisie_id($_POST, 'id_modele');
    $modele = $idModele === null ? null : (new ModeleModel())->findById($idModele);
    if ($modele === null) {
        $erreurs['id_modele'] = 'Choisissez un jeu dans la liste.';
    }

    $nbBoites = filter_var($saisie['nb_boites_demandees'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => COMMANDE_MAX_BOITES],
    ]);
    if ($nbBoites === false) {
        $erreurs['nb_boites_demandees'] = 'Indiquez un nombre entier entre 1 et ' . COMMANDE_MAX_BOITES . '.';
    }

    if ($erreurs === []) {
        // L'id du partenaire vient de la SESSION, jamais du formulaire.
        $resultat = (new CommandeModel())->creer(partenaire_connecte()['id'], $idModele, $nbBoites);

        if ($resultat['id'] !== null) {
            journaliser('COMMANDE_DEMANDER', 'commande#' . $resultat['id'], "$nbBoites boîte(s) de {$modele['nom']}");
            flash('success', "Votre demande de $nbBoites boîte(s) de « {$modele['nom']} » est enregistrée. "
                . 'Les pièces sont réservées ; l\'atelier va confirmer la quantité.');
            redirect('commande.show', ['id' => $resultat['id']]);
        }

        // Stock insuffisant : on indique le maximum possible, sans détailler le stock interne.
        $max = commande_boites_possibles($idModele);
        $erreurs['nb_boites_demandees'] = $max > 0
            ? "Nous ne pouvons pas fournir $nbBoites boîte(s) de ce jeu actuellement : $max au maximum."
            : 'Ce jeu n\'est plus disponible pour le moment.';
    }

    commande_afficher_formulaire($erreurs, $saisie, 422);
}

/** Boîtes encore réalisables pour un modèle (0 si aucune). */
function commande_boites_possibles(int $idModele): int
{
    foreach ((new ModeleModel())->findAllAvecBoitesPossibles() as $m) {
        if ($m['id_modele'] === $idModele) {
            return $m['boites_possibles'];
        }
    }

    return 0;
}

/**
 * Formulaire de demande (affiché vide, ou réaffiché en 422 avec erreurs et saisie).
 *
 * @param array<string, string> $erreurs
 * @param array<string, string> $saisie
 */
function commande_afficher_formulaire(array $erreurs = [], array $saisie = [], int $code = 200): void
{
    http_response_code($code);
    render('extranet/commande/create', [
        'titre'   => 'Demander une série',
        'modeles' => (new ModeleModel())->findAllAvecBoitesPossibles(),
        'erreurs' => $erreurs,
        'saisie'  => $saisie,
        'max'     => COMMANDE_MAX_BOITES,
    ], 'extranet');
}
