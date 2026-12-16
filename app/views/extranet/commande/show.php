<?php
/** Suivi d'une commande (extranet). Variables : $commande. */
[$libelleStatut, $couleurStatut] = CommandeModel::STATUTS[$commande['statut']];

// Étapes affichées au partenaire, dans l'ordre. Une étape est « faite » si la commande l'a dépassée.
$etapes = [
    'demandee'       => 'Demande reçue',
    'validee'        => 'Quantité confirmée',
    'en_preparation' => 'En préparation',
    'controlee'      => 'Prête (contrôlée)',
    'remise'         => 'Remise',
];
$ordre = array_keys($etapes);
$position = array_search($commande['statut'], $ordre, true);   // false si annulée
?>
<?= fil_ariane([['Mes commandes', url('commande.index')], [$commande['code_commande'], null]]) ?>

<div class="page-header anim-entree">
    <h1 class="page-title"><?= e($commande['code_commande']) ?></h1>
    <span class="badge badge-lg badge-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span>
    <?php if (in_array($commande['statut'], ['controlee', 'remise'], true)): ?>
        <!-- feature/fiche-fabrication : bon à présenter à l'accueil -->
        <a class="btn btn-success-outline btn-sm ml-auto" href="<?= e(url('bon.show', ['id' => $commande['id_commande']])) ?>"><?= icone('imprimer') ?>Bon de retrait</a>
    <?php endif; ?>
</div>

<?php if ($position === false): ?>
    <div class="alert alert-secondary anim-entree mb-6" style="--i:1"><?= icone('info') ?><span>Cette commande a été annulée.</span></div>
<?php else: ?>
    <!-- Avancement : une pastille par étape -->
    <ol class="steps">
        <?php foreach ($ordre as $i => $code): ?>
            <li class="step anim-entree<?= $i <= $position ? ' is-done' : '' ?><?= $i === $position ? ' is-current' : '' ?>" style="--i:<?= $i + 1 ?>">
                <span class="step-dot"><?= $i <= $position ? icone('coche', 'size-3.5') : $i + 1 ?></span>
                <span class="font-medium"><?= e($etapes[$code]) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<div class="card anim-entree" style="--i:3">
    <div class="card-body">
        <h2 class="section-title">Détails</h2>
        <dl class="dl-grid">
            <dt>Jeu</dt>
            <dd><?= e($commande['modele_nom']) ?></dd>

            <dt>Boîtes demandées</dt>
            <dd class="tabular-nums"><?= e($commande['nb_boites_demandees']) ?></dd>

            <dt>Boîtes confirmées</dt>
            <dd>
                <?php if ($commande['nb_boites_validees'] === null): ?>
                    <span class="font-normal text-muted">en attente de confirmation par l'atelier</span>
                <?php else: ?>
                    <?= e($commande['nb_boites_validees']) ?>
                    <?php if ($commande['nb_boites_validees'] < $commande['nb_boites_demandees']): ?>
                        <span class="text-xs font-normal text-muted">(moins que demandé)</span>
                    <?php endif; ?>
                <?php endif; ?>
            </dd>

            <dt>Demandée le</dt>
            <dd><?= e(date_heure_fr($commande['date_demande'])) ?></dd>

            <dt>Demandée par</dt>
            <dd><?= e($commande['partenaire_prenom'] . ' ' . $commande['partenaire_nom']) ?></dd>

            <?php if ($commande['date_validation'] !== null): ?>
                <dt>Confirmée le</dt>
                <dd><?= e(date_heure_fr($commande['date_validation'])) ?></dd>
            <?php endif; ?>

            <?php if ($commande['date_remise'] !== null): ?>
                <dt>Remise le</dt>
                <dd><?= e(date_heure_fr($commande['date_remise'])) ?></dd>
            <?php endif; ?>
        </dl>
    </div>
</div>

<?php // Documents de la commande (feature/documents) ?>
<?php require VIEW_PATH . '/extranet/document/_commande.php'; ?>
