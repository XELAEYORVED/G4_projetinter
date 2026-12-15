<?php
/** Demande d'une série (extranet). Variables : $modeles, $erreurs, $saisie, $max. */
?>
<?= fil_ariane([['Mes commandes', url('commande.index')], ['Demander une série', null]]) ?>
<div class="page-header anim-entree">
    <div>
        <h1 class="page-title">Demander une série</h1>
        <p class="page-sub">Les pièces sont réservées dès l'envoi de la demande.</p>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-12">
    <div class="card anim-entree lg:col-span-7" style="--i:1">
        <div class="card-body">
            <form method="post" action="<?= e(url('commande.store')) ?>" class="space-y-5" novalidate>
                <?= csrf_champ() ?>

                <div>
                    <label for="id_modele" class="label">Jeu</label>
                    <select class="input<?= f_classe($erreurs, 'id_modele') ?>" id="id_modele" name="id_modele" required>
                        <option value="">— Choisir un jeu —</option>
                        <?php foreach ($modeles as $m): ?>
                            <option value="<?= e($m['id_modele']) ?>"<?= f_selected(($saisie['id_modele'] ?? '') === (string) $m['id_modele']) ?>
                                <?= $m['boites_possibles'] === 0 ? 'disabled' : '' ?>>
                                <?= e($m['nom']) ?> — <?= $m['boites_possibles'] === 0 ? 'indisponible' : 'jusqu\'à ' . e($m['boites_possibles']) . ' boîtes' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= f_erreur($erreurs, 'id_modele') ?>
                    <p class="help">Le nombre de boîtes possibles dépend du stock actuel de l'atelier.</p>
                </div>

                <div>
                    <label for="nb_boites_demandees" class="label">Nombre de boîtes</label>
                    <input type="number" class="input<?= f_classe($erreurs, 'nb_boites_demandees') ?>"
                           id="nb_boites_demandees" name="nb_boites_demandees" min="1" max="<?= e($max) ?>" required
                           value="<?= f_valeur($saisie, 'nb_boites_demandees') ?>">
                    <?= f_erreur($erreurs, 'nb_boites_demandees') ?>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <button type="submit" class="btn btn-primary">Envoyer la demande<?= icone('fleche') ?></button>
                    <a class="btn btn-ghost" href="<?= e(url('commande.index')) ?>">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <aside class="card anim-entree lg:col-span-5" style="--i:2">
        <div class="card-body">
            <h2 class="section-title">Comment ça se passe ?</h2>
            <ol class="space-y-4">
                <?php foreach ([
                    'Les pièces sont réservées dès votre demande.',
                    'L\'atelier confirme le nombre de boîtes.',
                    'Les boîtes sont assemblées puis contrôlées.',
                    'Vous venez chercher le lot complet à l\'accueil.',
                ] as $i => $etape): ?>
                    <li class="flex gap-3 text-sm">
                        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700 dark:bg-brand-950 dark:text-brand-300"><?= $i + 1 ?></span>
                        <span class="pt-0.5 text-muted"><?= e($etape) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </aside>
</div>
