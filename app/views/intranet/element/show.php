<?php
/** Fiche d'une pièce. Variables : $element, $modeles, $erreurs, $saisie. */
$peutModifier = a_le_role(['RES', 'ADM']);
?>
<?= fil_ariane([['Stock', url('element.index')], [$element['code_element'], null]]) ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0"><?= e($element['libelle']) ?></h1>
    <span class="text-secondary"><?= e($element['code_element']) ?></span>
    <?php if ($element['alerte']): ?><span class="badge text-bg-warning">Stock bas</span><?php endif; ?>
</div>

<!-- Les trois chiffres du stock -->
<div class="row g-3 mb-4">
    <?php foreach ([
        ['En stock', $element['unites_en_reserve'], 'sur l\'étagère'],
        ['Réservé', $element['reserve'], 'par les commandes en cours'],
        ['Encore libre', $element['libre'], 'pour de nouvelles commandes'],
    ] as [$libelle, $valeur, $aide]): ?>
        <div class="col-sm-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small"><?= e($libelle) ?></div>
                    <div class="display-6 fw-semibold<?= $libelle === 'Encore libre' && $valeur < 0 ? ' text-danger' : '' ?>"><?= e($valeur) ?></div>
                    <div class="small text-secondary"><?= e($aide) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <!-- Jeux qui utilisent cette pièce -->
    <div class="<?= $peutModifier ? 'col-lg-5' : 'col-12' ?>">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Utilisée dans</h2>
                <?php if ($modeles === []): ?>
                    <p class="text-secondary mb-0">Aucun jeu n'utilise cette pièce.</p>
                <?php else: ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th scope="col">Jeu</th><th scope="col" class="text-end">Par boîte</th><th scope="col" class="text-end">Boîtes possibles</th></tr></thead>
                        <tbody>
                        <?php foreach ($modeles as $m): ?>
                            <tr<?= $m['boites_possibles'] < STOCK_ALERTE_BOITES ? ' class="table-warning"' : '' ?>>
                                <td><a href="<?= e(url('modele.show', ['id' => $m['id_modele']])) ?>"><?= e($m['nom']) ?></a></td>
                                <td class="text-end"><?= e($m['unites_par_boite']) ?></td>
                                <td class="text-end"><?= e($m['boites_possibles']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p class="small text-secondary mt-2 mb-0">Alerte si moins de <?= e(STOCK_ALERTE_BOITES) ?> boîtes possibles.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($peutModifier): ?>
        <!-- Formulaires de la réserve (le contrôleur revérifie le rôle) -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5">Entrée de stock</h2>
                    <p class="small text-secondary">Des pièces arrivent : la quantité est <strong>ajoutée</strong> au stock.</p>
                    <form method="post" action="<?= e(url('element.entree', ['id' => $element['id_element']])) ?>" class="row g-2" novalidate>
                        <?= csrf_champ() ?>
                        <div class="col-sm-4">
                            <label for="quantite_entree" class="form-label">Quantité reçue</label>
                            <input type="number" class="form-control<?= f_classe($erreurs, 'quantite_entree') ?>" id="quantite_entree"
                                   name="quantite_entree" min="1" max="<?= e(ElementModel::QUANTITE_MAX) ?>" required
                                   value="<?= f_valeur($saisie, 'quantite_entree') ?>">
                            <?= f_erreur($erreurs, 'quantite_entree') ?>
                        </div>
                        <div class="col-sm-8">
                            <label for="motif_entree" class="form-label">Motif <span class="text-secondary small">(facultatif)</span></label>
                            <input type="text" class="form-control<?= f_classe($erreurs, 'motif_entree') ?>" id="motif_entree"
                                   name="motif_entree" maxlength="200" placeholder="ex. livraison du fournisseur"
                                   value="<?= f_valeur($saisie, 'motif_entree') ?>">
                            <?= f_erreur($erreurs, 'motif_entree') ?>
                        </div>
                        <div class="col-12"><button type="submit" class="btn btn-inventaire">Ajouter au stock</button></div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5">Correction après inventaire</h2>
                    <p class="small text-secondary">Vous avez recompté l'étagère : la quantité saisie <strong>remplace</strong> le stock actuel (<?= e($element['unites_en_reserve']) ?>).</p>
                    <form method="post" action="<?= e(url('element.corriger', ['id' => $element['id_element']])) ?>" class="row g-2" novalidate>
                        <?= csrf_champ() ?>
                        <div class="col-sm-4">
                            <label for="quantite_comptee" class="form-label">Quantité comptée</label>
                            <input type="number" class="form-control<?= f_classe($erreurs, 'quantite_comptee') ?>" id="quantite_comptee"
                                   name="quantite_comptee" min="0" max="<?= e(ElementModel::QUANTITE_MAX) ?>" required
                                   value="<?= e($saisie['quantite_comptee'] ?? $element['unites_en_reserve']) ?>">
                            <?= f_erreur($erreurs, 'quantite_comptee') ?>
                        </div>
                        <div class="col-sm-8">
                            <label for="motif_correction" class="form-label">Motif</label>
                            <input type="text" class="form-control<?= f_classe($erreurs, 'motif_correction') ?>" id="motif_correction"
                                   name="motif_correction" maxlength="200" required placeholder="ex. inventaire du 15/12, 2 pièces abîmées"
                                   value="<?= f_valeur($saisie, 'motif_correction') ?>">
                            <?= f_erreur($erreurs, 'motif_correction') ?>
                        </div>
                        <div class="col-12"><button type="submit" class="btn btn-outline-secondary">Corriger le stock</button></div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
