<?php
/**
 * Gabarit des documents à imprimer (bon de retrait) : sans menu, format page A4, toujours en clair.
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
    <link rel="icon" href="assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="bg-surface-2 print:bg-white">
<!-- Barre d'outils : pas imprimée -->
<div class="sticky top-0 z-10 border-b border-line bg-surface/90 py-3 backdrop-blur print:hidden">
    <div class="mx-auto flex max-w-[800px] items-center gap-2 px-4">
        <a class="btn btn-secondary btn-sm" href="<?= e($retour ?? url(ESPACE === 'extranet' ? 'accueil.index' : 'dashboard.index')) ?>"><?= icone('retour') ?>Retour</a>
        <button type="button" class="btn btn-primary btn-sm ml-auto" data-imprimer><?= icone('imprimer') ?>Imprimer</button>
    </div>
</div>

<main class="anim-entree mx-auto my-8 max-w-[800px] rounded-2xl bg-white p-8 text-zinc-900 shadow-xl sm:p-12 print:my-0 print:rounded-none print:p-0 print:shadow-none">
    <?= $contenu ?>
</main>

<script src="assets/js/impression.js"></script>
</body>
</html>
