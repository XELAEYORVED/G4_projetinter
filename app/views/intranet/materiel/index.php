<?php
/**
 * Parc informatique (ADM, lecture seule). Variables : $materiels, $recapitulatif, $departements,
 * $departementActif, $typeActif.
 */
$libellesDepartements = array_column($departements, 'libelle', 'code_departement');
$filtre = $departementActif !== '' || $typeActif !== '';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Parc informatique</h1>
    <span class="badge text-bg-secondary">Lecture seule</span>
</div>

<!-- Récapitulatif : nombre d'équipements par département et par type -->
<div class="table-responsive bg-white rounded shadow-sm mb-4">
    <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
        <tr>
            <th scope="col">Département</th>
            <?php foreach (MaterielModel::TYPES as $libelle): ?>
                <th scope="col" class="text-end"><?= e($libelle) ?></th>
            <?php endforeach; ?>
            <th scope="col" class="text-end">Total</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($recapitulatif as $code => $parType): ?>
            <tr>
                <th scope="row"><?= e($code) ?> <span class="fw-normal text-secondary small"><?= e($libellesDepartements[$code] ?? '') ?></span></th>
                <?php foreach (array_keys(MaterielModel::TYPES) as $t): ?>
                    <td class="text-end"><?= e($parType[$t]) ?></td>
                <?php endforeach; ?>
                <td class="text-end fw-semibold"><?= e(array_sum($parType)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot class="table-light">
        <tr>
            <th scope="row">Total</th>
            <?php foreach (array_keys(MaterielModel::TYPES) as $t): ?>
                <td class="text-end fw-semibold"><?= e(array_sum(array_column($recapitulatif, $t))) ?></td>
            <?php endforeach; ?>
            <td class="text-end fw-bold"><?= e(array_sum(array_map('array_sum', $recapitulatif))) ?></td>
        </tr>
        </tfoot>
    </table>
</div>

<!-- Filtres (GET) -->
<form method="get" action="index.php" class="row g-2 align-items-end mb-3">
    <input type="hidden" name="route" value="materiel.index">
    <div class="col-sm-5 col-md-4">
        <label for="departement" class="form-label">Département</label>
        <select class="form-select" id="departement" name="departement">
            <option value="">Tous</option>
            <?php foreach ($departements as $d): ?>
                <option value="<?= e($d['code_departement']) ?>"<?= f_selected($departementActif === $d['code_departement']) ?>>
                    <?= e($d['code_departement'] . ' — ' . $d['libelle']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-4 col-md-3">
        <label for="type" class="form-label">Type</label>
        <select class="form-select" id="type" name="type">
            <option value="">Tous</option>
            <?php foreach (MaterielModel::TYPES as $code => $libelle): ?>
                <option value="<?= e($code) ?>"<?= f_selected($typeActif === $code) ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-3 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-inventaire">Filtrer</button>
        <?php if ($filtre): ?>
            <a class="btn btn-outline-secondary" href="<?= e(url('materiel.index')) ?>">Effacer</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($materiels === []): ?>
    <p class="text-secondary">Aucun équipement pour ces filtres.</p>
<?php else: ?>
    <p class="small text-secondary mb-2"><?= e(count($materiels)) ?> équipement(s).</p>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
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
                    <td class="fw-semibold"><?= e($m['code_materiel']) ?></td>
                    <td><?= e(MaterielModel::TYPES[$m['type']] ?? $m['type']) ?></td>
                    <td><?= e($m['code_departement']) ?> <span class="text-secondary small"><?= e($m['departement_libelle']) ?></span></td>
                    <td><?= e(MaterielModel::USAGES[$m['usage']] ?? $m['usage']) ?></td>
                    <td>
                        <?php if ($m['employe_nom'] === null): ?>
                            <span class="text-secondary">—</span>
                        <?php else: ?>
                            <?= e($m['employe_nom']) ?> <span class="text-secondary small"><?= e($m['code_employe']) ?></span>
                            <?php if (!$m['employe_actif']): ?><span class="badge text-bg-warning">inactif</span><?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= $m['connecte_reseau']
                            ? '<span class="badge text-bg-success">connecté</span>'
                            : '<span class="badge text-bg-secondary">hors réseau</span>' ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
