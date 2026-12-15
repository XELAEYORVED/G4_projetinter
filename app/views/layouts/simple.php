<?php
/**
 * Gabarit minimal (page de connexion, pages d'erreur) : sans menu, fond animé.
 * Variables : $contenu, $titre (optionnel).
 */
$titreDefaut = APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require VIEW_PATH . '/partials/head.php'; ?>
</head>
<body class="relative grid min-h-screen place-items-center px-4 py-10">
<div class="aurora" aria-hidden="true"><span></span><span></span><span></span></div>

<div class="fixed top-4 right-4"><?php require VIEW_PATH . '/partials/theme_toggle.php'; ?></div>

<main class="contenu-page w-full max-w-md">
    <div class="anim-entree mb-8 flex flex-col items-center text-center">
        <span class="logo-mark size-12 rounded-2xl"><?= icone('boite', 'size-6') ?></span>
        <span class="mt-4 text-2xl font-semibold tracking-tight"><?= e(APP_NAME) ?></span>
        <span class="text-sm text-muted"><?= ESPACE === 'extranet' ? 'Espace partenaires' : 'Intranet de l\'atelier' ?></span>
    </div>

    <?php foreach (flash_lire() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> anim-entree mb-4" role="alert"><?= icone_flash($flash['type']) ?><span><?= e($flash['message']) ?></span></div>
    <?php endforeach; ?>

    <?= $contenu ?>
</main>
</body>
</html>
