<?php
/** Connexion partenaire. Variables : $emailSaisi. */
?>
<div class="card shadow-sm">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Connexion partenaire</h1>
        <form method="post" action="<?= e(url('auth.connexion')) ?>" novalidate>
            <?= csrf_champ() ?>
            <div class="mb-3">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($emailSaisi) ?>" autocomplete="username" required autofocus>
            </div>
            <div class="mb-4">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-inventaire w-100">Se connecter</button>
        </form>
    </div>
</div>
<p class="text-center mt-3"><a href="<?= e(url('accueil.index')) ?>">Retour à l'accueil</a></p>
