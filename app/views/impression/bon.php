<?php
/**
 * Bon de retrait d'un lot (intranet et extranet). Variables : $commande, $controle (dernier contrôle ou null).
 * Ne contient AUCUNE information de la fiche de fabrication (pièces, consignes) : le partenaire peut l'imprimer.
 * Page toujours blanche (gabarit impression) : couleurs fixes, pas de variante sombre.
 */
$remis = $commande['statut'] === 'remise';
?>
<div class="mb-8 flex items-start justify-between gap-6 border-b border-zinc-200 pb-6">
    <div class="flex items-center gap-3">
        <span class="logo-mark print:shadow-none"><?= icone('boite') ?></span>
        <div>
            <div class="text-xl font-semibold tracking-tight text-brand-800"><?= e(APP_NAME) ?></div>
            <div class="text-xs text-zinc-500">Atelier de fabrication de jeux de société</div>
        </div>
    </div>
    <div class="text-right">
        <h1 class="text-xs font-semibold uppercase tracking-widest text-zinc-500">Bon de retrait</h1>
        <div class="mt-1 text-2xl font-bold tracking-tight text-zinc-900"><?= e($commande['code_commande']) ?></div>
        <div class="text-xs text-zinc-500">Imprimé le <?= e(date('d/m/Y à H:i')) ?></div>
    </div>
</div>

<div class="mb-8 grid grid-cols-2 gap-6 text-sm">
    <div>
        <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Partenaire</h2>
        <p class="leading-relaxed">
            <strong><?= e($commande['organisation']) ?></strong><br>
            <?= e($commande['partenaire_prenom'] . ' ' . $commande['partenaire_nom']) ?><br>
            <?= e($commande['partenaire_email']) ?>
            <?php if ($commande['partenaire_telephone'] !== null): ?><br><?= e($commande['partenaire_telephone']) ?><?php endif; ?>
        </p>
    </div>
    <div>
        <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-500">Commande</h2>
        <p class="leading-relaxed">
            Demandée le <?= e(date_fr($commande['date_demande'])) ?><br>
            <?php if ($commande['date_validation'] !== null): ?>Confirmée le <?= e(date_fr($commande['date_validation'])) ?><br><?php endif; ?>
            <?php if ($remis): ?>
                <strong>Remise le <?= e(date_heure_fr($commande['date_remise'])) ?></strong>
            <?php else: ?>
                <strong class="text-emerald-700">Prête à être retirée</strong>
            <?php endif; ?>
        </p>
    </div>
</div>

<table class="mb-6 w-full border-collapse overflow-hidden rounded-xl text-sm ring-1 ring-zinc-200">
    <thead class="bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-500">
    <tr>
        <th scope="col" class="px-4 py-3">Jeu</th>
        <th scope="col" class="px-4 py-3 text-right">Boîtes demandées</th>
        <th scope="col" class="px-4 py-3 text-right">Boîtes remises</th>
    </tr>
    </thead>
    <tbody>
    <tr class="border-t border-zinc-200">
        <td class="px-4 py-3"><?= e($commande['modele_nom']) ?> <span class="text-xs text-zinc-500">(<?= e($commande['code_modele']) ?>)</span></td>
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
    <div class="zone-signature rounded-xl border border-dashed border-zinc-300 p-4">
        <div class="text-xs text-zinc-500">Remis par (accueil)</div>
        <?php if ($remis && $commande['remettant_nom'] !== null): ?><div class="mt-1 font-medium"><?= e($commande['remettant_nom']) ?></div><?php endif; ?>
        <div class="mt-6 text-xs text-zinc-500">Date et signature</div>
    </div>
    <div class="zone-signature rounded-xl border border-dashed border-zinc-300 p-4">
        <div class="text-xs text-zinc-500">Reçu par (<?= e($commande['organisation']) ?>)</div>
        <div class="mt-6 text-xs text-zinc-500">Nom, date et signature</div>
    </div>
</div>
