<?php
/**
 * Tableau de bord. Variables : $employe.
 */
?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1">Tableau de bord</h1>
        <p class="text-secondary mb-0">
            <?= e($employe['prenom'] . ' ' . $employe['nom']) ?> · <?= e($employe['departement_libelle']) ?>
        </p>
    </div>
    <p class="text-secondary mb-0"><?= e(date('d/m/Y')) ?> · <?= e(date('H:i')) ?></p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h5">Bienvenue sur l'intranet de L'Inventaire</h2>
        <p class="mb-2">
            Vous êtes connecté avec le rôle <strong><?= e($employe['role_libelle']) ?></strong>
            (<?= e($employe['role_code']) ?>).
        </p>
        <p class="text-secondary small mb-0">
            Les modules Commandes, Modèles de boîte et Stock des éléments apparaîtront ici au fur et à mesure.
        </p>
    </div>
</div>
