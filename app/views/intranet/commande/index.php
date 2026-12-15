<?php
/**
 * Liste des commandes. Variables : $commandes, $compteParStatut, $statutActif, $recherche.
 */
$total = array_sum($compteParStatut);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Commandes</h1>
    <!-- Recherche (GET : l'URL peut être partagée ou mise en favori) -->
    <form method="get" action="index.php" class="d-flex gap-2" role="search">
        <input type="hidden" name="route" value="commande.index">
        <?php if ($statutActif !== ''): ?><input type="hidden" name="statut" value="<?= e($statutActif) ?>"><?php endif; ?>
        <input type="search" class="form-control" name="q" value="<?= e($recherche) ?>" maxlength="100"
               placeholder="Code ou organisation" aria-label="Rechercher une commande">
        <button type="submit" class="btn btn-outline-secondary">Rechercher</button>
    </form>
</div>

<!-- Filtre par statut : un onglet par étape du cycle de vie, avec le nombre de commandes -->
<ul class="nav nav-pills flex-wrap gap-1 mb-3">
    <li class="nav-item">
        <a class="nav-link<?= $statutActif === '' ? ' active' : '' ?>" href="<?= e(url('commande.index')) ?>">
            Toutes <span class="badge text-bg-light"><?= e($total) ?></span>
        </a>
    </li>
    <?php foreach (CommandeModel::STATUTS as $code => [$libelle, $couleur]): ?>
        <li class="nav-item">
            <a class="nav-link<?= $statutActif === $code ? ' active' : '' ?>" href="<?= e(url('commande.index', ['statut' => $code])) ?>">
                <?= e($libelle) ?> <span class="badge text-bg-light"><?= e($compteParStatut[$code]) ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($commandes === []): ?>
    <p class="text-secondary">
        Aucune commande<?= $statutActif !== '' ? ' avec ce statut' : '' ?><?= $recherche !== '' ? ' pour « ' . e($recherche) . ' »' : '' ?>.
    </p>
<?php else: ?>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Partenaire</th>
                <th scope="col">Modèle</th>
                <th scope="col" class="text-end">Boîtes</th>
                <th scope="col">Demandée le</th>
                <th scope="col">Statut</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($commandes as $c): ?>
                <?php [$libelle, $couleur] = CommandeModel::STATUTS[$c['statut']]; ?>
                <tr>
                    <td><a class="fw-semibold" href="<?= e(url('commande.show', ['id' => $c['id_commande']])) ?>"><?= e($c['code_commande']) ?></a></td>
                    <td><?= e($c['organisation']) ?></td>
                    <td><?= e($c['modele_nom']) ?></td>
                    <td class="text-end">
                        <?php if ($c['nb_boites_validees'] !== null && $c['nb_boites_validees'] !== $c['nb_boites_demandees']): ?>
                            <span title="validées / demandées"><?= e($c['nb_boites_validees']) ?> / <?= e($c['nb_boites_demandees']) ?></span>
                        <?php else: ?>
                            <?= e($c['nb_boites_demandees']) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= e(date_fr($c['date_demande'])) ?></td>
                    <td><span class="badge text-bg-<?= e($couleur) ?>"><?= e($libelle) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
