<?php
/**
 * Page d'erreur. Variables : $code, $titre, $message.
 */
?>
<div class="card shadow-sm">
    <div class="card-body p-4 text-center">
        <p class="display-4 fw-bold text-inventaire mb-0"><?= e($code) ?></p>
        <h1 class="h4"><?= e($titre) ?></h1>
        <?php if ($message !== ''): ?>
            <p class="text-secondary"><?= e($message) ?></p>
        <?php endif; ?>
        <?php if (ESPACE === 'extranet'): ?>
            <a class="btn btn-inventaire mt-2" href="<?= e(url('accueil.index')) ?>">Retour à l'accueil</a>
        <?php else: ?>
            <a class="btn btn-inventaire mt-2" href="<?= e(url(employe_connecte() ? 'dashboard.index' : 'auth.login')) ?>">
                <?= employe_connecte() ? 'Retour au tableau de bord' : 'Aller à la connexion' ?>
            </a>
        <?php endif; ?>
    </div>
</div>
