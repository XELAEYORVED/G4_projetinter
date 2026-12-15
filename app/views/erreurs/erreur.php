<?php
/**
 * Page d'erreur. Variables : $code, $titre, $message.
 */
?>
<div class="card anim-entree text-center" style="--i:1">
    <div class="card-body sm:p-10">
        <p class="bg-gradient-to-br from-brand-400 to-brand-800 bg-clip-text text-7xl font-bold tracking-tighter text-transparent dark:from-brand-200 dark:to-brand-500"><?= e($code) ?></p>
        <h1 class="mt-2 text-xl font-semibold"><?= e($titre) ?></h1>
        <?php if ($message !== ''): ?>
            <p class="mt-2 text-sm text-muted"><?= e($message) ?></p>
        <?php endif; ?>
        <?php if (ESPACE === 'extranet'): ?>
            <a class="btn btn-primary mt-6" href="<?= e(url('accueil.index')) ?>"><?= icone('retour') ?>Retour à l'accueil</a>
        <?php else: ?>
            <a class="btn btn-primary mt-6" href="<?= e(url(employe_connecte() ? 'dashboard.index' : 'auth.login')) ?>">
                <?= icone('retour') ?><?= employe_connecte() ? 'Retour au tableau de bord' : 'Aller à la connexion' ?>
            </a>
        <?php endif; ?>
    </div>
</div>
