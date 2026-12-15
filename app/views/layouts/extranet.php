<?php
/**
 * Gabarit de l'extranet (partenaires) : barre de navigation horizontale. Variables : $contenu, $titre.
 */
$partenaire = partenaire_connecte();
$moduleActif = is_string($_GET['route'] ?? null) ? explode('.', $_GET['route'])[0] : 'accueil';
$titreDefaut = 'Extranet';

// Menu : [route, libellé, icône]. Ajouter ici chaque module terminé.
$menu = $partenaire
    ? [['accueil.index', 'Accueil', 'accueil'], ['commande.index', 'Mes commandes', 'commandes']]
    : [['accueil.index', 'Accueil', 'accueil']];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require VIEW_PATH . '/partials/head.php'; ?>
</head>
<body class="flex min-h-screen flex-col">
<header class="topbar">
    <div class="mx-auto flex w-full max-w-6xl items-center gap-6">
        <a class="flex items-center gap-3 text-fg no-underline hover:no-underline" href="<?= e(url('accueil.index')) ?>">
            <span class="logo-mark"><?= icone('boite') ?></span>
            <span class="leading-tight">
                <span class="block font-semibold tracking-tight"><?= e(APP_NAME) ?></span>
                <span class="block text-xs text-muted">Espace partenaires</span>
            </span>
        </a>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Menu principal">
            <?php foreach ($menu as [$route, $libelle, $icone]): ?>
                <?php $actif = explode('.', $route)[0] === $moduleActif; ?>
                <a class="nav-link<?= $actif ? ' is-active' : '' ?> before:hidden"<?= $actif ? ' aria-current="page"' : '' ?> href="<?= e(url($route)) ?>"><?= icone($icone) ?><?= e($libelle) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="ml-auto flex items-center gap-2">
            <?php require VIEW_PATH . '/partials/theme_toggle.php'; ?>
            <?php if ($partenaire): ?>
                <span class="hidden text-right leading-tight lg:block">
                    <span class="block text-sm font-medium"><?= e($partenaire['prenom'] . ' ' . $partenaire['nom']) ?></span>
                    <span class="block text-xs text-muted"><?= e($partenaire['organisation']) ?></span>
                </span>
                <form method="post" action="<?= e(url('auth.logout')) ?>" class="m-0 hidden md:block">
                    <?= csrf_champ() ?>
                    <button type="submit" class="btn btn-secondary btn-sm"><?= icone('deconnexion') ?>Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="btn btn-primary btn-sm hidden md:inline-flex" href="<?= e(url('auth.login')) ?>"><?= icone('cadenas') ?>Espace partenaire</a>
            <?php endif; ?>
            <button type="button" class="btn btn-ghost btn-icon md:hidden" data-menu-toggle="menu-mobile" aria-controls="menu-mobile" aria-expanded="false" aria-label="Ouvrir le menu">
                <?= icone('menu', 'size-5') ?>
            </button>
        </div>
    </div>
</header>

<!-- Menu mobile (déplié par assets/js/app.js) -->
<div id="menu-mobile" class="border-b border-line bg-surface px-4 py-3 md:hidden" hidden>
    <nav class="space-y-1" aria-label="Menu mobile">
        <?php foreach ($menu as [$route, $libelle, $icone]): ?>
            <?php $actif = explode('.', $route)[0] === $moduleActif; ?>
            <a class="nav-link<?= $actif ? ' is-active' : '' ?> before:hidden" href="<?= e(url($route)) ?>"><?= icone($icone) ?><?= e($libelle) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="mt-3 border-t border-line pt-3">
        <?php if ($partenaire): ?>
            <form method="post" action="<?= e(url('auth.logout')) ?>" class="m-0">
                <?= csrf_champ() ?>
                <button type="submit" class="btn btn-secondary w-full"><?= icone('deconnexion') ?>Déconnexion</button>
            </form>
        <?php else: ?>
            <a class="btn btn-primary w-full" href="<?= e(url('auth.login')) ?>"><?= icone('cadenas') ?>Espace partenaire</a>
        <?php endif; ?>
    </div>
</div>

<?php require VIEW_PATH . '/partials/toasts.php'; ?>

<main class="contenu-page mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
    <?= $contenu ?>
</main>

<footer class="border-t border-line py-6 text-center text-xs text-muted">
    <?= e(APP_NAME) ?> — atelier de fabrication de jeux de société
</footer>
</body>
</html>
