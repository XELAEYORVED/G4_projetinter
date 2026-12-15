<?php
/**
 * Gabarit des pages de l'intranet (employé connecté) : menu latéral + barre du haut.
 * Variables : $contenu (HTML de la vue, fourni par render()), $titre (optionnel).
 */
$employe = employe_connecte();
$moduleActif = is_string($_GET['route'] ?? null) ? explode('.', $_GET['route'])[0] : 'dashboard';
$titreDefaut = 'Intranet';

// Menu : [route, libellé, icône, rôles autorisés (null = tous)]. Ajouter ici chaque module terminé.
$menu = [
    ['dashboard.index', 'Tableau de bord', 'tableau', null],
    ['commande.index', 'Commandes', 'commandes', null],
    ['modele.index', 'Modèles', 'boite', null],
    ['element.index', 'Stock', 'stock', null],
    ['journal.index', 'Journal', 'journal', ['ADM']],
    ['materiel.index', 'Parc', 'parc', ['ADM']],
];
$initiales = $employe !== null
    ? mb_strtoupper(mb_substr($employe['prenom'], 0, 1) . mb_substr($employe['nom'], 0, 1))
    : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require VIEW_PATH . '/partials/head.php'; ?>
</head>
<body>
<!-- Menu latéral : fixe sur grand écran, tiroir sur mobile -->
<aside class="sidebar" id="menu-principal" aria-label="Menu principal">
    <div class="flex h-16 items-center gap-3 px-5">
        <a class="flex items-center gap-3 text-fg no-underline hover:no-underline" href="<?= e(url('dashboard.index')) ?>">
            <span class="logo-mark"><?= icone('boite') ?></span>
            <span class="leading-tight">
                <span class="block font-semibold tracking-tight"><?= e(APP_NAME) ?></span>
                <span class="block text-xs text-muted">Intranet de l'atelier</span>
            </span>
        </a>
        <button type="button" class="btn btn-ghost btn-icon ml-auto lg:hidden" data-sidebar-close aria-label="Fermer le menu">
            <?= icone('fermer', 'size-5') ?>
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4">
        <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-muted/80">Navigation</p>
        <ul class="space-y-1">
            <?php foreach ($menu as [$route, $libelle, $icone, $roles]): ?>
                <?php if ($roles === null || a_le_role($roles)): ?>
                    <?php $actif = explode('.', $route)[0] === $moduleActif; ?>
                    <li>
                        <a class="nav-link<?= $actif ? ' is-active' : '' ?>"<?= $actif ? ' aria-current="page"' : '' ?>
                           href="<?= e(url($route)) ?>"><?= icone($icone) ?><?= e($libelle) ?>
                            <?php if ($roles !== null): ?><span class="ml-auto text-[10px] font-semibold text-muted/70">ADM</span><?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </nav>

    <?php if ($employe !== null): ?>
        <div class="border-t border-line p-3">
            <div class="flex items-center gap-3 rounded-xl p-2">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-100 text-sm font-semibold text-brand-800 dark:bg-brand-900 dark:text-brand-200"><?= e($initiales) ?></span>
                <span class="min-w-0 flex-1 leading-tight">
                    <span class="block truncate text-sm font-medium"><?= e($employe['prenom'] . ' ' . $employe['nom']) ?></span>
                    <span class="block truncate text-xs text-muted"><?= e($employe['role_libelle']) ?></span>
                </span>
                <form method="post" action="<?= e(url('auth.logout')) ?>" class="m-0">
                    <?= csrf_champ() ?>
                    <button type="submit" class="btn btn-ghost btn-icon" aria-label="Déconnexion" title="Déconnexion"><?= icone('deconnexion', 'size-[18px]') ?></button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</aside>
<div class="sidebar-overlay" data-sidebar-close></div>

<div class="flex min-h-screen flex-col lg:pl-64">
    <header class="topbar">
        <button type="button" class="btn btn-ghost btn-icon lg:hidden" data-sidebar-open aria-controls="menu-principal" aria-label="Ouvrir le menu">
            <?= icone('menu', 'size-5') ?>
        </button>
        <span class="truncate text-sm font-medium text-muted"><?= e($titre ?? $titreDefaut) ?></span>
        <div class="ml-auto flex items-center gap-2">
            <span class="hidden text-sm text-muted sm:inline"><?= e(date('d/m/Y')) ?></span>
            <?php require VIEW_PATH . '/partials/theme_toggle.php'; ?>
        </div>
    </header>

    <?php require VIEW_PATH . '/partials/toasts.php'; ?>

    <main class="contenu-page mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
        <?= $contenu ?>
    </main>

    <footer class="mx-auto w-full max-w-7xl px-4 pb-6 text-xs text-muted sm:px-6 lg:px-8">
        <?= e(APP_NAME) ?> — intranet<?= APP_ENV === 'dev' ? ' · environnement de développement, authentification ' . e(AUTH_MODE) : '' ?>
    </footer>
</div>
</body>
</html>
