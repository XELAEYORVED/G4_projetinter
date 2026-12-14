<?php
/**
 * Fiche d'une commande. Variables : $commande, $pieces, $controles.
 */
[$libelleStatut, $couleurStatut] = CommandeModel::STATUTS[$commande['statut']];
// Nombre de boîtes à fabriquer : les validées si la commande est validée, sinon les demandées.
$nbBoites = $commande['nb_boites_validees'] ?? $commande['nb_boites_demandees'];
$estEngagee = in_array($commande['statut'], CommandeModel::STATUTS_ENGAGES, true);
?>
<?= fil_ariane([['Commandes', url('commande.index')], [$commande['code_commande'], null]]) ?>

<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
    <h1 class="h3 mb-0"><?= e($commande['code_commande']) ?></h1>
    <span class="badge fs-6 text-bg-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span>
</div>

<div class="row g-4">
    <!-- Informations générales -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Demande</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-5">Modèle</dt>
                    <dd class="col-sm-7"><?= e($commande['modele_nom']) ?> <span class="text-secondary">(<?= e($commande['code_modele']) ?>)</span></dd>

                    <dt class="col-sm-5">Boîtes demandées</dt>
                    <dd class="col-sm-7"><?= e($commande['nb_boites_demandees']) ?></dd>

                    <dt class="col-sm-5">Boîtes validées</dt>
                    <dd class="col-sm-7"><?= $commande['nb_boites_validees'] === null ? '<span class="text-secondary">—</span>' : e($commande['nb_boites_validees']) ?></dd>

                    <dt class="col-sm-5">Demandée le</dt>
                    <dd class="col-sm-7"><?= e(date_heure_fr($commande['date_demande'])) ?></dd>

                    <?php if ($commande['date_validation'] !== null): ?>
                        <dt class="col-sm-5">Validée le</dt>
                        <dd class="col-sm-7"><?= e(date_heure_fr($commande['date_validation'])) ?> par <?= e($commande['validateur_nom']) ?></dd>
                    <?php endif; ?>

                    <?php if ($commande['date_remise'] !== null): ?>
                        <dt class="col-sm-5">Remise le</dt>
                        <dd class="col-sm-7"><?= e(date_heure_fr($commande['date_remise'])) ?> par <?= e($commande['remettant_nom']) ?></dd>
                    <?php endif; ?>
                </dl>

                <h2 class="h5 mt-4">Partenaire</h2>
                <p class="mb-0">
                    <strong><?= e($commande['organisation']) ?></strong><br>
                    <?= e($commande['partenaire_prenom'] . ' ' . $commande['partenaire_nom']) ?><br>
                    <a href="mailto:<?= e($commande['partenaire_email']) ?>"><?= e($commande['partenaire_email']) ?></a>
                    <?php if ($commande['partenaire_telephone'] !== null): ?>
                        <br><?= e($commande['partenaire_telephone']) ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Pièces nécessaires -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Pièces pour <?= e($nbBoites) ?> boîte<?= $nbBoites > 1 ? 's' : '' ?></h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                        <tr>
                            <th scope="col">Élément</th>
                            <th scope="col" class="text-end">Par boîte</th>
                            <th scope="col" class="text-end">Nécessaire</th>
                            <th scope="col" class="text-end">Disponible</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pieces as $p): ?>
                            <?php
                            $necessaire = $p['unites_par_boite'] * $nbBoites;
                            // Avant validation : on signale en rouge les pièces qui manqueraient pour valider.
                            $manque = $commande['statut'] === 'demandee' && $necessaire > $p['disponible'];
                            ?>
                            <tr<?= $manque ? ' class="table-danger"' : '' ?>>
                                <td><?= e($p['libelle']) ?> <span class="text-secondary small"><?= e($p['code_element']) ?></span></td>
                                <td class="text-end"><?= e($p['unites_par_boite']) ?></td>
                                <td class="text-end fw-semibold"><?= e($necessaire) ?></td>
                                <td class="text-end"><?= e($p['disponible']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-secondary mt-2 mb-0">
                    Disponible = réserve − pièces réservées par les commandes validées, en préparation ou contrôlées.
                    <?php if ($estEngagee): ?>Les pièces de cette commande sont déjà réservées.<?php endif; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Contrôles qualité -->
<div class="card border-0 shadow-sm mt-4">
    <div class="card-body">
        <h2 class="h5">Contrôles qualité</h2>
        <?php if ($controles === []): ?>
            <p class="text-secondary mb-0">Aucun contrôle pour l'instant.</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($controles as $k): ?>
                    <li class="list-group-item px-0">
                        <span class="badge text-bg-<?= $k['resultat'] === 'conforme' ? 'success' : 'danger' ?>">
                            <?= $k['resultat'] === 'conforme' ? 'Conforme' : 'Non conforme' ?>
                        </span>
                        <?= e($k['nb_boites_conformes']) ?> / <?= e($k['nb_boites_controlees']) ?> boîtes conformes
                        — <?= e(date_heure_fr($k['date_controle'])) ?>, <?= e($k['controleur_nom']) ?>
                        <?php if ($k['remarque'] !== null): ?>
                            <br><span class="text-secondary small"><?= e($k['remarque']) ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
