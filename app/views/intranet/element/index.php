<?php
/** Stock des éléments. Variables : $elements, $nbAlertes. */
?>
<h1 class="h3 mb-3">Stock des éléments</h1>

<?php if ($nbAlertes > 0): ?>
    <div class="alert alert-warning">
        <strong><?= e($nbAlertes) ?> pièce(s) en stock bas</strong> :
        elles ne permettent plus de faire <?= e(STOCK_ALERTE_BOITES) ?> boîtes d'un des jeux qui les utilisent.
    </div>
<?php endif; ?>

<div class="table-responsive bg-white rounded shadow-sm">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th scope="col">Code</th>
            <th scope="col">Pièce</th>
            <th scope="col" class="text-end">En stock</th>
            <th scope="col" class="text-end">Réservé</th>
            <th scope="col" class="text-end">Encore libre</th>
            <th scope="col" class="text-end" title="Boîtes encore réalisables pour le jeu le plus limité par cette pièce">Boîtes possibles</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($elements as $el): ?>
            <tr<?= $el['alerte'] ? ' class="table-warning"' : '' ?>>
                <td><a class="fw-semibold" href="<?= e(url('element.show', ['id' => $el['id_element']])) ?>"><?= e($el['code_element']) ?></a></td>
                <td>
                    <?= e($el['libelle']) ?>
                    <?php if ($el['alerte']): ?><span class="badge text-bg-warning ms-1">Stock bas</span><?php endif; ?>
                </td>
                <td class="text-end"><?= e($el['unites_en_reserve']) ?></td>
                <td class="text-end"><?= e($el['reserve']) ?></td>
                <td class="text-end fw-semibold"><?= e($el['libre']) ?></td>
                <td class="text-end"><?= $el['boites_min'] === null ? '<span class="text-secondary">—</span>' : e($el['boites_min']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="small text-secondary mt-2">
    <strong>Réservé</strong> : pièces mises de côté pour les commandes en cours (de la demande à la remise).
    <strong>Encore libre</strong> = en stock − réservé.
</p>
