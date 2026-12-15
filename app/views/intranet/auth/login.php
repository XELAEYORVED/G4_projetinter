<?php
/**
 * Formulaire de connexion des employés. Variables : $loginSaisi.
 */
?>
<div class="card anim-entree shadow-xl shadow-brand-900/5" style="--i:1">
    <div class="card-body sm:p-8">
        <h1 class="text-xl font-semibold">Connexion</h1>
        <p class="mt-1 mb-6 text-sm text-muted">Accédez aux commandes, au stock et à l'atelier.</p>

        <form method="post" action="<?= e(url('auth.connexion')) ?>" class="space-y-5" novalidate>
            <?= csrf_champ() ?>

            <div>
                <label for="login" class="label">Identifiant</label>
                <input type="text" class="input" id="login" name="login"
                       value="<?= e($loginSaisi) ?>" autocomplete="username" autocapitalize="none"
                       required autofocus>
                <p class="help">Votre identifiant Windows (ex. jrolin).</p>
            </div>

            <div>
                <label for="mot_de_passe" class="label">Mot de passe</label>
                <input type="password" class="input" id="mot_de_passe" name="mot_de_passe"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary w-full py-3">Se connecter<?= icone('fleche') ?></button>
        </form>
    </div>
</div>

<?php if (APP_ENV === 'dev' && AUTH_MODE === 'local'): ?>
    <div class="alert alert-warning anim-entree mt-4" style="--i:2">
        <?= icone('alerte') ?>
        <span><strong>Mode développement</strong> : authentification par comptes locaux
        (<code>seed_dev_comptes_locaux.sql</code>), pas par l'Active Directory.</span>
    </div>
<?php endif; ?>
