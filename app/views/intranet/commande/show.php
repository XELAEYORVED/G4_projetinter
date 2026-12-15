<?php
/**
 * Fiche d'une commande. Variables : $commande, $pieces, $controles,
 * $erreurs et $saisie (formulaire réaffiché après une erreur, code 422).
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

    <!-- Fiche de fabrication (interne) et bon de retrait (feature/fiche-fabrication) -->
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('fiche.show', ['id' => $commande['id_commande']])) ?>">Fiche de fabrication</a>
    <?php if (in_array($commande['statut'], ['controlee', 'remise'], true) && a_le_role(['ACC', 'RES', 'ADM'])): ?>
        <a class="btn btn-outline-success btn-sm" href="<?= e(url('bon.show', ['id' => $commande['id_commande']])) ?>">Bon de retrait</a>
    <?php endif; ?>

    <?php if (in_array($commande['statut'], CommandeModel::STATUTS_ANNULABLES, true) && a_le_role(['RES', 'ADM'])): ?>
        <!-- Annulation avec fenêtre de confirmation (formulaire POST + jeton CSRF) -->
        <button type="button" class="btn btn-outline-danger btn-sm ms-auto" data-bs-toggle="modal" data-bs-target="#modal-annuler">
            Annuler la commande
        </button>
        <div class="modal fade" id="modal-annuler" tabindex="-1" aria-labelledby="modal-annuler-titre" aria-hidden="true">
            <div class="modal-dialog">
                <form method="post" action="<?= e(url('commande.annuler', ['id' => $commande['id_commande']])) ?>" class="modal-content">
                    <?= csrf_champ() ?>
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-annuler-titre">Annuler <?= e($commande['code_commande']) ?> ?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    </div>
                    <div class="modal-body">
                        La commande de <?= e($commande['organisation']) ?> sera annulée définitivement.
                        <?php if ($estEngagee): ?>Les pièces réservées seront remises à disposition.<?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Retour</button>
                        <button type="submit" class="btn btn-danger">Confirmer l'annulation</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($erreurs['validation'])): ?>
    <!-- Hors du formulaire : visible même si la commande n'est plus « demandée » -->
    <div class="alert alert-danger" role="alert">
        <strong>La commande n'a pas été validée :</strong>
        <ul class="mb-0">
            <?php foreach ($erreurs['validation'] as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if ($commande['statut'] === 'demandee' && a_le_role(['RES', 'ADM'])): ?>
    <!-- Validation par la réserve (le contrôleur revérifie le rôle et le statut) -->
    <div class="card border-primary shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Valider la commande</h2>
            <p class="small text-secondary">
                Les pièces sont <strong>déjà réservées</strong> depuis la demande. Confirmez le nombre de boîtes :
                si vous en validez moins, les pièces en trop redeviennent disponibles.
            </p>

            <form method="post" action="<?= e(url('commande.valider', ['id' => $commande['id_commande']])) ?>"
                  class="row g-2 align-items-start" novalidate>
                <?= csrf_champ() ?>
                <div class="col-sm-5 col-md-4">
                    <label for="nb_boites_validees" class="form-label">Boîtes validées</label>
                    <input type="number" class="form-control<?= f_classe($erreurs, 'nb_boites_validees') ?>"
                           id="nb_boites_validees" name="nb_boites_validees" min="1"
                           max="<?= e($commande['nb_boites_demandees']) ?>" required
                           value="<?= e($saisie['nb_boites_validees'] ?? $commande['nb_boites_demandees']) ?>">
                    <?= f_erreur($erreurs, 'nb_boites_validees') ?>
                    <div class="form-text">sur <?= e($commande['nb_boites_demandees']) ?> demandée(s)</div>
                </div>
                <div class="col-sm-auto pt-sm-4 mt-sm-2">
                    <button type="submit" class="btn btn-inventaire">Valider la commande</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($commande['statut'] === 'validee' && a_le_role(['ATL', 'ADM'])): ?>
    <div class="card border-warning shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h5 mb-1">Préparation</h2>
                <p class="small text-secondary mb-0">Les pièces sont réservées : l'atelier peut assembler les <?= e($nbBoites) ?> boîte(s).</p>
            </div>
            <form method="post" action="<?= e(url('commande.preparer', ['id' => $commande['id_commande']])) ?>" class="m-0">
                <?= csrf_champ() ?>
                <button type="submit" class="btn btn-warning">Lancer la préparation</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($commande['statut'] === 'en_preparation' && a_le_role(['ATL', 'ADM'])): ?>
    <!-- Contrôle qualité du lot complet -->
    <div class="card border-info shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Contrôle qualité</h2>
            <p class="small text-secondary">
                Vérifiez les <?= e($nbBoites) ?> boîte(s). Le lot est <strong>conforme</strong> seulement si toutes les boîtes le sont ;
                sinon il reste en préparation pour être corrigé.
            </p>
            <form method="post" action="<?= e(url('commande.controler', ['id' => $commande['id_commande']])) ?>" class="row g-3" novalidate>
                <?= csrf_champ() ?>
                <div class="col-sm-5 col-md-4">
                    <label for="nb_boites_conformes" class="form-label">Boîtes conformes</label>
                    <input type="number" class="form-control<?= f_classe($erreurs, 'nb_boites_conformes') ?>"
                           id="nb_boites_conformes" name="nb_boites_conformes" min="0" max="<?= e($nbBoites) ?>" required
                           value="<?= e($saisie['nb_boites_conformes'] ?? $nbBoites) ?>">
                    <?= f_erreur($erreurs, 'nb_boites_conformes') ?>
                    <div class="form-text">sur <?= e($nbBoites) ?></div>
                </div>
                <div class="col-sm-7 col-md-8">
                    <label for="remarque" class="form-label">Remarque <span class="text-secondary small">(obligatoire si non conforme)</span></label>
                    <textarea class="form-control<?= f_classe($erreurs, 'remarque') ?>" id="remarque" name="remarque"
                              rows="2" maxlength="1000"><?= e($saisie['remarque'] ?? '') ?></textarea>
                    <?= f_erreur($erreurs, 'remarque') ?>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-info">Enregistrer le contrôle</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($commande['statut'] === 'controlee' && a_le_role(['ACC', 'ADM'])): ?>
    <div class="card border-success shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h2 class="h5 mb-1">Remise du lot</h2>
                <p class="small text-secondary mb-0">
                    Lot contrôlé conforme. À remettre à <strong><?= e($commande['organisation']) ?></strong> :
                    les pièces sortiront de la réserve.
                </p>
            </div>
            <form method="post" action="<?= e(url('commande.remettre', ['id' => $commande['id_commande']])) ?>" class="m-0">
                <?= csrf_champ() ?>
                <button type="submit" class="btn btn-success">Remettre le lot</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Informations générales -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Demande</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-5">Modèle</dt>
                    <dd class="col-sm-7"><a href="<?= e(url('modele.show', ['id' => $commande['id_modele']])) ?>"><?= e($commande['modele_nom']) ?></a> <span class="text-secondary">(<?= e($commande['code_modele']) ?>)</span></dd>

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
                            <th scope="col" class="text-end">Réservé pour<br>cette commande</th>
                            <th scope="col" class="text-end">En stock</th>
                            <th scope="col" class="text-end">Encore libre</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pieces as $p): ?>
                            <tr>
                                <td><?= e($p['libelle']) ?> <span class="text-secondary small"><?= e($p['code_element']) ?></span></td>
                                <td class="text-end"><?= e($p['unites_par_boite']) ?></td>
                                <td class="text-end fw-semibold">
                                    <?= $estEngagee && $p['quantite_engagee'] !== null ? e($p['quantite_engagee']) : '<span class="text-secondary">—</span>' ?>
                                </td>
                                <td class="text-end"><?= e($p['unites_en_reserve']) ?></td>
                                <td class="text-end"><?= e($p['disponible']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-secondary mt-2 mb-0">
                    <strong>En stock</strong> : ce qu'il y a physiquement dans la réserve.
                    <strong>Encore libre</strong> : en stock − tout ce qui est réservé par les commandes en cours
                    (de la demande jusqu'à la remise), celle-ci comprise.
                    <?php if (!$estEngagee): ?>Cette commande ne réserve plus de pièces (<?= e(mb_strtolower($libelleStatut)) ?>).<?php endif; ?>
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

<?php // Documents joints (feature/documents) : liste, envoi, visibilité ?>
<?php require VIEW_PATH . '/intranet/document/_commande.php'; ?>
