<?php
/**
 * Bloc « Documents » de la fiche d'une commande (inclus par intranet/commande/show.php).
 * Variables : $commande, $documents, $erreurs, $saisie (clés doc_titre, doc_fichier, doc_visible).
 */
$documents ??= [];
$erreursDoc = $erreurs ?? [];
$saisieDoc = $saisie ?? [];
$moi = employe_connecte();
$formatsAcceptes = '.' . implode(',.', array_keys(UPLOAD_TYPES_AUTORISES)) . (isset(UPLOAD_TYPES_AUTORISES['jpg']) ? ',.jpeg' : '');
?>
<div class="card border-0 shadow-sm mt-4" id="documents">
    <div class="card-body">
        <h2 class="h5">Documents</h2>

        <?php if ($documents === []): ?>
            <p class="text-secondary">Aucun document pour cette commande.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                    <tr>
                        <th scope="col">Titre</th>
                        <th scope="col">Déposé</th>
                        <th scope="col">Partenaire</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <?php
                        // Mêmes règles que document_exiger_gestion() : le contrôleur revérifie.
                        $peutGerer = a_le_role(['RES', 'ADM']) || ($doc['id_employe'] !== null && $doc['id_employe'] === $moi['id']);
                        ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>"><?= e($doc['titre']) ?></a>
                                <br><span class="small text-secondary"><?= e($doc['nom_original']) ?> · <?= e(taille_fichier($doc['taille'])) ?></span>
                            </td>
                            <td class="small">
                                <?= e(date_heure_fr($doc['depose_le'])) ?><br>
                                <?php if ($doc['partenaire_nom'] !== null): ?>
                                    par <?= e($doc['partenaire_nom']) ?> <span class="badge text-bg-light">partenaire</span>
                                <?php elseif ($doc['employe_nom'] !== null): ?>
                                    par <?= e($doc['employe_nom']) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $doc['visible_partenaire']
                                    ? '<span class="badge text-bg-success">visible</span>'
                                    : '<span class="badge text-bg-secondary">interne</span>' ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>">Télécharger</a>
                                    <?php if ($peutGerer): ?>
                                        <form method="post" action="<?= e(url('document.visibilite', ['id' => $doc['id_document']])) ?>" class="m-0">
                                            <?= csrf_champ() ?>
                                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                <?= $doc['visible_partenaire'] ? 'Rendre interne' : 'Montrer au partenaire' ?>
                                            </button>
                                        </form>
                                        <?= bouton_suppression(
                                            'modal-doc-' . $doc['id_document'],
                                            url('document.delete', ['id' => $doc['id_document']]),
                                            'Supprimer ce document ?',
                                            '« ' . $doc['titre'] . ' » sera supprimé définitivement.'
                                        ) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Envoi d'un fichier (multipart : le fichier part avec le formulaire) -->
        <h3 class="h6 mt-3">Ajouter un document</h3>
        <form method="post" action="<?= e(url('document.store', ['id' => $commande['id_commande']])) ?>#documents"
              enctype="multipart/form-data" class="row g-3" novalidate>
            <?= csrf_champ() ?>
            <div class="col-md-5">
                <label for="doc_titre" class="form-label">Titre</label>
                <input type="text" class="form-control<?= f_classe($erreursDoc, 'doc_titre') ?>" id="doc_titre" name="titre"
                       maxlength="150" required value="<?= f_valeur($saisieDoc, 'doc_titre') ?>">
                <?= f_erreur($erreursDoc, 'doc_titre') ?>
            </div>
            <div class="col-md-7">
                <label for="doc_fichier" class="form-label">Fichier</label>
                <input type="file" class="form-control<?= f_classe($erreursDoc, 'doc_fichier') ?>" id="doc_fichier" name="fichier"
                       accept="<?= e($formatsAcceptes) ?>" required>
                <?= f_erreur($erreursDoc, 'doc_fichier') ?>
                <div class="form-text"><?= e(strtoupper(implode(', ', array_keys(UPLOAD_TYPES_AUTORISES)))) ?> · <?= e(intdiv(UPLOAD_TAILLE_MAX, 1024 * 1024)) ?> Mo maximum</div>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="doc_visible" name="visible_partenaire" value="1"
                        <?= f_checked(($saisieDoc['doc_visible'] ?? '') === '1') ?>>
                    <label class="form-check-label" for="doc_visible">
                        Visible par le partenaire (<?= e($commande['organisation']) ?>)
                    </label>
                    <div class="form-text">Laissez décoché pour un document interne : le partenaire ne le verra pas.</div>
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-inventaire">Envoyer le document</button>
            </div>
        </form>
    </div>
</div>
