<?php
/**
 * Bon de retrait d'un lot (intranet et extranet). Variables : $commande, $controle (dernier contrôle ou null).
 * Ne contient AUCUNE information de la fiche de fabrication (pièces, consignes) : le partenaire peut l'imprimer.
 * Couleurs du thème (bg-surface, text-fg…) : sombre à l'écran si choisi, blanc à l'impression.
 */
$remis = $commande['statut'] === 'remise';
?>
<div class="mb-8 flex items-start justify-between gap-6 border-b border-line pb-6">
    <div class="flex items-center gap-3">
        <?= logo('size-10') ?>
        <div>
            <div class="text-xl font-semibold tracking-tight text-fg"><?= e(APP_NAME) ?></div>
            <div class="text-xs text-muted">Atelier de fabrication de jeux de société</div>
        </div>
    </div>
    <div class="text-right">
        <h1 class="text-xs font-semibold uppercase tracking-widest text-muted">Bon de retrait</h1>
        <div class="mt-1 text-2xl font-bold tracking-tight text-fg"><?= e($commande['code_commande']) ?></div>
        <div class="text-xs text-muted">Imprimé le <?= e(date('d/m/Y à H:i')) ?></div>
    </div>
</div>

<div class="mb-8 grid grid-cols-2 gap-6 text-sm">
    <div>
        <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted">Partenaire</h2>
        <p class="leading-relaxed">
            <strong><?= e($commande['organisation']) ?></strong><br>
            <?= e($commande['partenaire_prenom'] . ' ' . $commande['partenaire_nom']) ?><br>
            <?= e($commande['partenaire_email']) ?>
            <?php if ($commande['partenaire_telephone'] !== null): ?><br><?= e($commande['partenaire_telephone']) ?><?php endif; ?>
        </p>
    </div>
    <div>
        <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted">Commande</h2>
        <p class="leading-relaxed">
            Demandée le <?= e(date_fr($commande['date_demande'])) ?><br>
            <?php if ($commande['date_validation'] !== null): ?>Confirmée le <?= e(date_fr($commande['date_validation'])) ?><br><?php endif; ?>
            <?php if ($remis): ?>
                <strong>Remise le <?= e(date_heure_fr($commande['date_remise'])) ?></strong>
            <?php else: ?>
                <strong class="text-emerald-700 dark:text-emerald-400">Prête à être retirée</strong>
            <?php endif; ?>
        </p>
    </div>
</div>

<table class="mb-6 w-full border-collapse overflow-hidden rounded-xl text-sm ring-1 ring-line">
    <thead class="bg-surface-2 text-left text-xs uppercase tracking-wide text-muted">
    <tr>
        <th scope="col" class="px-4 py-3">Jeu</th>
        <th scope="col" class="px-4 py-3 text-right">Boîtes demandées</th>
        <th scope="col" class="px-4 py-3 text-right">Boîtes remises</th>
    </tr>
    </thead>
    <tbody>
    <tr class="border-t border-line">
        <td class="px-4 py-3"><?= e($commande['modele_nom']) ?> <span class="text-xs text-muted">(<?= e($commande['code_modele']) ?>)</span></td>
        <td class="px-4 py-3 text-right tabular-nums"><?= e($commande['nb_boites_demandees']) ?></td>
        <td class="px-4 py-3 text-right text-lg font-bold tabular-nums"><?= e($commande['nb_boites_validees']) ?></td>
    </tr>
    </tbody>
</table>

<p class="mb-8 text-sm leading-relaxed">
    <?php if ($controle !== null && $controle['resultat'] === 'conforme'): ?>
        ✔ Lot <strong>contrôlé conforme</strong> le <?= e(date_fr($controle['date_controle'])) ?> :
        <?= e($controle['nb_boites_conformes']) ?> boîte(s) sur <?= e($controle['nb_boites_controlees']) ?> vérifiée(s), chaque boîte est complète.
    <?php else: ?>
        Contrôle : voir la fiche de la commande.
    <?php endif; ?>
    Le lot est remis en une seule fois.
</p>

<div class="grid grid-cols-2 gap-6 text-sm">
    <div class="zone-signature rounded-xl border border-dashed border-line p-4">
        <div class="text-xs text-muted">Remis par (accueil)</div>
        <?php if ($remis && $commande['remettant_nom'] !== null): ?><div class="mt-1 font-medium"><?= e($commande['remettant_nom']) ?></div><?php endif; ?>
        <div class="mt-6 text-xs text-muted">Date et signature</div>
    </div>
    <div class="zone-signature rounded-xl border border-dashed border-line p-4">
        <div class="text-xs text-muted">Reçu par (<?= e($commande['organisation']) ?>)</div>
        <div class="mt-6 text-xs text-muted">Nom, date et signature</div>
    </div>
</div>
