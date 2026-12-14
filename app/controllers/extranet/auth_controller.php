<?php
/**
 * L'Inventaire — Extranet : connexion des partenaires.
 * Les partenaires ne sont pas dans l'Active Directory : e-mail + mot de passe haché (table partenaire).
 */

declare(strict_types=1);

/** GET ?route=auth.login */
function auth_login(): void
{
    if (partenaire_connecte() !== null) {
        redirect('accueil.index');
    }
    render('extranet/auth/login', [
        'titre'      => 'Connexion partenaire',
        'emailSaisi' => $_SESSION['email_saisi'] ?? '',
    ], 'simple');
    unset($_SESSION['email_saisi']);
}

/** POST ?route=auth.connexion */
function auth_connexion(): void
{
    exiger_post();
    csrf_verifier();

    $email = strtolower(saisie($_POST, 'email'));
    $motDePasse = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
    $journal = new JournalModel();
    $ip = ip_client();

    if ($email === '' || $motDePasse === '') {
        flash('danger', 'L\'adresse e-mail et le mot de passe sont obligatoires.');
        redirect('auth.login');
    }

    if ($journal->compterEchecsRecents($email, LOGIN_DUREE_BLOCAGE) >= LOGIN_MAX_TENTATIVES) {
        $journal->ajouter('LOGIN_BLOQUE', mb_substr($email, 0, 100), $ip);
        flash('danger', 'Trop de tentatives échouées. Réessayez dans ' . intdiv(LOGIN_DUREE_BLOCAGE, 60) . ' minutes.');
        redirect('auth.login');
    }

    $partenaires = new PartenaireModel();
    $partenaire = $partenaires->findByEmail($email);
    // password_verify même si le compte n'existe pas : temps de réponse identique
    $hash = $partenaire['mot_de_passe_hash'] ?? '$2y$12$qBLVxslQblpUBKB//4QXhuhZ7akfZ.PM3HaxGTFr9no8uQ5f49l9m';
    $valide = password_verify($motDePasse, $hash);

    if ($partenaire === null || !$valide || (int) $partenaire['actif'] !== 1) {
        $journal->ajouter('LOGIN_ECHEC', mb_substr($email, 0, 100), $ip, null, null,
            'Extranet' . ($partenaire !== null && $valide ? ' — compte désactivé' : ''));
        $_SESSION['email_saisi'] = $email;
        flash('danger', 'Adresse e-mail ou mot de passe incorrect.');
        redirect('auth.login');
    }

    // Hash mis à jour si l'algorithme ou son coût a changé
    if (password_needs_rehash($partenaire['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
        $partenaires->update((int) $partenaire['id_partenaire'], ['mot_de_passe_hash' => password_hash($motDePasse, PASSWORD_DEFAULT)]);
    }

    session_regenerate_id(true);
    $_SESSION['partenaire'] = [
        'id'           => (int) $partenaire['id_partenaire'],
        'organisation' => $partenaire['organisation'],
        'prenom'       => $partenaire['prenom'],
        'nom'          => $partenaire['nom'],
    ];
    $journal->ajouter('LOGIN_OK', 'partenaire#' . $partenaire['id_partenaire'], $ip, null, (int) $partenaire['id_partenaire']);

    flash('success', 'Bienvenue ' . $partenaire['prenom'] . ' !');
    redirect('accueil.index');
}

/** POST ?route=auth.logout */
function auth_logout(): void
{
    exiger_post();
    csrf_verifier();

    $p = partenaire_connecte();
    if ($p !== null) {
        (new JournalModel())->ajouter('LOGOUT', 'partenaire#' . $p['id'], ip_client(), null, $p['id']);
    }
    session_detruire();
    session_demarrer(SESSION_NAME_EXTRANET);
    flash('success', 'Vous êtes déconnecté.');
    redirect('accueil.index');
}
