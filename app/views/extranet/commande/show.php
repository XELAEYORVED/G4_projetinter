<?php
/** Suivi d'une commande (extranet). Variables : $commande. */
[$libelleStatut, $couleurStatut] = CommandeModel::STATUTS[$commande['statut']];

// Étapes affichées au partenaire, dans l'ordre. Une étape est « faite » si la commande l'a dépassée.
$etapes = [
    'demandee'       => 'Demande reçue',
    'validee'        => 'Quantité confirmée',
    'en_preparation' => 'En fabrication',
    'controlee'      => 'Prête (contrôlée)',
    'remise'         => 'Remise',
];
$ordre = array_keys($etapes);
$position = array_search($commande['statut'], $ordre, true);   // false si annulée
?>
<?= fil_ariane([['Mes commandes', url('commande.index')], [$commande['code_commande'], null]]) ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0"><?= e($commande['code_commande']) ?></h1>
    <span class="badge fs-6 text-bg-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span>
    <?php if (in_array($commande['statut'], ['controlee', 'remise'], true)): ?>
        <!-- feature/fiche-fabrication : bon à présenter à l'accueil -->
        <a class="btn btn-outline-success btn-sm ms-auto" href="<?= e(url('bon.show', ['id' => $commande['id_commande']])) ?>">Bon de retrait</a>
    <?php endif; ?>
</div>

<?php if ($position === false): ?>
    <div class="alert alert-secondary">Cette commande a été annulée.</div>
<?php else: ?>
    <!-- Avancement : une pastille par étape -->
    <ol class="list-group list-group-horizontal-md mb-4">
        <?php foreach ($ordre as $i => $code): ?>
            <li class="list-group-item flex-fill <?= $i <= $position ? 'list-group-item-success' : 'text-secondary' ?>">
                <?= $i <= $position ? '✔' : '○' ?> <?= e($etapes[$code]) ?>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-4">Jeu</dt>
            <dd class="col-sm-8"><?= e($commande['modele_nom']) ?></dd>

            <dt class="col-sm-4">Boîtes demandées</dt>
            <dd class="col-sm-8"><?= e($commande['nb_boites_demandees']) ?></dd>

            <dt class="col-sm-4">Boîtes confirmées</dt>
            <dd class="col-sm-8">
                <?php if ($commande['nb_boites_validees'] === null): ?>
                    <span class="text-secondary">en attente de confirmation par l'atelier</span>
                <?php else: ?>
                    <?= e($commande['nb_boites_validees']) ?>
                    <?php if ($commande['nb_boites_validees'] < $commande['nb_boites_demandees']): ?>
                        <span class="text-secondary small">(moins que demandé)</span>
                    <?php endif; ?>
                <?php endif; ?>
            </dd>

            <dt class="col-sm-4">Demandée le</dt>
            <dd class="col-sm-8"><?= e(date_heure_fr($commande['date_demande'])) ?></dd>

            <?php if ($commande['date_validation'] !== null): ?>
                <dt class="col-sm-4">Confirmée le</dt>
                <dd class="col-sm-8"><?= e(date_heure_fr($commande['date_validation'])) ?></dd>
            <?php endif; ?>

            <?php if ($commande['date_remise'] !== null): ?>
                <dt class="col-sm-4">Remise le</dt>
                <dd class="col-sm-8"><?= e(date_heure_fr($commande['date_remise'])) ?></dd>
            <?php endif; ?>
        </dl>
    </div>
</div>

<?php // Documents de la commande (feature/documents) ?>
<?php require VIEW_PATH . '/extranet/document/_commande.php'; ?>
