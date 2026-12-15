<?php
/**
 * Bon de retrait d'un lot (intranet et extranet). Variables : $commande, $controle (dernier contrôle ou null).
 * Ne contient AUCUNE information de la fiche de fabrication (pièces, consignes) : le partenaire peut l'imprimer.
 */
$remis = $commande['statut'] === 'remise';
?>
<div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
    <div>
        <div class="logo-texte fs-3"><?= e(APP_NAME) ?></div>
        <div class="small text-secondary">Atelier de fabrication de jeux de société</div>
    </div>
    <div class="text-end">
        <h1 class="h4 mb-1">Bon de retrait</h1>
        <div class="fs-5 fw-bold"><?= e($commande['code_commande']) ?></div>
        <div class="small text-secondary">Imprimé le <?= e(date('d/m/Y à H:i')) ?></div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-6">
        <h2 class="h6 text-uppercase text-secondary">Partenaire</h2>
        <p class="mb-0">
            <strong><?= e($commande['organisation']) ?></strong><br>
            <?= e($commande['partenaire_prenom'] . ' ' . $commande['partenaire_nom']) ?><br>
            <?= e($commande['partenaire_email']) ?>
            <?php if ($commande['partenaire_telephone'] !== null): ?><br><?= e($commande['partenaire_telephone']) ?><?php endif; ?>
        </p>
    </div>
    <div class="col-6">
        <h2 class="h6 text-uppercase text-secondary">Commande</h2>
        <p class="mb-0">
            Demandée le <?= e(date_fr($commande['date_demande'])) ?><br>
            <?php if ($commande['date_validation'] !== null): ?>Confirmée le <?= e(date_fr($commande['date_validation'])) ?><br><?php endif; ?>
            <?php if ($remis): ?>
                <strong>Remise le <?= e(date_heure_fr($commande['date_remise'])) ?></strong>
            <?php else: ?>
                <strong>Prête à être retirée</strong>
            <?php endif; ?>
        </p>
    </div>
</div>

<table class="table table-bordered align-middle mb-4">
    <thead class="table-light">
    <tr>
        <th scope="col">Jeu</th>
        <th scope="col" class="text-end">Boîtes demandées</th>
        <th scope="col" class="text-end">Boîtes remises</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td><?= e($commande['modele_nom']) ?> <span class="text-secondary small">(<?= e($commande['code_modele']) ?>)</span></td>
        <td class="text-end"><?= e($commande['nb_boites_demandees']) ?></td>
        <td class="text-end fs-5 fw-bold"><?= e($commande['nb_boites_validees']) ?></td>
    </tr>
    </tbody>
</table>

<p class="mb-4">
    <?php if ($controle !== null && $controle['resultat'] === 'conforme'): ?>
        ✔ Lot <strong>contrôlé conforme</strong> le <?= e(date_fr($controle['date_controle'])) ?> :
        <?= e($controle['nb_boites_conformes']) ?> boîte(s) sur <?= e($controle['nb_boites_controlees']) ?> vérifiée(s), chaque boîte est complète.
    <?php else: ?>
        Contrôle : voir la fiche de la commande.
    <?php endif; ?>
    Le lot est remis en une seule fois.
</p>

<div class="row g-4">
    <div class="col-6">
        <div class="border rounded p-3 zone-signature">
            <div class="small text-secondary">Remis par (accueil)</div>
            <?php if ($remis && $commande['remettant_nom'] !== null): ?><div><?= e($commande['remettant_nom']) ?></div><?php endif; ?>
            <div class="small text-secondary mt-4">Date et signature</div>
        </div>
    </div>
    <div class="col-6">
        <div class="border rounded p-3 zone-signature">
            <div class="small text-secondary">Reçu par (<?= e($commande['organisation']) ?>)</div>
            <div class="small text-secondary mt-4">Nom, date et signature</div>
        </div>
    </div>
</div>
