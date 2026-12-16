<?php
/**
 * Fiche de fabrication (INTERNE). Variables : $commande, $pieces, $controles, $fiche (ou null),
 * $peutModifier, $erreurs, $saisie. Imprimable : le menu, les boutons et le formulaire
 * ne sont pas imprimés (classes print:hidden + règles @media print de front/app.css).
 */
[$libelleStatut, $couleurStatut] = CommandeModel::STATUTS[$commande['statut']];
$confirmee = $commande['nb_boites_validees'] !== null;
$nbBoites = $commande['nb_boites_validees'] ?? $commande['nb_boites_demandees'];
$dernierControle = $controles[0] ?? null;
?>
<div class="print:hidden">
    <?= fil_ariane([
        ['Commandes', url('commande.index')],
        [$commande['code_commande'], url('commande.show', ['id' => $commande['id_commande']])],
        ['Fiche de fabrication', null],
    ]) ?>
</div>

<div class="page-header anim-entree">
    <h1 class="page-title">Fiche de fabrication · <?= e($commande['code_commande']) ?></h1>
    <span class="badge badge-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span>
    <span class="badge badge-dark badge-plain">Document interne</span>
    <button type="button" class="btn btn-secondary btn-sm ml-auto print:hidden" data-imprimer><?= icone('imprimer') ?>Imprimer</button>
</div>

<?php if ($commande['statut'] === 'annulee'): ?>
    <div class="alert alert-secondary anim-entree mb-6"><?= icone('info') ?><span>Commande annulée : rien à assembler.</span></div>
<?php elseif (!$confirmee): ?>
    <div class="alert alert-warning anim-entree mb-6">
        <?= icone('alerte') ?>
        <span>Quantité pas encore confirmée par la réserve : la fiche est calculée sur les <?= e($nbBoites) ?> boîte(s) demandée(s).</span>
    </div>
<?php endif; ?>

<div class="mb-6 grid gap-6 md:grid-cols-2">
    <section class="card anim-entree" style="--i:1">
        <div class="card-body">
            <dl class="dl-grid">
                <dt>Jeu (modèle)</dt>
                <dd><?= e($commande['modele_nom']) ?> <span class="font-normal text-muted">(<?= e($commande['code_modele']) ?>)</span></dd>

                <dt>Boîtes à assembler</dt>
                <dd class="text-2xl font-bold tabular-nums"><?= e($nbBoites) ?></dd>

                <dt>Pour</dt>
                <dd><?= e($commande['organisation']) ?></dd>

                <?php if ($commande['date_validation'] !== null): ?>
                    <dt>Validée le</dt>
                    <dd><?= e(date_heure_fr($commande['date_validation'])) ?></dd>
                <?php endif; ?>
            </dl>
        </div>
    </section>
    <section class="card anim-entree" style="--i:2">
        <div class="card-body">
            <h2 class="section-title">Dernier contrôle</h2>
            <?php if ($dernierControle === null): ?>
                <p class="text-sm text-muted">Pas encore contrôlé.</p>
            <?php else: ?>
                <?php $conforme = $dernierControle['resultat'] === 'conforme'; ?>
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="badge badge-<?= $conforme ? 'success' : 'danger' ?>"><?= $conforme ? 'Conforme' : 'Non conforme' ?></span>
                    <span class="font-medium"><?= e($dernierControle['nb_boites_conformes']) ?> / <?= e($dernierControle['nb_boites_controlees']) ?> boîtes</span>
                </div>
                <p class="mt-1 text-xs text-muted">le <?= e(date_heure_fr($dernierControle['date_controle'])) ?> (<?= e($dernierControle['controleur_nom']) ?>)</p>
                <?php if ($dernierControle['remarque'] !== null): ?>
                    <p class="mt-3 rounded-xl bg-surface-2 px-3 py-2 text-sm text-muted"><?= e($dernierControle['remarque']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Pièces à réunir -->
<section class="card anim-entree mb-6" style="--i:3">
    <div class="card-body">
        <h2 class="section-title">Pièces à réunir pour <?= e($nbBoites) ?> boîte<?= $nbBoites > 1 ? 's' : '' ?></h2>
        <div class="overflow-x-auto">
            <table class="table table-compact">
                <thead>
                <tr>
                    <th scope="col">Code</th>
                    <th scope="col">Pièce</th>
                    <th scope="col" class="text-right">Par boîte</th>
                    <th scope="col" class="text-right">Total à réunir</th>
                    <th scope="col" class="text-center">Réuni</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pieces as $p): ?>
                    <tr>
                        <td class="font-mono text-xs text-muted"><?= e($p['code_element']) ?></td>
                        <td><span class="piece"><?= tuile_piece($p['libelle']) ?><?= e($p['libelle']) ?></span></td>
                        <td class="text-right tabular-nums"><?= e($p['unites_par_boite']) ?></td>
                        <td class="text-right font-bold tabular-nums"><?= e($p['unites_par_boite'] * $nbBoites) ?></td>
                        <td class="text-center" aria-label="à cocher"><span class="inline-block size-4 rounded border-2 border-line align-middle"></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-xs text-muted">
            Chaque boîte doit contenir <strong class="text-fg">toutes</strong> les pièces de la colonne « Par boîte » :
            vérifiez-la avant de la fermer (le contrôle porte sur le lot complet).
        </p>
    </div>
</section>

<!-- Suivi boîte par boîte : à cocher sur la fiche imprimée -->
<?php if ($nbBoites <= 100 && $commande['statut'] !== 'annulee'): ?>
    <section class="card anim-entree mb-6" style="--i:4">
        <div class="card-body">
            <h2 class="section-title">Boîtes complètes</h2>
            <div class="flex flex-wrap gap-2">
                <?php for ($i = 1; $i <= $nbBoites; $i++): ?>
                    <span class="inline-flex items-center gap-2 rounded-lg border border-line px-2.5 py-1 text-xs">
                        <span class="inline-block size-3 rounded-sm border-2 border-line"></span>Boîte <?= e($i) ?>
                    </span>
                <?php endfor; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Consignes de l'atelier (seule partie enregistrée) -->
<section class="card anim-entree" style="--i:5">
    <div class="card-body">
        <h2 class="section-title">Consignes d'assemblage</h2>
        <?php if ($fiche === null): ?>
            <p class="text-sm text-muted">Aucune consigne pour cette série.</p>
        <?php else: ?>
            <div class="rounded-xl border border-line bg-surface-2/50 p-4 text-sm leading-relaxed"><?= nl2br(e($fiche['consignes'])) ?></div>
            <p class="mt-2 text-xs text-muted">
                Dernière modification le <?= e(date_heure_fr($fiche['modifie_le'])) ?>
            </p>
        <?php endif; ?>

        <?php if ($peutModifier): ?>
            <form method="post" action="<?= e(url('fiche.update', ['id' => $commande['id_commande']])) ?>" class="mt-6 border-t border-line pt-6 print:hidden" novalidate>
                <?= csrf_champ() ?>
                <label for="consignes" class="label"><?= $fiche === null ? 'Écrire les consignes' : 'Modifier les consignes' ?></label>
                <textarea class="input<?= f_classe($erreurs, 'consignes') ?>" id="consignes" name="consignes" rows="5"
                          maxlength="<?= e(FicheFabricationModel::CONSIGNES_MAX) ?>" required><?= e($saisie['consignes'] ?? $fiche['consignes'] ?? '') ?></textarea>
                <?= f_erreur($erreurs, 'consignes') ?>
                <button type="submit" class="btn btn-primary mt-4"><?= icone('coche') ?>Enregistrer la fiche</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<script src="assets/js/impression.js"></script>
