<?php
/**
 * Fiche d'un jeu. Variables : $modele, $pieces (triées de la plus limitante à la moins limitante),
 * $boitesPossibles, $simulation (null ou ['nb', 'manques']), $erreurs, $saisieNb.
 */
?>
<?= fil_ariane([['Modèles', url('modele.index')], [$modele['nom'], null]]) ?>

<div class="page-header anim-entree">
    <h1 class="page-title"><?= e($modele['nom']) ?></h1>
    <span class="badge badge-light badge-plain font-mono"><?= e($modele['code_modele']) ?></span>
    <?php if ($boitesPossibles < STOCK_ALERTE_BOITES): ?><span class="badge badge-warning">Stock bas</span><?php endif; ?>
</div>

<div class="grid gap-6 lg:grid-cols-12">
    <!-- Composition et boîtes possibles -->
    <section class="card anim-entree lg:col-span-7" style="--i:1">
        <div class="card-body">
            <h2 class="section-title">Composition</h2>
            <div class="mb-5 flex items-baseline gap-3 rounded-2xl bg-surface-2/60 p-4">
                <span class="text-4xl font-semibold tabular-nums tracking-tight text-accent" data-compteur="<?= e($boitesPossibles) ?>"><?= e($boitesPossibles) ?></span>
                <span class="text-sm text-muted">boîte(s) possible(s) avec les pièces encore libres</span>
            </div>
            <div class="overflow-x-auto">
                <table class="table table-compact">
                    <thead>
                    <tr>
                        <th scope="col">Pièce</th>
                        <th scope="col" class="text-right">Par boîte</th>
                        <th scope="col" class="text-right">Encore libre</th>
                        <th scope="col" class="text-right">Boîtes possibles</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pieces as $i => $p): ?>
                        <!-- La 1re ligne est la pièce limitante (tri par boîtes possibles croissantes) -->
                        <tr>
                            <td>
                                <span class="piece">
                                    <?= tuile_piece($p['libelle']) ?>
                                    <span><a href="<?= e(url('element.show', ['id' => $p['id_element']])) ?>"><?= e($p['libelle']) ?></a>
                                    <?php if ($i === 0): ?><span class="badge badge-warning ml-1">limitante</span><?php endif; ?></span>
                                </span>
                            </td>
                            <td class="text-right tabular-nums"><?= e($p['unites_par_boite']) ?></td>
                            <td class="text-right tabular-nums"><?= e($p['disponible']) ?></td>
                            <td class="text-right font-semibold tabular-nums"><?= e($p['boites_possibles']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-xs text-muted">
                Boîtes possibles d'une pièce = encore libre ÷ unités par boîte (arrondi vers le bas).
                Le jeu est limité par la pièce qui en permet le moins.
            </p>
        </div>
    </section>

    <!-- Simulateur : ne réserve rien, calcule seulement -->
    <section class="card anim-entree lg:col-span-5" style="--i:2">
        <div class="card-body">
            <h2 class="section-title flex items-center gap-2"><?= icone('calculer', 'size-[18px] text-muted') ?>Simulateur</h2>
            <p class="mb-4 text-sm text-muted">Un partenaire demande combien de boîtes on peut lui faire ? Testez un nombre : rien n'est réservé.</p>
            <form method="get" action="index.php" class="mb-4 flex items-start gap-2" novalidate>
                <input type="hidden" name="route" value="modele.show">
                <input type="hidden" name="id" value="<?= e($modele['id_modele']) ?>">
                <div class="flex-1">
                    <label for="nb" class="sr-only">Nombre de boîtes</label>
                    <input type="number" class="input<?= f_classe($erreurs, 'nb') ?>" id="nb" name="nb"
                           min="1" max="1000" placeholder="Nombre de boîtes" value="<?= e($saisieNb) ?>">
                    <?= f_erreur($erreurs, 'nb') ?>
                </div>
                <button type="submit" class="btn btn-primary">Simuler</button>
            </form>

            <?php if ($simulation !== null): ?>
                <?php if ($simulation['manques'] === []): ?>
                    <div class="alert alert-success anim-entree">
                        <?= icone('succes') ?>
                        <span><strong><?= e($simulation['nb']) ?> boîte(s)</strong> : toutes les pièces sont disponibles.</span>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger anim-entree">
                        <?= icone('erreur') ?>
                        <div>
                            <strong><?= e($simulation['nb']) ?> boîte(s) : impossible pour l'instant.</strong>
                            Maximum actuel : <?= e($boitesPossibles) ?>. Il manque :
                            <ul class="mt-2 list-disc space-y-1 pl-5">
                                <?php foreach ($simulation['manques'] as $m): ?>
                                    <li>
                                        <a href="<?= e(url('element.show', ['id' => $m['id_element']])) ?>"><?= e($m['libelle']) ?></a> :
                                        <strong><?= e($m['manque']) ?></strong> (il en faut <?= e($m['necessaire']) ?>, <?= e($m['libre']) ?> libre(s))
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</div>
