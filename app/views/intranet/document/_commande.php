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
<section class="card anim-entree mt-6" style="--i:5" id="documents">
    <div class="card-body">
        <h2 class="section-title">Documents</h2>

        <?php if ($documents === []): ?>
            <p class="text-sm text-muted">Aucun document pour cette commande.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                    <tr>
                        <th scope="col">Titre</th>
                        <th scope="col">Déposé</th>
                        <th scope="col">Partenaire</th>
                        <th scope="col" class="text-right">Actions</th>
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
                                <div class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-surface-2 text-muted"><?= icone('fichier') ?></span>
                                    <div class="min-w-0">
                                        <a class="font-medium" href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>"><?= e($doc['titre']) ?></a>
                                        <p class="text-xs text-muted"><?= e($doc['nom_original']) ?> · <?= e(taille_fichier($doc['taille'])) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-xs text-muted">
                                <?= e(date_heure_fr($doc['depose_le'])) ?><br>
                                <?php if ($doc['partenaire_nom'] !== null): ?>
                                    par <?= e($doc['partenaire_nom']) ?> <span class="badge badge-light badge-plain">partenaire</span>
                                <?php elseif ($doc['employe_nom'] !== null): ?>
                                    par <?= e($doc['employe_nom']) ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $doc['visible_partenaire']
                                    ? '<span class="badge badge-success">visible</span>'
                                    : '<span class="badge badge-secondary">interne</span>' ?>
                            </td>
                            <td class="text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <a class="btn btn-secondary btn-sm" href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>"><?= icone('telecharger') ?>Télécharger</a>
                                    <?php if ($peutGerer): ?>
                                        <form method="post" action="<?= e(url('document.visibilite', ['id' => $doc['id_document']])) ?>" class="m-0">
                                            <?= csrf_champ() ?>
                                            <button type="submit" class="btn btn-secondary btn-sm">
                                                <?= icone($doc['visible_partenaire'] ? 'cadenas' : 'oeil') ?><?= $doc['visible_partenaire'] ? 'Rendre interne' : 'Montrer au partenaire' ?>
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
        <div class="mt-6 border-t border-line pt-6">
            <h3 class="mb-4 text-sm font-semibold">Ajouter un document</h3>
            <form method="post" action="<?= e(url('document.store', ['id' => $commande['id_commande']])) ?>#documents"
                  enctype="multipart/form-data" class="grid gap-4 md:grid-cols-12" novalidate>
                <?= csrf_champ() ?>
                <div class="md:col-span-5">
                    <label for="doc_titre" class="label">Titre</label>
                    <input type="text" class="input<?= f_classe($erreursDoc, 'doc_titre') ?>" id="doc_titre" name="titre"
                           maxlength="150" required value="<?= f_valeur($saisieDoc, 'doc_titre') ?>">
                    <?= f_erreur($erreursDoc, 'doc_titre') ?>
                </div>
                <div class="md:col-span-7">
                    <label for="doc_fichier" class="label">Fichier</label>
                    <input type="file" class="input<?= f_classe($erreursDoc, 'doc_fichier') ?>" id="doc_fichier" name="fichier"
                           accept="<?= e($formatsAcceptes) ?>" required>
                    <?= f_erreur($erreursDoc, 'doc_fichier') ?>
                    <p class="help"><?= e(strtoupper(implode(', ', array_keys(UPLOAD_TYPES_AUTORISES)))) ?> · <?= e(intdiv(UPLOAD_TAILLE_MAX, 1024 * 1024)) ?> Mo maximum</p>
                </div>
                <div class="md:col-span-12">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-3 transition-colors hover:bg-surface-2/60" for="doc_visible">
                        <input class="checkbox mt-0.5" type="checkbox" id="doc_visible" name="visible_partenaire" value="1"
                            <?= f_checked(($saisieDoc['doc_visible'] ?? '') === '1') ?>>
                        <span class="text-sm">
                            <span class="font-medium">Visible par le partenaire (<?= e($commande['organisation']) ?>)</span>
                            <span class="block text-xs text-muted">Laissez décoché pour un document interne : le partenaire ne le verra pas.</span>
                        </span>
                    </label>
                </div>
                <div class="md:col-span-12">
                    <button type="submit" class="btn btn-primary"><?= icone('envoyer') ?>Envoyer le document</button>
                </div>
            </form>
        </div>
    </div>
</section>
