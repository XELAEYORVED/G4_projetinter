<?php
/**
 * Tableau de bord. Variables : $employe, $compte (nombre par statut),
 * $aValider, $aLancer, $aControler, $aRemettre, $alertes, $journal (null = pas pour ce rôle).
 */

/** Petite liste de commandes réutilisée par chaque bloc. */
$listeCommandes = static function (array $commandes, string $vide): void {
    if ($commandes === []) {
        echo '<p class="text-secondary small mb-0">' . e($vide) . '</p>';
        return;
    }
    echo '<ul class="list-group list-group-flush">';
    foreach ($commandes as $c) {
        $boites = $c['nb_boites_validees'] ?? $c['nb_boites_demandees'];
        echo '<li class="list-group-item px-0 d-flex justify-content-between gap-2">'
            . '<span><a class="fw-semibold" href="' . e(url('commande.show', ['id' => $c['id_commande']])) . '">'
            . e($c['code_commande']) . '</a> · ' . e($c['modele_nom']) . ' · ' . e($boites) . ' boîte(s)</span>'
            . '<span class="text-secondary small text-end">' . e($c['organisation']) . '</span></li>';
    }
    echo '</ul>';
};
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Bonjour <?= e($employe['prenom']) ?></h1>
        <p class="text-secondary mb-0"><?= e($employe['role_libelle']) ?> · <?= e($employe['departement_libelle']) ?></p>
    </div>
    <p class="text-secondary mb-0"><?= e(date('d/m/Y')) ?></p>
</div>

<!-- Chiffres clés : commandes en cours par étape -->
<div class="row g-3 mb-4">
    <?php foreach (['demandee', 'validee', 'en_preparation', 'controlee'] as $statut): ?>
        <?php [$libelle, $couleur] = CommandeModel::STATUTS[$statut]; ?>
        <div class="col-6 col-md-3">
            <a class="card border-0 shadow-sm text-decoration-none h-100" href="<?= e(url('commande.index', ['statut' => $statut])) ?>">
                <div class="card-body">
                    <div class="small text-secondary"><?= e($libelle) ?></div>
                    <div class="display-6 fw-semibold text-<?= e($couleur) ?>"><?= e($compte[$statut]) ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <?php if ($aRemettre !== null): ?>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Lots prêts à remettre</h2>
                    <!-- Retrouver un lot au comptoir : code de commande ou nom de l'organisation -->
                    <form method="get" action="index.php" class="d-flex gap-2 mb-3" role="search">
                        <input type="hidden" name="route" value="commande.index">
                        <input type="search" class="form-control" name="q" maxlength="100"
                               placeholder="Retrouver un lot : code ou organisation" aria-label="Retrouver un lot">
                        <button type="submit" class="btn btn-inventaire">Chercher</button>
                    </form>
                    <?php $listeCommandes($aRemettre, 'Aucun lot contrôlé en attente de remise.'); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($aValider !== null): ?>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Commandes à valider</h2>
                    <?php $listeCommandes($aValider, 'Aucune nouvelle demande.'); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($alertes !== null): ?>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100<?= $alertes !== [] ? ' border-start border-warning border-4' : '' ?>">
                <div class="card-body">
                    <h2 class="h5">Stock bas</h2>
                    <?php if ($alertes === []): ?>
                        <p class="text-secondary small mb-0">Aucune pièce en stock bas.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($alertes as $el): ?>
                                <li class="list-group-item px-0 d-flex justify-content-between">
                                    <a href="<?= e(url('element.show', ['id' => $el['id_element']])) ?>"><?= e($el['libelle']) ?></a>
                                    <span class="small"><?= e($el['libre']) ?> libre(s) · <?= e($el['boites_min']) ?> boîte(s)</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($aLancer !== null): ?>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">À assembler (validées)</h2>
                    <?php $listeCommandes($aLancer, 'Aucune commande validée en attente.'); ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">En préparation (contrôle à faire)</h2>
                    <?php $listeCommandes($aControler, 'Aucune commande en préparation.'); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($journal !== null): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5">Dernières actions</h2>
                    <?php if ($journal === []): ?>
                        <p class="text-secondary small mb-0">Journal vide.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <tbody>
                                <?php foreach ($journal as $j): ?>
                                    <tr>
                                        <td class="text-secondary small text-nowrap"><?= e(date_heure_fr($j['date_action'])) ?></td>
                                        <td><code><?= e($j['action']) ?></code></td>
                                        <td><?= e($j['employe_nom'] ?? $j['partenaire_nom'] ?? '—') ?></td>
                                        <td class="small"><?= e($j['cible']) ?><?= $j['details'] !== null ? ' — ' . e($j['details']) : '' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
