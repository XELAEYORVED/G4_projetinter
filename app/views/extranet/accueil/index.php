<?php
/**
 * Accueil de l'extranet. Variables : $partenaire (null si non connecté).
 */
?>
<div class="p-4 p-md-5 mb-4 bg-white rounded-3 shadow-sm">
    <h1 class="h3">L'Inventaire — atelier de fabrication de jeux de société</h1>
    <p class="lead mb-0">
        Nous assemblons de petites séries de jeux pour les associations et les équipes du campus.
    </p>
</div>

<?php if ($partenaire === null): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">Espace partenaire</h2>
            <p>Connectez-vous pour demander une série et suivre l'avancement de vos commandes.</p>
            <a class="btn btn-inventaire" href="<?= e(url('auth.login')) ?>">Se connecter</a>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">Bonjour <?= e($partenaire['prenom']) ?></h2>
            <p class="text-secondary">Espace de <?= e($partenaire['organisation']) ?>.</p>
            <a class="btn btn-inventaire" href="<?= e(url('commande.create')) ?>">Demander une série</a>
            <a class="btn btn-outline-secondary" href="<?= e(url('commande.index')) ?>">Suivre mes commandes</a>
        </div>
    </div>
<?php endif; ?>
