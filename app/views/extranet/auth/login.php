<?php
/** Connexion partenaire. Variables : $emailSaisi. */
?>
<div class="card anim-entree shadow-xl shadow-brand-900/5" style="--i:1">
    <div class="card-body sm:p-8">
        <h1 class="text-xl font-semibold">Connexion partenaire</h1>
        <p class="mt-1 mb-6 text-sm text-muted">Suivez vos commandes et demandez une nouvelle série.</p>
        <form method="post" action="<?= e(url('auth.connexion')) ?>" class="space-y-5" novalidate>
            <?= csrf_champ() ?>
            <div>
                <label for="email" class="label">Adresse e-mail</label>
                <input type="email" class="input" id="email" name="email" value="<?= e($emailSaisi) ?>" autocomplete="username" required autofocus>
            </div>
            <div>
                <label for="mot_de_passe" class="label">Mot de passe</label>
                <input type="password" class="input" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary w-full py-3">Se connecter<?= icone('fleche') ?></button>
        </form>
    </div>
</div>
<p class="anim-entree mt-6 text-center text-sm" style="--i:2">
    <a class="inline-flex items-center gap-1.5 text-muted hover:text-fg" href="<?= e(url('accueil.index')) ?>"><?= icone('retour') ?>Retour à l'accueil</a>
</p>
