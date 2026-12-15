<?php
/** Stock des éléments. Variables : $elements, $nbAlertes. */
?>
<div class="page-header anim-entree">
    <div>
        <h1 class="page-title">Stock des éléments</h1>
        <p class="page-sub"><?= e(count($elements)) ?> pièce<?= count($elements) > 1 ? 's' : '' ?> référencée<?= count($elements) > 1 ? 's' : '' ?></p>
    </div>
</div>

<?php if ($nbAlertes > 0): ?>
    <div class="alert alert-warning anim-entree mb-6" style="--i:1">
        <?= icone('alerte') ?>
        <span><strong><?= e($nbAlertes) ?> pièce(s) en stock bas</strong> :
        elles ne permettent plus de faire <?= e(STOCK_ALERTE_BOITES) ?> boîtes d'un des jeux qui les utilisent.</span>
    </div>
<?php endif; ?>

<div class="table-wrap anim-entree" style="--i:2">
    <table class="table table-hover anim-lignes">
        <thead>
        <tr>
            <th scope="col">Code</th>
            <th scope="col">Pièce</th>
            <th scope="col" class="text-right">En stock</th>
            <th scope="col" class="text-right">Réservé</th>
            <th scope="col" class="text-right">Encore libre</th>
            <th scope="col" class="text-right" title="Boîtes encore réalisables pour le jeu le plus limité par cette pièce">Boîtes possibles</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($elements as $el): ?>
            <tr<?= $el['alerte'] ? ' class="row-warning"' : '' ?>>
                <td><a class="font-semibold" href="<?= e(url('element.show', ['id' => $el['id_element']])) ?>"><?= e($el['code_element']) ?></a></td>
                <td>
                    <span class="piece">
                        <?= tuile_piece($el['libelle']) ?>
                        <span><?= e($el['libelle']) ?>
                        <?php if ($el['alerte']): ?><span class="badge badge-warning ml-1">Stock bas</span><?php endif; ?></span>
                    </span>
                </td>
                <td class="text-right tabular-nums"><?= e($el['unites_en_reserve']) ?></td>
                <td class="text-right tabular-nums text-muted"><?= e($el['reserve']) ?></td>
                <td class="text-right font-semibold tabular-nums"><?= e($el['libre']) ?></td>
                <td class="text-right tabular-nums"><?= $el['boites_min'] === null ? '<span class="text-muted">—</span>' : e($el['boites_min']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="anim-entree mt-3 text-xs text-muted" style="--i:3">
    <strong class="text-fg">Réservé</strong> : pièces mises de côté pour les commandes en cours (de la demande à la remise).
    <strong class="text-fg">Encore libre</strong> = en stock − réservé.
</p>
