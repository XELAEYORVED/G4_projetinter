<?php
/**
 * Journal des actions (ADM). Variables : $lignes, $tronque, $actions, $employes,
 * $saisie, $erreurs (filtres invalides, code 422), $filtre (au moins un filtre appliqué).
 *
 * Tout ce qui vient du journal (cible, détails…) peut contenir une saisie d'utilisateur :
 * chaque valeur passe par e().
 */
?>
<h1 class="h3 mb-3">Journal des actions</h1>

<!-- Filtres (GET) -->
<form method="get" action="index.php" class="card border-0 shadow-sm mb-3" novalidate>
    <div class="card-body row g-3 align-items-end">
        <input type="hidden" name="route" value="journal.index">

        <div class="col-md-3">
            <label for="action" class="form-label">Action</label>
            <select class="form-select<?= f_classe($erreurs, 'action') ?>" id="action" name="action">
                <option value="">Toutes</option>
                <?php foreach ($actions as $a): ?>
                    <option value="<?= e($a) ?>"<?= f_selected($saisie['action'] === $a) ?>><?= e($a) ?></option>
                <?php endforeach; ?>
            </select>
            <?= f_erreur($erreurs, 'action') ?>
        </div>

        <div class="col-md-3">
            <label for="id_employe" class="form-label">Employé</label>
            <select class="form-select<?= f_classe($erreurs, 'id_employe') ?>" id="id_employe" name="id_employe">
                <option value="">Tous</option>
                <?php foreach ($employes as $emp): ?>
                    <option value="<?= e($emp['id_employe']) ?>"<?= f_selected($saisie['id_employe'] === (string) $emp['id_employe']) ?>>
                        <?= e($emp['nom'] . ' ' . $emp['prenom']) ?> (<?= e($emp['identifiant']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?= f_erreur($erreurs, 'id_employe') ?>
        </div>

        <div class="col-sm-6 col-md-2">
            <label for="date_debut" class="form-label">Du</label>
            <input type="date" class="form-control<?= f_classe($erreurs, 'date_debut') ?>" id="date_debut" name="date_debut"
                   value="<?= f_valeur($saisie, 'date_debut') ?>">
            <?= f_erreur($erreurs, 'date_debut') ?>
        </div>

        <div class="col-sm-6 col-md-2">
            <label for="date_fin" class="form-label">Au</label>
            <input type="date" class="form-control<?= f_classe($erreurs, 'date_fin') ?>" id="date_fin" name="date_fin"
                   value="<?= f_valeur($saisie, 'date_fin') ?>">
            <?= f_erreur($erreurs, 'date_fin') ?>
        </div>

        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-inventaire">Filtrer</button>
            <?php if ($filtre || $erreurs !== []): ?>
                <a class="btn btn-outline-secondary" href="<?= e(url('journal.index')) ?>">Effacer</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php if ($lignes === []): ?>
    <p class="text-secondary">Aucune action<?= $filtre ? ' pour ces filtres' : '' ?>.</p>
<?php else: ?>
    <p class="small text-secondary mb-2">
        <?= $tronque
            ? 'Les ' . e(count($lignes)) . ' actions les plus récentes sont affichées : affinez les filtres pour voir les plus anciennes.'
            : e(count($lignes)) . ' action(s), de la plus récente à la plus ancienne.' ?>
    </p>
    <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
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
                <tr<?= str_contains($l['action'], 'ECHEC') ? ' class="table-danger"' : '' ?>>
                    <td class="text-nowrap"><?= e(date_heure_fr($l['date_action'])) ?></td>
                    <td><code><?= e($l['action']) ?></code></td>
                    <td class="text-break"><?= e($l['cible']) ?></td>
                    <td>
                        <?php if ($l['employe_nom'] !== null): ?>
                            <?= e($l['employe_nom']) ?>
                        <?php elseif ($l['partenaire_nom'] !== null): ?>
                            <?= e($l['partenaire_nom']) ?> <span class="badge text-bg-light">partenaire</span>
                        <?php else: ?>
                            <span class="text-secondary">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap small"><?= e($l['adresse_ip']) ?></td>
                    <td class="small text-break"><?= $l['details'] === null ? '' : e($l['details']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
