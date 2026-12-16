<?php
/**
 * Bloc « Documents » du suivi d'une commande (inclus par extranet/commande/show.php).
 * Variables : $commande, $documents (déjà filtrés : visibles et de ce partenaire),
 * $erreurs et $saisie (après un envoi refusé, code 422).
 */
$documents ??= [];
$erreursDoc = $erreurs ?? [];
$saisieDoc = $saisie ?? [];
$formatsAcceptes = '.' . implode(',.', array_keys(UPLOAD_TYPES_AUTORISES)) . (isset(UPLOAD_TYPES_AUTORISES['jpg']) ? ',.jpeg' : '');
?>
<div class="card anim-entree mt-6" style="--i:4" id="documents">
    <div class="card-body">
        <h2 class="section-title">Documents</h2>

        <?php if ($documents === []): ?>
            <p class="text-sm text-muted">Aucun document pour cette commande.</p>
        <?php else: ?>
            <ul class="list mb-2">
                <?php foreach ($documents as $doc): ?>
                    <li class="flex-wrap">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-surface-2 text-muted"><?= icone('fichier', 'size-5') ?></span>
                            <div class="min-w-0">
                                <a href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>" class="font-medium"><?= e($doc['titre']) ?></a>
                                <p class="truncate text-xs text-muted">
                                    <?= e($doc['nom_original']) ?> · <?= e(taille_fichier($doc['taille'])) ?> ·
                                    <?= e(date_heure_fr($doc['depose_le'])) ?>
                                    · <?= $doc['id_partenaire'] !== null ? 'envoyé par vous' : 'de l\'atelier' ?>
                                </p>
                            </div>
                        </div>
                        <a class="btn btn-secondary btn-sm" href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>"><?= icone('telecharger') ?>Télécharger</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($commande['statut'] !== 'annulee'): ?>
            <div class="mt-6 border-t border-line pt-6">
                <h3 class="mb-4 text-sm font-semibold">Nous envoyer un fichier</h3>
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
                        <button type="submit" class="btn btn-primary"><?= icone('envoyer') ?>Envoyer</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
