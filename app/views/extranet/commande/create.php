<?php
/** Demande d'une série (extranet). Variables : $modeles, $erreurs, $saisie, $max. */
?>
<?= fil_ariane([['Mes commandes', url('commande.index')], ['Demander une série', null]]) ?>
<h1 class="h3 mb-3">Demander une série</h1>

<div class="row">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form method="post" action="<?= e(url('commande.store')) ?>" novalidate>
                    <?= csrf_champ() ?>

                    <div class="mb-3">
                        <label for="id_modele" class="form-label">Jeu</label>
                        <select class="form-select<?= f_classe($erreurs, 'id_modele') ?>" id="id_modele" name="id_modele" required>
                            <option value="">— Choisir un jeu —</option>
                            <?php foreach ($modeles as $m): ?>
                                <option value="<?= e($m['id_modele']) ?>"<?= f_selected(($saisie['id_modele'] ?? '') === (string) $m['id_modele']) ?>
                                    <?= $m['boites_possibles'] === 0 ? 'disabled' : '' ?>>
                                    <?= e($m['nom']) ?> — <?= $m['boites_possibles'] === 0 ? 'indisponible' : 'jusqu\'à ' . e($m['boites_possibles']) . ' boîtes' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= f_erreur($erreurs, 'id_modele') ?>
                        <div class="form-text">Le nombre de boîtes possibles dépend du stock actuel de l'atelier.</div>
                    </div>

                    <div class="mb-4">
                        <label for="nb_boites_demandees" class="form-label">Nombre de boîtes</label>
                        <input type="number" class="form-control<?= f_classe($erreurs, 'nb_boites_demandees') ?>"
                               id="nb_boites_demandees" name="nb_boites_demandees" min="1" max="<?= e($max) ?>" required
                               value="<?= f_valeur($saisie, 'nb_boites_demandees') ?>">
                        <?= f_erreur($erreurs, 'nb_boites_demandees') ?>
                    </div>

                    <button type="submit" class="btn btn-inventaire">Envoyer la demande</button>
                    <a class="btn btn-link" href="<?= e(url('commande.index')) ?>">Annuler</a>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5 mt-3 mt-lg-0">
        <div class="alert alert-info mb-0">
            <strong>Comment ça se passe ?</strong>
            <ol class="mb-0 mt-2 ps-3">
                <li>Les pièces sont réservées dès votre demande.</li>
                <li>L'atelier confirme le nombre de boîtes.</li>
                <li>Les boîtes sont assemblées puis contrôlées.</li>
                <li>Vous venez chercher le lot complet à l'accueil.</li>
            </ol>
        </div>
    </div>
</div>
