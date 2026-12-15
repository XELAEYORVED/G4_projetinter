<?php
/**
 * Accueil de l'extranet. Variables : $partenaire (null si non connecté).
 */
?>
<!-- Bandeau d'accueil -->
<section class="anim-entree mb-8 rounded-2xl border border-line bg-surface px-6 py-12 sm:px-12 sm:py-14">
    <div class="max-w-2xl">
        <p class="mb-3 text-sm font-medium text-muted">Atelier du campus</p>
        <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">
            Vos jeux de société,
            <span class="text-muted">assemblés sur mesure.</span>
        </h1>
        <p class="mt-4 text-lg text-muted">
            Nous assemblons de petites séries de jeux pour les associations et les équipes du campus.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <?php if ($partenaire === null): ?>
                <a class="btn btn-primary px-5 py-3" href="<?= e(url('auth.login')) ?>"><?= icone('cadenas') ?>Se connecter</a>
            <?php else: ?>
                <a class="btn btn-primary px-5 py-3" href="<?= e(url('commande.create')) ?>"><?= icone('plus') ?>Demander une série</a>
                <a class="btn btn-secondary px-5 py-3" href="<?= e(url('commande.index')) ?>">Suivre mes commandes<?= icone('fleche') ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($partenaire === null): ?>
    <div class="grid gap-4 sm:grid-cols-3">
        <?php foreach ([
            ['commandes', 'Demandez une série', 'Choisissez un jeu et le nombre de boîtes : les pièces sont réservées tout de suite.'],
            ['boite', 'Nous assemblons', 'L\'atelier fabrique puis contrôle chaque boîte du lot.'],
            ['succes', 'Retirez le lot', 'Vous venez chercher le lot complet à l\'accueil, avec votre bon de retrait.'],
        ] as $i => [$icone, $titreBloc, $texte]): ?>
            <div class="card card-hover anim-entree" style="--i:<?= $i + 1 ?>">
                <div class="card-body">
                    <span class="mb-4 grid size-10 place-items-center rounded-xl bg-surface-2 text-fg ring-1 ring-line"><?= icone($icone, 'size-5') ?></span>
                    <h2 class="font-semibold"><?= e($titreBloc) ?></h2>
                    <p class="mt-1 text-sm text-muted"><?= e($texte) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card anim-entree" style="--i:1">
        <div class="card-body flex flex-wrap items-center gap-4">
            <span class="grid size-12 place-items-center rounded-2xl bg-surface-2 text-fg ring-1 ring-line"><?= icone('utilisateur', 'size-6') ?></span>
            <div>
                <h2 class="text-lg font-semibold">Bonjour, <?= e($partenaire['prenom'] . ' ' . $partenaire['nom']) ?></h2>
                <p class="text-sm text-muted">Espace de <?= e($partenaire['organisation']) ?>.</p>
            </div>
        </div>
    </div>
<?php endif; ?>
