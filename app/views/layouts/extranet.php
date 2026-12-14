<?php
/**
 * Gabarit de l'extranet (partenaires). Variables : $contenu, $titre.
 */
$partenaire = partenaire_connecte();
$moduleActif = is_string($_GET['route'] ?? null) ? explode('.', $_GET['route'])[0] : 'accueil';

// Menu : [route, libellé]. Ajouter ici chaque module terminé.
$menu = $partenaire
    ? [['accueil.index', 'Accueil'] /* , ['commande.index', 'Mes commandes'] */]
    : [['accueil.index', 'Accueil']];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Extranet') ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-inventaire">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url('accueil.index')) ?>"><?= e(APP_NAME) ?> <span class="fw-normal small">partenaires</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-extranet"
                aria-controls="menu-extranet" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu-extranet">
            <ul class="navbar-nav me-auto">
                <?php foreach ($menu as [$route, $libelle]): ?>
                    <?php $actif = explode('.', $route)[0] === $moduleActif; ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $actif ? ' active' : '' ?>"<?= $actif ? ' aria-current="page"' : '' ?> href="<?= e(url($route)) ?>"><?= e($libelle) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($partenaire): ?>
                <span class="navbar-text text-white me-3"><?= e($partenaire['prenom'] . ' ' . $partenaire['nom'] . ' · ' . $partenaire['organisation']) ?></span>
                <form method="post" action="<?= e(url('auth.logout')) ?>" class="m-0">
                    <?= csrf_champ() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light">Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="btn btn-sm btn-outline-light" href="<?= e(url('auth.login')) ?>">Espace partenaire</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">
    <?php foreach (flash_lire() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endforeach; ?>

    <?= $contenu ?>
</main>

<footer class="py-3 text-center small text-secondary border-top bg-white"><?= e(APP_NAME) ?> — atelier de fabrication de jeux de société</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
