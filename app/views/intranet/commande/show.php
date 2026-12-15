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

<div class="page-header anim-entree">
    <h1 class="page-title"><?= e($commande['code_commande']) ?></h1>
    <span class="badge badge-lg badge-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span>

    <div class="flex flex-wrap gap-2 sm:ml-auto">
        <!-- Fiche de fabrication (interne) et bon de retrait (feature/fiche-fabrication) -->
        <a class="btn btn-secondary btn-sm" href="<?= e(url('fiche.show', ['id' => $commande['id_commande']])) ?>"><?= icone('fichier') ?>Fiche de fabrication</a>
        <?php if (in_array($commande['statut'], ['controlee', 'remise'], true) && a_le_role(['ACC', 'RES', 'ADM'])): ?>
            <a class="btn btn-success-outline btn-sm" href="<?= e(url('bon.show', ['id' => $commande['id_commande']])) ?>"><?= icone('imprimer') ?>Bon de retrait</a>
        <?php endif; ?>

        <?php if (in_array($commande['statut'], CommandeModel::STATUTS_ANNULABLES, true) && a_le_role(['RES', 'ADM'])): ?>
            <!-- Annulation avec fenêtre de confirmation (formulaire POST + jeton CSRF) -->
            <button type="button" class="btn btn-danger-outline btn-sm" data-dialog-open="modal-annuler">
                <?= icone('erreur') ?>Annuler la commande
            </button>
            <dialog class="dialog" id="modal-annuler" aria-labelledby="modal-annuler-titre">
                <form method="post" action="<?= e(url('commande.annuler', ['id' => $commande['id_commande']])) ?>">
                    <?= csrf_champ() ?>
                    <div class="dialog-body">
                        <span class="mb-4 grid size-11 place-items-center rounded-full bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400"><?= icone('alerte', 'size-5') ?></span>
                        <h2 class="dialog-title" id="modal-annuler-titre">Annuler <?= e($commande['code_commande']) ?> ?</h2>
                        <p class="text-sm text-muted">
                            La commande de <?= e($commande['organisation']) ?> sera annulée définitivement.
                            <?php if ($estEngagee): ?>Les pièces réservées seront remises à disposition.<?php endif; ?>
                        </p>
                    </div>
                    <div class="dialog-footer">
                        <button type="button" class="btn btn-secondary" data-dialog-close>Retour</button>
                        <button type="submit" class="btn btn-danger">Confirmer l'annulation</button>
                    </div>
                </form>
            </dialog>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($erreurs['validation'])): ?>
    <!-- Hors du formulaire : visible même si la commande n'est plus « demandée » -->
    <div class="alert alert-danger anim-entree mb-6" role="alert">
        <?= icone('erreur') ?>
        <div>
            <strong>La commande n'a pas été validée :</strong>
            <ul class="mt-1 list-disc pl-5">
                <?php foreach ($erreurs['validation'] as $message): ?>
                    <li><?= e($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<?php if ($commande['statut'] === 'demandee' && a_le_role(['RES', 'ADM'])): ?>
    <!-- Validation par la réserve (le contrôleur revérifie le rôle et le statut) -->
    <section class="card card-accent anim-entree mb-6 border-l-zinc-900 dark:border-l-zinc-300" style="--i:1">
        <div class="card-body">
            <h2 class="section-title mb-1">Valider la commande</h2>
            <p class="mb-4 text-sm text-muted">
                Les pièces sont <strong class="text-fg">déjà réservées</strong> depuis la demande. Confirmez le nombre de boîtes :
                si vous en validez moins, les pièces en trop redeviennent disponibles.
            </p>

            <form method="post" action="<?= e(url('commande.valider', ['id' => $commande['id_commande']])) ?>"
                  class="flex flex-wrap items-start gap-3" novalidate>
                <?= csrf_champ() ?>
                <div class="w-full sm:w-56">
                    <label for="nb_boites_validees" class="label">Boîtes validées</label>
                    <input type="number" class="input<?= f_classe($erreurs, 'nb_boites_validees') ?>"
                           id="nb_boites_validees" name="nb_boites_validees" min="1"
                           max="<?= e($commande['nb_boites_demandees']) ?>" required
                           value="<?= e($saisie['nb_boites_validees'] ?? $commande['nb_boites_demandees']) ?>">
                    <?= f_erreur($erreurs, 'nb_boites_validees') ?>
                    <p class="help">sur <?= e($commande['nb_boites_demandees']) ?> demandée(s)</p>
                </div>
                <button type="submit" class="btn btn-primary sm:mt-7"><?= icone('coche') ?>Valider la commande</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<?php if ($commande['statut'] === 'validee' && a_le_role(['ATL', 'ADM'])): ?>
    <section class="card card-accent anim-entree mb-6 border-l-amber-500" style="--i:1">
        <div class="card-body flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="section-title mb-1">Préparation</h2>
                <p class="text-sm text-muted">Les pièces sont réservées : l'atelier peut assembler les <?= e($nbBoites) ?> boîte(s).</p>
            </div>
            <form method="post" action="<?= e(url('commande.preparer', ['id' => $commande['id_commande']])) ?>" class="m-0">
                <?= csrf_champ() ?>
                <button type="submit" class="btn btn-warning"><?= icone('boite') ?>Lancer la préparation</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<?php if ($commande['statut'] === 'en_preparation' && a_le_role(['ATL', 'ADM'])): ?>
    <!-- Contrôle qualité du lot complet -->
    <section class="card card-accent anim-entree mb-6 border-l-cyan-500" style="--i:1">
        <div class="card-body">
            <h2 class="section-title mb-1">Contrôle qualité</h2>
            <p class="mb-4 text-sm text-muted">
                Vérifiez les <?= e($nbBoites) ?> boîte(s). Le lot est <strong class="text-fg">conforme</strong> seulement si toutes les boîtes le sont ;
                sinon il reste en préparation pour être corrigé.
            </p>
            <form method="post" action="<?= e(url('commande.controler', ['id' => $commande['id_commande']])) ?>" class="grid gap-4 sm:grid-cols-12" novalidate>
                <?= csrf_champ() ?>
                <div class="sm:col-span-4">
                    <label for="nb_boites_conformes" class="label">Boîtes conformes</label>
                    <input type="number" class="input<?= f_classe($erreurs, 'nb_boites_conformes') ?>"
                           id="nb_boites_conformes" name="nb_boites_conformes" min="0" max="<?= e($nbBoites) ?>" required
                           value="<?= e($saisie['nb_boites_conformes'] ?? $nbBoites) ?>">
                    <?= f_erreur($erreurs, 'nb_boites_conformes') ?>
                    <p class="help">sur <?= e($nbBoites) ?></p>
                </div>
                <div class="sm:col-span-8">
                    <label for="remarque" class="label">Remarque <span class="font-normal text-muted">(obligatoire si non conforme)</span></label>
                    <textarea class="input<?= f_classe($erreurs, 'remarque') ?>" id="remarque" name="remarque"
                              rows="2" maxlength="1000"><?= e($saisie['remarque'] ?? '') ?></textarea>
                    <?= f_erreur($erreurs, 'remarque') ?>
                </div>
                <div class="sm:col-span-12">
                    <button type="submit" class="btn btn-info"><?= icone('coche') ?>Enregistrer le contrôle</button>
                </div>
            </form>
        </div>
    </section>
<?php endif; ?>

<?php if ($commande['statut'] === 'controlee' && a_le_role(['ACC', 'ADM'])): ?>
    <section class="card card-accent anim-entree mb-6 border-l-emerald-500" style="--i:1">
        <div class="card-body flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="section-title mb-1">Remise du lot</h2>
                <p class="text-sm text-muted">
                    Lot contrôlé conforme. À remettre à <strong class="text-fg"><?= e($commande['organisation']) ?></strong> :
                    les pièces sortiront de la réserve.
                </p>
            </div>
            <form method="post" action="<?= e(url('commande.remettre', ['id' => $commande['id_commande']])) ?>" class="m-0">
                <?= csrf_champ() ?>
                <button type="submit" class="btn btn-success"><?= icone('succes') ?>Remettre le lot</button>
            </form>
        </div>
    </section>
<?php endif; ?>

<div class="grid gap-6 lg:grid-cols-12">
    <!-- Informations générales -->
    <section class="card anim-entree lg:col-span-5" style="--i:2">
        <div class="card-body">
            <h2 class="section-title">Demande</h2>
            <dl class="dl-grid">
                <dt>Modèle</dt>
                <dd><a href="<?= e(url('modele.show', ['id' => $commande['id_modele']])) ?>"><?= e($commande['modele_nom']) ?></a> <span class="font-normal text-muted">(<?= e($commande['code_modele']) ?>)</span></dd>

                <dt>Boîtes demandées</dt>
                <dd class="tabular-nums"><?= e($commande['nb_boites_demandees']) ?></dd>

                <dt>Boîtes validées</dt>
                <dd class="tabular-nums"><?= $commande['nb_boites_validees'] === null ? '<span class="text-muted">—</span>' : e($commande['nb_boites_validees']) ?></dd>

                <dt>Demandée le</dt>
                <dd><?= e(date_heure_fr($commande['date_demande'])) ?></dd>

                <?php if ($commande['date_validation'] !== null): ?>
                    <dt>Validée le</dt>
                    <dd><?= e(date_heure_fr($commande['date_validation'])) ?> <span class="font-normal text-muted">par <?= e($commande['validateur_nom']) ?></span></dd>
                <?php endif; ?>

                <?php if ($commande['date_remise'] !== null): ?>
                    <dt>Remise le</dt>
                    <dd><?= e(date_heure_fr($commande['date_remise'])) ?> <span class="font-normal text-muted">par <?= e($commande['remettant_nom']) ?></span></dd>
                <?php endif; ?>
            </dl>

            <h2 class="section-title mt-6 border-t border-line pt-6">Partenaire</h2>
            <div class="flex items-start gap-3 text-sm">
                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-surface-2 text-muted"><?= icone('utilisateur', 'size-5') ?></span>
                <p class="leading-relaxed">
                    <strong><?= e($commande['organisation']) ?></strong><br>
                    <?= e($commande['partenaire_prenom'] . ' ' . $commande['partenaire_nom']) ?><br>
                    <a href="mailto:<?= e($commande['partenaire_email']) ?>"><?= e($commande['partenaire_email']) ?></a>
                    <?php if ($commande['partenaire_telephone'] !== null): ?>
                        <br><span class="text-muted"><?= e($commande['partenaire_telephone']) ?></span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </section>

    <!-- Pièces nécessaires -->
    <section class="card anim-entree lg:col-span-7" style="--i:3">
        <div class="card-body">
            <h2 class="section-title">Pièces pour <?= e($nbBoites) ?> boîte<?= $nbBoites > 1 ? 's' : '' ?></h2>
            <div class="overflow-x-auto">
                <table class="table table-compact">
                    <thead>
                    <tr>
                        <th scope="col">Élément</th>
                        <th scope="col" class="text-right">Par boîte</th>
                        <th scope="col" class="text-right">Réservé</th>
                        <th scope="col" class="text-right">En stock</th>
                        <th scope="col" class="text-right">Encore libre</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pieces as $p): ?>
                        <tr>
                            <td><span class="piece"><?= tuile_piece($p['libelle']) ?><span><?= e($p['libelle']) ?> <span class="text-xs text-muted"><?= e($p['code_element']) ?></span></span></span></td>
                            <td class="text-right tabular-nums"><?= e($p['unites_par_boite']) ?></td>
                            <td class="text-right font-semibold tabular-nums">
                                <?= $estEngagee && $p['quantite_engagee'] !== null ? e($p['quantite_engagee']) : '<span class="text-muted">—</span>' ?>
                            </td>
                            <td class="text-right tabular-nums"><?= e($p['unites_en_reserve']) ?></td>
                            <td class="text-right tabular-nums<?= $p['disponible'] < 0 ? ' text-rose-600 dark:text-rose-400' : '' ?>"><?= e($p['disponible']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-xs leading-relaxed text-muted">
                <strong class="text-fg">Réservé</strong> : pour cette commande.
                <strong class="text-fg">En stock</strong> : ce qu'il y a physiquement dans la réserve.
                <strong class="text-fg">Encore libre</strong> : en stock − tout ce qui est réservé par les commandes en cours
                (de la demande jusqu'à la remise), celle-ci comprise.
                <?php if (!$estEngagee): ?>Cette commande ne réserve plus de pièces (<?= e(mb_strtolower($libelleStatut)) ?>).<?php endif; ?>
            </p>
        </div>
    </section>
</div>

<!-- Contrôles qualité -->
<section class="card anim-entree mt-6" style="--i:4">
    <div class="card-body">
        <h2 class="section-title">Contrôles qualité</h2>
        <?php if ($controles === []): ?>
            <p class="text-sm text-muted">Aucun contrôle pour l'instant.</p>
        <?php else: ?>
            <ol class="relative space-y-5 border-l border-line pl-6">
                <?php foreach ($controles as $k): ?>
                    <?php $conforme = $k['resultat'] === 'conforme'; ?>
                    <li class="relative text-sm">
                        <span class="absolute top-1 -left-[29px] size-2.5 rounded-full ring-4 ring-surface <?= $conforme ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge badge-<?= $conforme ? 'success' : 'danger' ?>"><?= $conforme ? 'Conforme' : 'Non conforme' ?></span>
                            <span class="font-medium"><?= e($k['nb_boites_conformes']) ?> / <?= e($k['nb_boites_controlees']) ?> boîtes conformes</span>
                        </div>
                        <p class="mt-1 text-xs text-muted"><?= e(date_heure_fr($k['date_controle'])) ?> · <?= e($k['controleur_nom']) ?></p>
                        <?php if ($k['remarque'] !== null): ?>
                            <p class="mt-2 rounded-xl bg-surface-2 px-3 py-2 text-muted"><?= e($k['remarque']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </div>
</section>

<?php // Documents joints (feature/documents) : liste, envoi, visibilité ?>
<?php require VIEW_PATH . '/intranet/document/_commande.php'; ?>
