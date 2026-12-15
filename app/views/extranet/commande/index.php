<?php
/** Mes commandes (extranet). Variables : $commandes. */
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Mes commandes</h1>
    <a class="btn btn-inventaire" href="<?= e(url('commande.create')) ?>">Demander une série</a>
</div>

<?php if ($commandes === []): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-secondary">Vous n'avez pas encore de commande.</div>
    </div>
<?php else: ?>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Jeu</th>
                <th scope="col" class="text-end">Boîtes demandées</th>
                <th scope="col" class="text-end">Boîtes confirmées</th>
                <th scope="col">Demandée le</th>
                <th scope="col">Statut</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($commandes as $c): ?>
                <?php [$libelle, $couleur] = CommandeModel::STATUTS[$c['statut']]; ?>
                <tr>
                    <td><a class="fw-semibold" href="<?= e(url('commande.show', ['id' => $c['id_commande']])) ?>"><?= e($c['code_commande']) ?></a></td>
                    <td><?= e($c['modele_nom']) ?></td>
                    <td class="text-end"><?= e($c['nb_boites_demandees']) ?></td>
                    <td class="text-end"><?= $c['nb_boites_validees'] === null ? '<span class="text-secondary">—</span>' : e($c['nb_boites_validees']) ?></td>
                    <td><?= e(date_fr($c['date_demande'])) ?></td>
                    <td><span class="badge text-bg-<?= e($couleur) ?>"><?= e($libelle) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
