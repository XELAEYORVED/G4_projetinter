<?php
/**
 * Fiche de fabrication (INTERNE). Variables : $commande, $pieces, $controles, $fiche (ou null),
 * $peutModifier, $erreurs, $saisie. Imprimable : le menu, les boutons et le formulaire
 * ne sont pas imprimés (classes d-print-none + règles @media print de app.css).
 */
[$libelleStatut, $couleurStatut] = CommandeModel::STATUTS[$commande['statut']];
$confirmee = $commande['nb_boites_validees'] !== null;
$nbBoites = $commande['nb_boites_validees'] ?? $commande['nb_boites_demandees'];
$dernierControle = $controles[0] ?? null;
?>
<div class="d-print-none">
    <?= fil_ariane([
        ['Commandes', url('commande.index')],
        [$commande['code_commande'], url('commande.show', ['id' => $commande['id_commande']])],
        ['Fiche de fabrication', null],
    ]) ?>
</div>

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Fiche de fabrication · <?= e($commande['code_commande']) ?></h1>
    <span class="badge text-bg-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span>
    <span class="badge text-bg-dark">Document interne</span>
    <button type="button" class="btn btn-outline-secondary btn-sm ms-auto d-print-none" data-imprimer>Imprimer</button>
</div>

<?php if ($commande['statut'] === 'annulee'): ?>
    <div class="alert alert-secondary">Commande annulée : rien à assembler.</div>
<?php elseif (!$confirmee): ?>
    <div class="alert alert-warning">
        Quantité pas encore confirmée par la réserve : la fiche est calculée sur les <?= e($nbBoites) ?> boîte(s) demandée(s).
    </div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-5">Jeu (modèle)</dt>
                    <dd class="col-7"><?= e($commande['modele_nom']) ?> <span class="text-secondary">(<?= e($commande['code_modele']) ?>)</span></dd>

                    <dt class="col-5">Boîtes à assembler</dt>
                    <dd class="col-7 fs-5 fw-bold"><?= e($nbBoites) ?></dd>

                    <dt class="col-5">Pour</dt>
                    <dd class="col-7"><?= e($commande['organisation']) ?></dd>

                    <?php if ($commande['date_validation'] !== null): ?>
                        <dt class="col-5">Validée le</dt>
                        <dd class="col-7"><?= e(date_heure_fr($commande['date_validation'])) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h6">Dernier contrôle</h2>
                <?php if ($dernierControle === null): ?>
                    <p class="text-secondary mb-0">Pas encore contrôlé.</p>
                <?php else: ?>
                    <p class="mb-0">
                        <span class="badge text-bg-<?= $dernierControle['resultat'] === 'conforme' ? 'success' : 'danger' ?>">
                            <?= $dernierControle['resultat'] === 'conforme' ? 'Conforme' : 'Non conforme' ?>
                        </span>
                        <?= e($dernierControle['nb_boites_conformes']) ?> / <?= e($dernierControle['nb_boites_controlees']) ?> boîtes,
                        le <?= e(date_heure_fr($dernierControle['date_controle'])) ?> (<?= e($dernierControle['controleur_nom']) ?>)
                        <?php if ($dernierControle['remarque'] !== null): ?>
                            <br><span class="small text-secondary"><?= e($dernierControle['remarque']) ?></span>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Pièces à réunir -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h5">Pièces à réunir pour <?= e($nbBoites) ?> boîte<?= $nbBoites > 1 ? 's' : '' ?></h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th scope="col">Code</th>
                    <th scope="col">Pièce</th>
                    <th scope="col" class="text-end">Par boîte</th>
                    <th scope="col" class="text-end">Total à réunir</th>
                    <th scope="col" class="text-center">Réuni</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($pieces as $p): ?>
                    <tr>
                        <td><?= e($p['code_element']) ?></td>
                        <td><?= e($p['libelle']) ?></td>
                        <td class="text-end"><?= e($p['unites_par_boite']) ?></td>
                        <td class="text-end fw-bold"><?= e($p['unites_par_boite'] * $nbBoites) ?></td>
                        <td class="text-center case-a-cocher" aria-label="à cocher">☐</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-secondary mt-2 mb-0">
            Chaque boîte doit contenir <strong>toutes</strong> les pièces de la colonne « Par boîte » :
            vérifiez-la avant de la fermer (le contrôle porte sur le lot complet).
        </p>
    </div>
</div>

<!-- Suivi boîte par boîte : à cocher sur la fiche imprimée -->
<?php if ($nbBoites <= 100 && $commande['statut'] !== 'annulee'): ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h2 class="h5">Boîtes complètes</h2>
            <div class="d-flex flex-wrap gap-2">
                <?php for ($i = 1; $i <= $nbBoites; $i++): ?>
                    <span class="border rounded px-2 py-1 small">☐ Boîte <?= e($i) ?></span>
                <?php endfor; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Consignes de l'atelier (seule partie enregistrée) -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h5">Consignes d'assemblage</h2>
        <?php if ($fiche === null): ?>
            <p class="text-secondary">Aucune consigne pour cette série.</p>
        <?php else: ?>
            <p class="mb-1"><?= nl2br(e($fiche['consignes'])) ?></p>
            <p class="small text-secondary">
                Modifiée le <?= e(date_heure_fr($fiche['modifie_le'])) ?><?= $fiche['employe_nom'] !== null ? ' par ' . e($fiche['employe_nom']) : '' ?>
            </p>
        <?php endif; ?>

        <?php if ($peutModifier): ?>
            <form method="post" action="<?= e(url('fiche.update', ['id' => $commande['id_commande']])) ?>" class="d-print-none mt-3" novalidate>
                <?= csrf_champ() ?>
                <label for="consignes" class="form-label"><?= $fiche === null ? 'Écrire les consignes' : 'Modifier les consignes' ?></label>
                <textarea class="form-control<?= f_classe($erreurs, 'consignes') ?>" id="consignes" name="consignes" rows="5"
                          maxlength="<?= e(FicheFabricationModel::CONSIGNES_MAX) ?>" required><?= e($saisie['consignes'] ?? $fiche['consignes'] ?? '') ?></textarea>
                <?= f_erreur($erreurs, 'consignes') ?>
                <button type="submit" class="btn btn-inventaire mt-2">Enregistrer la fiche</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/impression.js"></script>
