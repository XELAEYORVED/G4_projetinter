<?php
/**
 * Parc informatique (ADM, lecture seule). Variables : $materiels, $recapitulatif, $departements,
 * $departementActif, $typeActif.
 */
$libellesDepartements = array_column($departements, 'libelle', 'code_departement');
$filtre = $departementActif !== '' || $typeActif !== '';
$totalParc = array_sum(array_map('array_sum', $recapitulatif));
?>
<div class="page-header anim-entree">
    <div>
        <h1 class="page-title">Parc informatique</h1>
        <p class="page-sub"><span data-compteur="<?= e($totalParc) ?>"><?= e($totalParc) ?></span> équipements répartis par département</p>
    </div>
    <span class="badge badge-secondary badge-plain ml-auto"><?= icone('cadenas', 'size-3') ?>Lecture seule</span>
</div>

<!-- Récapitulatif : nombre d'équipements par département et par type -->
<div class="table-wrap anim-entree mb-8" style="--i:1">
    <table class="table table-compact">
        <thead>
        <tr>
            <th scope="col">Département</th>
            <?php foreach (MaterielModel::TYPES as $libelle): ?>
                <th scope="col" class="text-right"><?= e($libelle) ?></th>
            <?php endforeach; ?>
            <th scope="col" class="text-right">Total</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($recapitulatif as $code => $parType): ?>
            <tr>
                <th scope="row"><?= e($code) ?> <span class="font-normal text-muted text-xs"><?= e($libellesDepartements[$code] ?? '') ?></span></th>
                <?php foreach (array_keys(MaterielModel::TYPES) as $t): ?>
                    <td class="text-right tabular-nums<?= $parType[$t] === 0 ? ' text-muted/60' : '' ?>"><?= e($parType[$t]) ?></td>
                <?php endforeach; ?>
                <td class="text-right font-semibold tabular-nums"><?= e(array_sum($parType)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <th scope="row" class="text-left font-semibold">Total</th>
            <?php foreach (array_keys(MaterielModel::TYPES) as $t): ?>
                <td class="text-right font-semibold tabular-nums"><?= e(array_sum(array_column($recapitulatif, $t))) ?></td>
            <?php endforeach; ?>
            <td class="text-right font-bold tabular-nums"><?= e($totalParc) ?></td>
        </tr>
        </tfoot>
    </table>
</div>

<!-- Filtres (GET) -->
<form method="get" action="index.php" class="anim-entree mb-4 flex flex-wrap items-end gap-3" style="--i:2">
    <input type="hidden" name="route" value="materiel.index">
    <div class="w-full sm:w-64">
        <label for="departement" class="label">Département</label>
        <select class="input" id="departement" name="departement">
            <option value="">Tous</option>
            <?php foreach ($departements as $d): ?>
                <option value="<?= e($d['code_departement']) ?>"<?= f_selected($departementActif === $d['code_departement']) ?>>
                    <?= e($d['code_departement'] . ' — ' . $d['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="w-full sm:w-48">
        <label for="type" class="label">Type</label>
        <select class="input" id="type" name="type">
            <option value="">Tous</option>
            <?php foreach (MaterielModel::TYPES as $code => $libelle): ?>
                <option value="<?= e($code) ?>"<?= f_selected($typeActif === $code) ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="flex gap-2">
        <button type="submit" class="btn btn-primary"><?= icone('filtre') ?>Filtrer</button>
        <?php if ($filtre): ?>
            <a class="btn btn-ghost" href="<?= e(url('materiel.index')) ?>">Effacer</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($materiels === []): ?>
    <div class="card anim-entree" style="--i:3">
        <div class="empty"><?= icone('vide') ?><p>Aucun équipement pour ces filtres.</p></div>
    </div>
<?php else: ?>
    <p class="anim-entree mb-3 text-xs text-muted" style="--i:3"><?= e(count($materiels)) ?> équipement(s).</p>
    <div class="table-wrap anim-entree" style="--i:3">
        <table class="table table-hover anim-lignes">
            <thead>
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Type</th>
                <th scope="col">Département</th>
                <th scope="col">Usage</th>
                <th scope="col">Attribué à</th>
                <th scope="col">Réseau</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($materiels as $m): ?>
                <tr>
                    <td class="font-mono text-xs font-semibold"><?= e($m['code_materiel']) ?></td>
                    <td><?= e(MaterielModel::TYPES[$m['type']] ?? $m['type']) ?></td>
                    <td><?= e($m['code_departement']) ?> <span class="text-xs text-muted"><?= e($m['departement_libelle']) ?></span></td>
                    <td class="text-muted"><?= e(MaterielModel::USAGES[$m['usage']] ?? $m['usage']) ?></td>
                    <td>
                        <?php if ($m['employe_nom'] === null): ?>
                            <span class="text-muted">—</span>
                        <?php else: ?>
                            <?= e($m['employe_nom']) ?> <span class="text-xs text-muted"><?= e($m['code_employe']) ?></span>
                            <?php if (!$m['employe_actif']): ?><span class="badge badge-warning">inactif</span><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $m['connecte_reseau']
                            ? '<span class="badge badge-success">connecté</span>'
                            : '<span class="badge badge-secondary">hors réseau</span>' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
