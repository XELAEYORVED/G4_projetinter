<?php
/**
 * L'Inventaire — Extranet : documents des commandes de l'organisation du représentant connecté.
 *
 * Le représentant voit et télécharge seulement les documents VISIBLES des commandes de SON
 * ORGANISATION (filtre dans la requête SQL : un id changé dans l'URL donne une 404).
 * Il peut envoyer un fichier pour une de ces commandes (ex. les fichiers du jeu à imprimer) :
 * ce fichier est visible pour son organisation et pour l'atelier.
 */

declare(strict_types=1);

require_once APP_PATH . '/helpers/upload.php';

/** POST ?route=document.store&id=N (N = id d'une commande de mon organisation) — envoie un fichier. */
function document_store(): void
{
    exiger_post();
    $idCommande = saisie_id($_GET, 'id');

    // Formulaire plus gros que post_max_size : PHP a tout vidé, y compris le jeton CSRF.
    if (upload_requete_trop_grosse() && $idCommande !== null) {
        flash('danger', 'Le fichier est trop volumineux (' . intdiv(UPLOAD_TAILLE_MAX, 1024 * 1024) . ' Mo maximum).');
        redirect('commande.show', ['id' => $idCommande]);
    }

    csrf_verifier();

    // Organisation et auteur viennent de la SESSION : la commande d'une autre organisation donne une 404.
    $idPartenaire = partenaire_connecte()['id'];
    $idOrganisation = partenaire_connecte()['id_organisation'];
    $commande = $idCommande === null ? null : (new CommandeModel())->findDetailDeLOrganisation($idCommande, $idOrganisation);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }
    if ($commande['statut'] === 'annulee') {
        flash('warning', 'Cette commande est annulée : vous ne pouvez plus y ajouter de document.');
        redirect('commande.show', ['id' => $idCommande]);
    }

    $saisie = ['doc_titre' => saisie($_POST, 'titre')];
    $erreurs = [];

    if ($saisie['doc_titre'] === '') {
        $erreurs['doc_titre'] = 'Donnez un titre au document.';
    } elseif (mb_strlen($saisie['doc_titre']) > 150) {
        $erreurs['doc_titre'] = 'Le titre ne peut pas dépasser 150 caractères.';
    }

    $fichier = upload_lire('fichier');
    if ($fichier['erreur'] !== null) {
        $erreurs['doc_fichier'] = $fichier['erreur'];
    }

    if ($erreurs !== []) {
        // Réaffiche le suivi de la commande avec les erreurs sous les champs (422)
        http_response_code(422);
        render('extranet/commande/show', [
            'titre'     => 'Commande ' . $commande['code_commande'],
            'commande'  => $commande,
            'documents' => (new DocumentModel())->findVisiblesDeLOrganisation($idCommande, $idOrganisation),
            'erreurs'   => $erreurs,
            'saisie'    => $saisie,
        ], 'extranet');
        return;
    }

    // Un fichier envoyé par le partenaire est toujours visible pour lui.
    $idDocument = (new DocumentModel())->ajouter(
        $idCommande, $saisie['doc_titre'], $fichier['nom'], $fichier['contenu'], $fichier['type_mime'],
        true, null, $idPartenaire
    );

    journaliser('DOCUMENT_DEPOSER', 'commande#' . $idCommande,
        "document#$idDocument « {$saisie['doc_titre']} » ({$fichier['nom']}, " . taille_fichier(strlen($fichier['contenu'])) . ', par le partenaire)');
    flash('success', "Votre document « {$saisie['doc_titre']} » a bien été envoyé.");
    redirect('commande.show', ['id' => $idCommande]);
}

/** GET ?route=document.download&id=N (N = id du document) — télécharge un document de mon organisation. */
function document_download(): void
{
    $id = saisie_id($_GET, 'id');
    $documents = new DocumentModel();
    $document = $id === null ? null : $documents->findPourOrganisation($id, partenaire_connecte()['id_organisation']);

    // 404 (et pas 403) : on ne révèle même pas que le document existe.
    $contenu = $document === null ? null : $documents->findContenu($id);
    if ($contenu === null) {
        afficher_erreur(404, 'Ce document n\'existe pas.');
    }

    upload_envoyer($document, $contenu);
}
