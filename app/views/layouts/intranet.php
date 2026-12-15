<?php
/**
 * Gabarit des pages de l'intranet (employé connecté).
 * Variables : $contenu (HTML de la vue, fourni par render()), $titre (optionnel).
 */
$employe = employe_connecte();
$moduleActif = is_string($_GET['route'] ?? null) ? explode('.', $_GET['route'])[0] : 'dashboard';

// Menu : [route, libellé, rôles autorisés (null = tous)]. Ajouter ici chaque module terminé.
$menu = [
    ['dashboard.index', 'Tableau de bord', null],
    ['commande.index', 'Commandes', null],
    // ['modele.index', 'Modèles de boîte', null],
    ['element.index', 'Stock', null],
    // ['journal.index', 'Journal', ['ADM']],
    ['materiel.index', 'Parc', ['ADM']],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Intranet') ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-inventaire">
    <div class="container-xl">
        <a class="navbar-brand fw-bold" href="<?= e(url('dashboard.index')) ?>"><?= e(APP_NAME) ?> <span class="fw-normal opacity-75">Intranet</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-principal"
                aria-controls="menu-principal" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu-principal">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as [$route, $libelle, $roles]): ?>
                    <?php if ($roles === null || a_le_role($roles)): ?>
                        <?php $actif = explode('.', $route)[0] === $moduleActif; ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $actif ? ' active' : '' ?>"<?= $actif ? ' aria-current="page"' : '' ?>
                               href="<?= e(url($route)) ?>"><?= e($libelle) ?></a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php if ($employe !== null): ?>
                <div class="d-flex align-items-center gap-3 text-white">
                    <span>
                        <?= e($employe['prenom'] . ' ' . $employe['nom']) ?>
                        <span class="badge text-bg-light ms-1"><?= e($employe['role_libelle']) ?></span>
                    </span>
                    <form method="post" action="<?= e(url('auth.logout')) ?>" class="m-0">
                        <?= csrf_champ() ?>
                        <button type="submit" class="btn btn-outline-light btn-sm">Déconnexion</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container-xl py-4">
    <?php foreach (flash_lire() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endforeach; ?>

    <?= $contenu ?>
</main>

<footer class="container-xl pb-4 text-secondary small">
    <?= e(APP_NAME) ?> — intranet<?= APP_ENV === 'dev' ? ' · environnement de développement, authentification ' . e(AUTH_MODE) : '' ?>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
