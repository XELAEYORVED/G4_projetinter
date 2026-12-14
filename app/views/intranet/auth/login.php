<?php
/**
 * Formulaire de connexion des employés. Variables : $loginSaisi.
 */
?>
<div class="card shadow-sm">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Connexion</h1>

        <form method="post" action="<?= e(url('auth.connexion')) ?>" novalidate>
            <?= csrf_champ() ?>

            <div class="mb-3">
                <label for="login" class="form-label">Identifiant</label>
                <input type="text" class="form-control" id="login" name="login"
                       value="<?= e($loginSaisi) ?>" autocomplete="username" autocapitalize="none"
                       required autofocus>
                <div class="form-text">Votre identifiant Windows (ex. jrolin).</div>
            </div>

            <div class="mb-4">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-inventaire w-100">Se connecter</button>
        </form>
    </div>
</div>

<?php if (APP_ENV === 'dev' && AUTH_MODE === 'local'): ?>
    <div class="alert alert-warning mt-3 small mb-0">
        <strong>Mode développement</strong> : authentification par comptes locaux
        (<code>seed_dev_comptes_locaux.sql</code>), pas par l'Active Directory.
    </div>
<?php endif; ?>
