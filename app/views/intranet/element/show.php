<?php
/** Fiche d'une pièce. Variables : $element, $modeles, $erreurs, $saisie. */
$peutModifier = a_le_role(['RES', 'ADM']);
?>
<?= fil_ariane([['Stock', url('element.index')], [$element['code_element'], null]]) ?>

<div class="page-header anim-entree">
    <?= tuile_piece($element['libelle'], 'lg') ?>
    <h1 class="page-title"><?= e($element['libelle']) ?></h1>
    <span class="badge badge-light badge-plain font-mono"><?= e($element['code_element']) ?></span>
    <?php if ($element['alerte']): ?><span class="badge badge-warning">Stock bas</span><?php endif; ?>
</div>

<!-- Les trois chiffres du stock -->
<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <?php foreach ([
        ['En stock', $element['unites_en_reserve'], 'sur l\'étagère', 'stock'],
        ['Réservé', $element['reserve'], 'par les commandes en cours', 'cadenas'],
        ['Encore libre', $element['libre'], 'pour de nouvelles commandes', 'succes'],
    ] as $i => [$libelle, $valeur, $aide, $icone]): ?>
        <div class="card anim-entree" style="--i:<?= $i + 1 ?>">
            <div class="card-body">
                <div class="stat-label"><?= icone($icone, 'size-4') ?><?= e($libelle) ?></div>
                <div class="stat-value<?= $libelle === 'Encore libre' && $valeur < 0 ? ' text-rose-600 dark:text-rose-400' : '' ?>" data-compteur="<?= e($valeur) ?>"><?= e($valeur) ?></div>
                <div class="stat-help"><?= e($aide) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid gap-6 lg:grid-cols-12">
    <!-- Jeux qui utilisent cette pièce -->
    <section class="card anim-entree <?= $peutModifier ? 'lg:col-span-5' : 'lg:col-span-12' ?>" style="--i:4">
        <div class="card-body">
            <h2 class="section-title">Utilisée dans</h2>
            <?php if ($modeles === []): ?>
                <p class="text-sm text-muted">Aucun jeu n'utilise cette pièce.</p>
            <?php else: ?>
                <table class="table table-compact">
                    <thead><tr><th scope="col">Jeu</th><th scope="col" class="text-right">Par boîte</th><th scope="col" class="text-right">Boîtes possibles</th></tr></thead>
                    <tbody>
                    <?php foreach ($modeles as $m): ?>
                        <?php $bas = $m['boites_possibles'] < STOCK_ALERTE_BOITES; ?>
                        <tr>
                            <td><a href="<?= e(url('modele.show', ['id' => $m['id_modele']])) ?>"><?= e($m['nom']) ?></a></td>
                            <td class="text-right tabular-nums"><?= e($m['unites_par_boite']) ?></td>
                            <td class="text-right tabular-nums">
                                <?= $bas ? '<span class="badge badge-warning">' . e($m['boites_possibles']) . '</span>' : e($m['boites_possibles']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="mt-3 text-xs text-muted">Alerte si moins de <?= e(STOCK_ALERTE_BOITES) ?> boîtes possibles.</p>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($peutModifier): ?>
        <!-- Formulaires de la réserve (le contrôleur revérifie le rôle) -->
        <div class="space-y-6 lg:col-span-7">
            <section class="card anim-entree" style="--i:5">
                <div class="card-body">
                    <h2 class="section-title mb-1">Entrée de stock</h2>
                    <p class="mb-4 text-sm text-muted">Des pièces arrivent : la quantité est <strong class="text-fg">ajoutée</strong> au stock.</p>
                    <form method="post" action="<?= e(url('element.entree', ['id' => $element['id_element']])) ?>" class="grid gap-4 sm:grid-cols-12" novalidate>
                        <?= csrf_champ() ?>
                        <div class="sm:col-span-4">
                            <label for="quantite_entree" class="label">Quantité reçue</label>
                            <input type="number" class="input<?= f_classe($erreurs, 'quantite_entree') ?>" id="quantite_entree"
                                   name="quantite_entree" min="1" max="<?= e(ElementModel::QUANTITE_MAX) ?>" required
                                   value="<?= f_valeur($saisie, 'quantite_entree') ?>">
                            <?= f_erreur($erreurs, 'quantite_entree') ?>
                        </div>
                        <div class="sm:col-span-8">
                            <label for="motif_entree" class="label">Motif <span class="font-normal text-muted">(facultatif)</span></label>
                            <input type="text" class="input<?= f_classe($erreurs, 'motif_entree') ?>" id="motif_entree"
                                   name="motif_entree" maxlength="200" placeholder="ex. livraison du fournisseur"
                                   value="<?= f_valeur($saisie, 'motif_entree') ?>">
                            <?= f_erreur($erreurs, 'motif_entree') ?>
                        </div>
                        <div class="sm:col-span-12"><button type="submit" class="btn btn-primary"><?= icone('plus') ?>Ajouter au stock</button></div>
                    </form>
                </div>
            </section>

            <section class="card anim-entree" style="--i:6">
                <div class="card-body">
                    <h2 class="section-title mb-1">Correction après inventaire</h2>
                    <p class="mb-4 text-sm text-muted">Vous avez recompté l'étagère : la quantité saisie <strong class="text-fg">remplace</strong> le stock actuel (<?= e($element['unites_en_reserve']) ?>).</p>
                    <form method="post" action="<?= e(url('element.corriger', ['id' => $element['id_element']])) ?>" class="grid gap-4 sm:grid-cols-12" novalidate>
                        <?= csrf_champ() ?>
                        <div class="sm:col-span-4">
                            <label for="quantite_comptee" class="label">Quantité comptée</label>
                            <input type="number" class="input<?= f_classe($erreurs, 'quantite_comptee') ?>" id="quantite_comptee"
                                   name="quantite_comptee" min="0" max="<?= e(ElementModel::QUANTITE_MAX) ?>" required
                                   value="<?= e($saisie['quantite_comptee'] ?? $element['unites_en_reserve']) ?>">
                            <?= f_erreur($erreurs, 'quantite_comptee') ?>
                        </div>
                        <div class="sm:col-span-8">
                            <label for="motif_correction" class="label">Motif</label>
                            <input type="text" class="input<?= f_classe($erreurs, 'motif_correction') ?>" id="motif_correction"
                                   name="motif_correction" maxlength="200" required placeholder="ex. inventaire du 15/12, 2 pièces abîmées"
                                   value="<?= f_valeur($saisie, 'motif_correction') ?>">
                            <?= f_erreur($erreurs, 'motif_correction') ?>
                        </div>
                        <div class="sm:col-span-12"><button type="submit" class="btn btn-secondary">Corriger le stock</button></div>
                    </form>
                </div>
            </section>
        </div>
    <?php endif; ?>
</div>
