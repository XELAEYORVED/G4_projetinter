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
<div class="card border-0 shadow-sm mt-4" id="documents">
    <div class="card-body">
        <h2 class="h5">Documents</h2>

        <?php if ($documents === []): ?>
            <p class="text-secondary">Aucun document pour cette commande.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush mb-3">
                <?php foreach ($documents as $doc): ?>
                    <li class="list-group-item px-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <a href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>" class="fw-semibold"><?= e($doc['titre']) ?></a>
                            <br><span class="small text-secondary">
                                <?= e($doc['nom_original']) ?> · <?= e(taille_fichier($doc['taille'])) ?> ·
                                <?= e(date_heure_fr($doc['depose_le'])) ?>
                                · <?= $doc['id_partenaire'] !== null ? 'envoyé par vous' : 'de l\'atelier' ?>
                            </span>
                        </div>
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('document.download', ['id' => $doc['id_document']])) ?>">Télécharger</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($commande['statut'] !== 'annulee'): ?>
            <h3 class="h6 mt-3">Nous envoyer un fichier</h3>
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
                    <button type="submit" class="btn btn-inventaire">Envoyer</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
