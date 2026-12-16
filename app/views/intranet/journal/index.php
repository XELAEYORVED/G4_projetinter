<?php
/**
 * Journal des actions (ADM). Variables : $lignes, $tronque, $actions, $employes,
 * $saisie, $erreurs (filtres invalides, code 422), $filtre (au moins un filtre appliqué).
 *
 * Tout ce qui vient du journal (cible, détails…) peut contenir une saisie d'utilisateur :
 * chaque valeur passe par e().
 */
?>
<div class="page-header anim-entree">
    <div>
        <h1 class="page-title">Journal des actions</h1>
        <p class="page-sub">Traçabilité des opérations de l'intranet et de l'extranet.</p>
    </div>
</div>

<!-- Filtres (GET) -->
<form method="get" action="index.php" class="card anim-entree mb-6" style="--i:1" novalidate>
    <div class="card-body grid items-end gap-4 md:grid-cols-12">
        <input type="hidden" name="route" value="journal.index">

        <div class="md:col-span-3">
            <label for="action" class="label">Action</label>
            <select class="input<?= f_classe($erreurs, 'action') ?>" id="action" name="action">
                <option value="">Toutes</option>
                <?php foreach ($actions as $a): ?>
                    <option value="<?= e($a) ?>"<?= f_selected($saisie['action'] === $a) ?>><?= e($a) ?></option>
                <?php endforeach; ?>
            </select>
            <?= f_erreur($erreurs, 'action') ?>
        </div>

        <div class="md:col-span-3">
            <label for="id_employe" class="label">Employé</label>
            <select class="input<?= f_classe($erreurs, 'id_employe') ?>" id="id_employe" name="id_employe">
                <option value="">Tous</option>
                <?php foreach ($employes as $emp): ?>
                    <option value="<?= e($emp['id_employe']) ?>"<?= f_selected($saisie['id_employe'] === (string) $emp['id_employe']) ?>>
                        <?= e($emp['nom'] . ' ' . $emp['prenom']) ?> (<?= e($emp['identifiant']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?= f_erreur($erreurs, 'id_employe') ?>
        </div>

        <div class="md:col-span-2">
            <label for="date_debut" class="label">Du</label>
            <input type="date" class="input<?= f_classe($erreurs, 'date_debut') ?>" id="date_debut" name="date_debut"
                   value="<?= f_valeur($saisie, 'date_debut') ?>">
            <?= f_erreur($erreurs, 'date_debut') ?>
        </div>

        <div class="md:col-span-2">
            <label for="date_fin" class="label">Au</label>
            <input type="date" class="input<?= f_classe($erreurs, 'date_fin') ?>" id="date_fin" name="date_fin"
                   value="<?= f_valeur($saisie, 'date_fin') ?>">
            <?= f_erreur($erreurs, 'date_fin') ?>
        </div>

        <div class="flex gap-2 md:col-span-2">
            <button type="submit" class="btn btn-primary flex-1"><?= icone('filtre') ?>Filtrer</button>
            <?php if ($filtre || $erreurs !== []): ?>
                <a class="btn btn-ghost btn-icon" href="<?= e(url('journal.index')) ?>" aria-label="Effacer les filtres" title="Effacer les filtres"><?= icone('fermer') ?></a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if ($lignes === []): ?>
    <div class="card anim-entree" style="--i:2">
        <div class="empty"><?= icone('vide') ?><p>Aucune action<?= $filtre ? ' pour ces filtres' : '' ?>.</p></div>
    </div>
<?php else: ?>
    <p class="anim-entree mb-3 text-xs text-muted" style="--i:2">
        <?= $tronque
            ? 'Les ' . e(count($lignes)) . ' actions les plus récentes sont affichées : affinez les filtres pour voir les plus anciennes.'
            : e(count($lignes)) . ' action(s), de la plus récente à la plus ancienne.' ?>
    </p>
    <div class="table-wrap anim-entree" style="--i:3">
        <table class="table table-hover table-compact anim-lignes">
            <thead>
            <tr>
                <th scope="col">Date</th>
                <th scope="col">Action</th>
                <th scope="col">Cible</th>
                <th scope="col">Auteur</th>
                <th scope="col">Adresse IP</th>
                <th scope="col">Détails</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($lignes as $l): ?>
                <tr<?= str_contains($l['action'], 'ECHEC') ? ' class="row-danger"' : '' ?>>
                    <td class="whitespace-nowrap text-xs text-muted"><?= e(date_heure_fr($l['date_action'])) ?></td>
                    <td><code><?= e($l['action']) ?></code></td>
                    <td class="break-all"><?= e($l['cible']) ?></td>
                    <td class="whitespace-nowrap">
                        <?php if ($l['employe_nom'] !== null): ?>
                            <?= e($l['employe_nom']) ?>
                        <?php elseif ($l['partenaire_nom'] !== null): ?>
                            <?= e($l['partenaire_nom']) ?> <span class="badge badge-light badge-plain">partenaire</span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs text-muted"><?= e($l['adresse_ip']) ?></td>
                    <td class="break-all text-xs text-muted"><?= $l['details'] === null ? '' : e($l['details']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
