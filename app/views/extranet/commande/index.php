<?php
/** Les commandes de mon organisation (extranet). Variables : $commandes. */
?>
<div class="page-header anim-entree justify-between">
    <div>
        <h1 class="page-title">Mes commandes</h1>
        <p class="page-sub">Les séries de <?= e(partenaire_connecte()['organisation']) ?>, passées par vous ou un collègue.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('commande.create')) ?>"><?= icone('plus') ?>Demander une série</a>
</div>

<?php if ($commandes === []): ?>
    <div class="card anim-entree" style="--i:1">
        <div class="empty">
            <?= icone('vide') ?>
            <p class="font-medium text-fg">Vous n'avez pas encore de commande.</p>
            <a class="btn btn-secondary btn-sm mt-2" href="<?= e(url('commande.create')) ?>">Demander une première série</a>
        </div>
    </div>
<?php else: ?>
    <div class="table-wrap anim-entree" style="--i:1">
        <table class="table table-hover anim-lignes">
            <thead>
            <tr>
                <th scope="col">Code</th>
                <th scope="col">Jeu</th>
                <th scope="col" class="text-right">Boîtes demandées</th>
                <th scope="col" class="text-right">Boîtes confirmées</th>
                <th scope="col">Demandée le</th>
                <th scope="col">Demandée par</th>
                <th scope="col">Statut</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($commandes as $c): ?>
                <?php [$libelle, $couleur] = CommandeModel::STATUTS[$c['statut']]; ?>
                <tr>
                    <td><a class="font-semibold" href="<?= e(url('commande.show', ['id' => $c['id_commande']])) ?>"><?= e($c['code_commande']) ?></a></td>
                    <td><?= e($c['modele_nom']) ?></td>
                    <td class="text-right tabular-nums"><?= e($c['nb_boites_demandees']) ?></td>
                    <td class="text-right tabular-nums"><?= $c['nb_boites_validees'] === null ? '<span class="text-muted">—</span>' : e($c['nb_boites_validees']) ?></td>
                    <td class="text-muted"><?= e(date_fr($c['date_demande'])) ?></td>
                    <td class="text-muted"><?= e($c['partenaire_prenom'] . ' ' . $c['partenaire_nom']) ?></td>
                    <td><span class="badge badge-<?= e($couleur) ?>"><?= e($libelle) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
