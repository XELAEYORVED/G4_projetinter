<?php
/**
 * Liste des commandes. Variables : $commandes, $compteParStatut, $statutActif, $recherche.
 */
$total = array_sum($compteParStatut);
?>
<div class="page-header anim-entree justify-between">
    <div>
        <h1 class="page-title">Commandes</h1>
        <p class="page-sub"><?= e($total) ?> commande<?= $total > 1 ? 's' : '' ?> au total</p>
    </div>
    <!-- Recherche (GET : l'URL peut être partagée ou mise en favori) -->
    <form method="get" action="index.php" class="relative w-full sm:w-80" role="search">
        <input type="hidden" name="route" value="commande.index">
        <?php if ($statutActif !== ''): ?><input type="hidden" name="statut" value="<?= e($statutActif) ?>"><?php endif; ?>
        <?= icone('recherche', 'pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted') ?>
        <input type="search" class="input pl-10" name="q" value="<?= e($recherche) ?>" maxlength="100"
               placeholder="Code ou organisation…" aria-label="Rechercher une commande">
    </form>
</div>

<!-- Filtre par statut : un onglet par étape du cycle de vie, avec le nombre de commandes -->
<nav class="pills anim-entree" style="--i:1" aria-label="Filtrer par statut">
    <a class="pill<?= $statutActif === '' ? ' is-active' : '' ?>" href="<?= e(url('commande.index')) ?>"<?= $statutActif === '' ? ' aria-current="page"' : '' ?>>
        Toutes <span class="pill-count"><?= e($total) ?></span>
    </a>
    <?php foreach (CommandeModel::STATUTS as $code => [$libelle, $couleur]): ?>
        <a class="pill<?= $statutActif === $code ? ' is-active' : '' ?>" href="<?= e(url('commande.index', ['statut' => $code])) ?>"<?= $statutActif === $code ? ' aria-current="page"' : '' ?>>
            <span class="dot text-statut-<?= e($couleur) ?>"></span><?= e($libelle) ?> <span class="pill-count"><?= e($compteParStatut[$code]) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($commandes === []): ?>
    <div class="card anim-entree" style="--i:2">
        <div class="empty">
            <?= icone('vide') ?>
            <p>Aucune commande<?= $statutActif !== '' ? ' avec ce statut' : '' ?><?= $recherche !== '' ? ' pour « ' . e($recherche) . ' »' : '' ?>.</p>
            <?php if ($recherche !== '' || $statutActif !== ''): ?>
                <a class="btn btn-secondary btn-sm mt-2" href="<?= e(url('commande.index')) ?>">Effacer les filtres</a>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="table-wrap anim-entree" style="--i:2">
        <table class="table table-hover anim-lignes">
            <thead>
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Partenaire</th>
                <th scope="col">Modèle</th>
                <th scope="col" class="text-right">Boîtes</th>
                <th scope="col">Demandée le</th>
                <th scope="col">Statut</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($commandes as $c): ?>
                <?php [$libelle, $couleur] = CommandeModel::STATUTS[$c['statut']]; ?>
                <tr>
                    <td><a class="font-semibold" href="<?= e(url('commande.show', ['id' => $c['id_commande']])) ?>"><?= e($c['code_commande']) ?></a></td>
                    <td><?= e($c['organisation']) ?></td>
                    <td class="text-muted"><?= e($c['modele_nom']) ?></td>
                    <td class="text-right tabular-nums">
                        <?php if ($c['nb_boites_validees'] !== null && $c['nb_boites_validees'] !== $c['nb_boites_demandees']): ?>
                            <span title="validées / demandées"><?= e($c['nb_boites_validees']) ?> <span class="text-muted">/ <?= e($c['nb_boites_demandees']) ?></span></span>
                        <?php else: ?>
                            <?= e($c['nb_boites_demandees']) ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted"><?= e(date_fr($c['date_demande'])) ?></td>
                    <td><span class="badge badge-<?= e($couleur) ?>"><?= e($libelle) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
