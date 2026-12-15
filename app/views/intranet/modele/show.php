<?php
/**
 * Fiche d'un jeu. Variables : $modele, $pieces (triées de la plus limitante à la moins limitante),
 * $boitesPossibles, $simulation (null ou ['nb', 'manques']), $erreurs, $saisieNb.
 */
?>
<?= fil_ariane([['Modèles', url('modele.index')], [$modele['nom'], null]]) ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0"><?= e($modele['nom']) ?></h1>
    <span class="text-secondary"><?= e($modele['code_modele']) ?></span>
    <?php if ($boitesPossibles < STOCK_ALERTE_BOITES): ?><span class="badge text-bg-warning">Stock bas</span><?php endif; ?>
</div>

<div class="row g-4">
    <!-- Composition et boîtes possibles -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Composition</h2>
                <p class="mb-3">
                    <span class="display-6 fw-semibold"><?= e($boitesPossibles) ?></span>
                    boîte(s) possible(s) avec les pièces encore libres.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                        <tr>
                            <th scope="col">Pièce</th>
                            <th scope="col" class="text-end">Par boîte</th>
                            <th scope="col" class="text-end">Encore libre</th>
                            <th scope="col" class="text-end">Boîtes possibles</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pieces as $i => $p): ?>
                            <!-- La 1re ligne est la pièce limitante (tri par boîtes possibles croissantes) -->
                            <tr<?= $i === 0 ? ' class="table-warning"' : '' ?>>
                                <td>
                                    <a href="<?= e(url('element.show', ['id' => $p['id_element']])) ?>"><?= e($p['libelle']) ?></a>
                                    <?php if ($i === 0): ?><span class="badge text-bg-warning ms-1">limitante</span><?php endif; ?>
                                </td>
                                <td class="text-end"><?= e($p['unites_par_boite']) ?></td>
                                <td class="text-end"><?= e($p['disponible']) ?></td>
                                <td class="text-end fw-semibold"><?= e($p['boites_possibles']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-secondary mt-2 mb-0">
                    Boîtes possibles d'une pièce = encore libre ÷ unités par boîte (arrondi vers le bas).
                    Le jeu est limité par la pièce qui en permet le moins.
                </p>
            </div>
        </div>
    </div>

    <!-- Simulateur : ne réserve rien, calcule seulement -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Simulateur</h2>
                <p class="small text-secondary">Un partenaire demande combien de boîtes on peut lui faire ? Testez un nombre : rien n'est réservé.</p>
                <form method="get" action="index.php" class="d-flex gap-2 align-items-start mb-3" novalidate>
                    <input type="hidden" name="route" value="modele.show">
                    <input type="hidden" name="id" value="<?= e($modele['id_modele']) ?>">
                    <div class="flex-grow-1">
                        <label for="nb" class="visually-hidden">Nombre de boîtes</label>
                        <input type="number" class="form-control<?= f_classe($erreurs, 'nb') ?>" id="nb" name="nb"
                               min="1" max="1000" placeholder="Nombre de boîtes" value="<?= e($saisieNb) ?>">
                        <?= f_erreur($erreurs, 'nb') ?>
                    </div>
                    <button type="submit" class="btn btn-inventaire">Simuler</button>
                </form>

                <?php if ($simulation !== null): ?>
                    <?php if ($simulation['manques'] === []): ?>
                        <div class="alert alert-success mb-0">
                            ✔ <strong><?= e($simulation['nb']) ?> boîte(s)</strong> : toutes les pièces sont disponibles.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger mb-0">
                            <strong><?= e($simulation['nb']) ?> boîte(s) : impossible pour l'instant.</strong>
                            Maximum actuel : <?= e($boitesPossibles) ?>. Il manque :
                            <ul class="mb-0 mt-2">
                                <?php foreach ($simulation['manques'] as $m): ?>
                                    <li>
                                        <a class="alert-link" href="<?= e(url('element.show', ['id' => $m['id_element']])) ?>"><?= e($m['libelle']) ?></a> :
                                        <strong><?= e($m['manque']) ?></strong> (il en faut <?= e($m['necessaire']) ?>, <?= e($m['libre']) ?> libre(s))
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
