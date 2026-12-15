<?php
/**
 * Gabarit des documents à imprimer (bon de retrait) : sans menu, format page A4.
 * Variables : $contenu, $titre, $retour (URL du bouton « Retour »).
 * Utilisé par l'intranet et l'extranet (les chemins assets/ sont relatifs à chaque espace).
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'Document') ?> · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="bg-light">
<!-- Barre d'outils : pas imprimée -->
<div class="d-print-none bg-white border-bottom py-2 mb-4">
    <div class="container d-flex gap-2" style="max-width: 800px;">
        <a class="btn btn-outline-secondary btn-sm" href="<?= e($retour ?? url(ESPACE === 'extranet' ? 'accueil.index' : 'dashboard.index')) ?>">← Retour</a>
        <button type="button" class="btn btn-inventaire btn-sm ms-auto" data-imprimer>Imprimer</button>
    </div>
</div>

<main class="container page-impression bg-white shadow-sm p-4 p-md-5 mb-4" style="max-width: 800px;">
    <?= $contenu ?>
</main>

<script src="assets/js/impression.js"></script>
</body>
</html>
