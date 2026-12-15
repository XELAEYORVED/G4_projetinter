<?php
/**
 * Tableau de bord. Variables : $employe, $compte (nombre par statut),
 * $aValider, $aLancer, $aControler, $aRemettre, $alertes, $journal (null = pas pour ce rôle).
 */

/** Petite liste de commandes réutilisée par chaque bloc. */
$listeCommandes = static function (array $commandes, string $vide): void {
    if ($commandes === []) {
        echo '<div class="empty py-6">' . icone('vide') . '<p>' . e($vide) . '</p></div>';
        return;
    }
    echo '<ul class="list">';
    foreach ($commandes as $c) {
        $boites = $c['nb_boites_validees'] ?? $c['nb_boites_demandees'];
        echo '<li><div class="min-w-0">'
            . '<a class="font-semibold" href="' . e(url('commande.show', ['id' => $c['id_commande']])) . '">' . e($c['code_commande']) . '</a>'
            . '<p class="truncate text-sm text-muted">' . e($c['modele_nom']) . ' · ' . e($boites) . ' boîte(s)</p></div>'
            . '<span class="badge badge-light badge-plain max-w-[45%] truncate">' . e($c['organisation']) . '</span></li>';
    }
    echo '</ul>';
};

/** Carte d'un bloc du tableau de bord (ouverture / fermeture). */
$bloc = static function (string $titre, string $icone, int $i, string $classe = ''): void {
    echo '<section class="card anim-entree h-full' . ($classe !== '' ? ' ' . e($classe) : '') . '" style="--i:' . $i . '"><div class="card-body">'
        . '<h2 class="section-title flex items-center gap-2">' . icone($icone, 'size-[18px] text-muted') . e($titre) . '</h2>';
};
$finBloc = static function (): void {
    echo '</div></section>';
};

$heure = (int) date('G');
$salut = $heure < 18 ? 'Bonjour' : 'Bonsoir';
?>
<div class="page-header anim-entree justify-between">
    <div>
        <h1 class="page-title"><?= e($salut) ?> <?= e($employe['prenom']) ?> <span class="inline-block origin-[70%_70%] motion-safe:animate-[wave_1.6s_ease-in-out_1]">👋</span></h1>
        <p class="page-sub"><?= e($employe['role_libelle']) ?> · <?= e($employe['departement_libelle']) ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('commande.index')) ?>">Toutes les commandes<?= icone('fleche') ?></a>
</div>

<!-- Chiffres clés : commandes en cours par étape -->
<div class="mb-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
    <?php foreach (['demandee', 'validee', 'en_preparation', 'controlee'] as $i => $statut): ?>
        <?php [$libelle, $couleur] = CommandeModel::STATUTS[$statut]; ?>
        <a class="card card-hover anim-entree group text-fg no-underline hover:no-underline" style="--i:<?= $i + 1 ?>"
           href="<?= e(url('commande.index', ['statut' => $statut])) ?>">
            <div class="card-body">
                <div class="stat-label"><span class="dot text-statut-<?= e($couleur) ?>"></span><?= e($libelle) ?>
                    <?= icone('fleche', 'ml-auto size-4 -translate-x-1 opacity-0 transition-all duration-300 group-hover:translate-x-0 group-hover:opacity-100') ?>
                </div>
                <div class="stat-value text-statut-<?= e($couleur) ?>" data-compteur="<?= e($compte[$statut]) ?>"><?= e($compte[$statut]) ?></div>
                <div class="stat-help">commande<?= $compte[$statut] > 1 ? 's' : '' ?></div>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<div class="grid gap-6 lg:grid-cols-2">
    <?php if ($aRemettre !== null): ?>
        <?php $bloc('Lots prêts à remettre', 'succes', 5); ?>
            <!-- Retrouver un lot au comptoir : code de commande ou nom de l'organisation -->
            <form method="get" action="index.php" class="relative mb-4" role="search">
                <input type="hidden" name="route" value="commande.index">
                <?= icone('recherche', 'pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted') ?>
                <input type="search" class="input pr-28 pl-10" name="q" maxlength="100"
                       placeholder="Retrouver un lot : code ou organisation" aria-label="Retrouver un lot">
                <button type="submit" class="btn btn-primary btn-sm absolute top-1/2 right-1.5 -translate-y-1/2">Chercher</button>
            </form>
            <?php $listeCommandes($aRemettre, 'Aucun lot contrôlé en attente de remise.'); ?>
        <?php $finBloc(); ?>
    <?php endif; ?>

    <?php if ($aValider !== null): ?>
        <?php $bloc('Commandes à valider', 'commandes', 6); ?>
            <?php $listeCommandes($aValider, 'Aucune nouvelle demande.'); ?>
        <?php $finBloc(); ?>
    <?php endif; ?>

    <?php if ($alertes !== null): ?>
        <?php $bloc('Stock bas', 'alerte', 7, $alertes !== [] ? 'border-amber-300 dark:border-amber-800' : ''); ?>
            <?php if ($alertes === []): ?>
                <div class="empty py-6"><?= icone('succes') ?><p>Aucune pièce en stock bas.</p></div>
            <?php else: ?>
                <ul class="list">
                    <?php foreach ($alertes as $el): ?>
                        <li>
                            <a class="font-medium" href="<?= e(url('element.show', ['id' => $el['id_element']])) ?>"><?= e($el['libelle']) ?></a>
                            <span class="badge badge-warning"><?= e($el['libre']) ?> libre(s) · <?= e($el['boites_min']) ?> boîte(s)</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php $finBloc(); ?>
    <?php endif; ?>

    <?php if ($aLancer !== null): ?>
        <?php $bloc('À assembler (validées)', 'boite', 8); ?>
            <?php $listeCommandes($aLancer, 'Aucune commande validée en attente.'); ?>
        <?php $finBloc(); ?>
        <?php $bloc('En préparation (contrôle à faire)', 'coche', 9); ?>
            <?php $listeCommandes($aControler, 'Aucune commande en préparation.'); ?>
        <?php $finBloc(); ?>
    <?php endif; ?>

    <?php if ($journal !== null): ?>
        <div class="lg:col-span-2">
            <?php $bloc('Dernières actions', 'journal', 10); ?>
                <?php if ($journal === []): ?>
                    <p class="text-sm text-muted">Journal vide.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="table table-compact">
                            <tbody>
                            <?php foreach ($journal as $j): ?>
                                <tr>
                                    <td class="whitespace-nowrap text-xs text-muted"><?= e(date_heure_fr($j['date_action'])) ?></td>
                                    <td><code><?= e($j['action']) ?></code></td>
                                    <td class="whitespace-nowrap"><?= e($j['employe_nom'] ?? $j['partenaire_nom'] ?? '—') ?></td>
                                    <td class="text-xs text-muted"><?= e($j['cible']) ?><?= $j['details'] !== null ? ' — ' . e($j['details']) : '' ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <a class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium" href="<?= e(url('journal.index')) ?>">Voir tout le journal<?= icone('fleche') ?></a>
                <?php endif; ?>
            <?php $finBloc(); ?>
        </div>
    <?php endif; ?>
</div>
