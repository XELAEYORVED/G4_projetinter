<?php
/**
 * L'Inventaire — Intranet : documents joints aux commandes.
 *
 * Déposer et télécharger : tous les employés (matrice des droits, docs/navigation.md).
 * Changer la visibilité pour le partenaire ou supprimer : l'employé qui a déposé le document,
 * la réserve (coordination) ou l'administrateur.
 * Les documents sont affichés sur la fiche de la commande (commande.show).
 */

declare(strict_types=1);

require_once APP_PATH . '/helpers/upload.php';
// Pour réafficher la fiche de la commande (code 422) quand l'envoi est refusé.
require_once CTRL . '/commande_controller.php';

/** Tous les rôles de l'intranet. */
const DOCUMENT_ROLES = ['ACC', 'ATL', 'RES', 'ADM'];

/**
 * POST ?route=document.store&id=N (N = id de la commande) — dépose un fichier.
 * Champs : titre, fichier, visible_partenaire (case à cocher).
 */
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
    require_role(DOCUMENT_ROLES);

    $commande = $idCommande === null ? null : (new CommandeModel())->findDetail($idCommande);
    if ($commande === null) {
        afficher_erreur(404, 'Cette commande n\'existe pas.');
    }

    $saisie = [
        'doc_titre'   => saisie($_POST, 'titre'),
        'doc_visible' => isset($_POST['visible_partenaire']) ? '1' : '',
    ];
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
        commande_afficher_fiche($idCommande, $erreurs, $saisie, 422);
        return;
    }

    $visible = $saisie['doc_visible'] === '1';
    $idDocument = (new DocumentModel())->ajouter(
        $idCommande, $saisie['doc_titre'], $fichier['nom'], $fichier['contenu'], $fichier['type_mime'],
        $visible, employe_connecte()['id'], null
    );

    journaliser('DOCUMENT_DEPOSER', 'commande#' . $idCommande,
        "document#$idDocument « {$saisie['doc_titre']} » ({$fichier['nom']}, " . taille_fichier(strlen($fichier['contenu']))
        . ($visible ? ', visible du partenaire)' : ', interne)'));
    flash('success', "Document « {$saisie['doc_titre']} » ajouté à la commande {$commande['code_commande']}.");
    redirect('commande.show', ['id' => $idCommande]);
}

/** GET ?route=document.download&id=N (N = id du document) — télécharge le fichier. */
function document_download(): void
{
    require_role(DOCUMENT_ROLES);

    $documents = new DocumentModel();
    $document = document_charger($documents);
    $contenu = $documents->findContenu($document['id_document']);
    if ($contenu === null) {
        afficher_erreur(404, 'Ce document n\'existe pas.');
    }

    upload_envoyer($document, $contenu);
}

/** POST ?route=document.visibilite&id=N — montre ou cache le document au partenaire. */
function document_visibilite(): void
{
    exiger_post();
    csrf_verifier();
    require_role(DOCUMENT_ROLES);

    $documents = new DocumentModel();
    $document = document_charger($documents);
    document_exiger_gestion($document);

    $visible = !$document['visible_partenaire'];
    $documents->changerVisibilite($document['id_document'], $visible);

    journaliser('DOCUMENT_VISIBILITE', 'document#' . $document['id_document'],
        ($visible ? 'visible du partenaire' : 'interne') . " (commande#{$document['id_commande']})");
    flash('success', "« {$document['titre']} » est maintenant " . ($visible ? 'visible du partenaire.' : 'interne (caché au partenaire).'));
    redirect('commande.show', ['id' => $document['id_commande']]);
}

/** POST ?route=document.delete&id=N — supprime le document. */
function document_delete(): void
{
    exiger_post();
    csrf_verifier();
    require_role(DOCUMENT_ROLES);

    $documents = new DocumentModel();
    $document = document_charger($documents);
    document_exiger_gestion($document);

    $documents->delete($document['id_document']);

    journaliser('DOCUMENT_SUPPRIMER', 'document#' . $document['id_document'],
        "« {$document['titre']} » ({$document['nom_original']}) de la commande#{$document['id_commande']}");
    flash('success', "Document « {$document['titre']} » supprimé.");
    redirect('commande.show', ['id' => $document['id_commande']]);
}

/**
 * Document de l'URL (?id=N), sans son contenu, ou page 404.
 *
 * @return array<string, mixed>
 */
function document_charger(DocumentModel $documents): array
{
    $id = saisie_id($_GET, 'id');
    $document = $id === null ? null : $documents->findInfos($id);
    if ($document === null) {
        afficher_erreur(404, 'Ce document n\'existe pas.');
    }

    return $document;
}

/** L'employé connecté peut-il gérer ce document ? (son auteur, la réserve ou l'admin) */
function document_peut_gerer(array $document): bool
{
    return a_le_role(['RES', 'ADM'])
        || ($document['id_employe'] !== null && $document['id_employe'] === employe_connecte()['id']);
}

/** 403 si l'employé connecté ne peut pas gérer ce document. */
function document_exiger_gestion(array $document): void
{
    if (!document_peut_gerer($document)) {
        afficher_erreur(403, 'Seuls l\'auteur du document, la réserve et l\'administrateur peuvent le modifier ou le supprimer.');
    }
}
