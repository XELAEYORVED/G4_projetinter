<?php
/**
 * Gabarit minimal (page de connexion, pages d'erreur) : sans menu.
 * Variables : $contenu, $titre (optionnel).
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? APP_NAME) ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="page-simple">
<main class="container">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-10 col-md-7 col-lg-5">
            <p class="text-center mb-4">
                <span class="logo-texte"><?= e(APP_NAME) ?></span><br>
                <span class="text-secondary"><?= ESPACE === 'extranet' ? 'Espace partenaires' : 'Intranet de l\'atelier' ?></span>
            </p>

            <?php foreach (flash_lire() as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>

            <?= $contenu ?>
        </div>
    </div>
</main>
</body>
</html>
