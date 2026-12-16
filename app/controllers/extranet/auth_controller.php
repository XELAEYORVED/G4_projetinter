<?php
/**
 * L'Inventaire — Extranet : connexion des représentants des organisations partenaires.
 *
 * AUTH_MODE = 'ldap'  : mot de passe vérifié par l'Active Directory. Le compte doit être rangé dans
 *                       OU=_Externe ET membre de GG_externe : un compte du personnel est refusé ici.
 * AUTH_MODE = 'local' : mot de passe haché dans la table partenaire (développement).
 * Dans les deux cas, il faut une fiche partenaire active : elle donne l'organisation.
 */

declare(strict_types=1);

/** GET ?route=auth.login */
function auth_login(): void
{
    if (partenaire_connecte() !== null) {
        redirect('accueil.index');
    }

    render('extranet/auth/login', [
        'titre'            => 'Connexion partenaire',
        'identifiantSaisi' => $_SESSION['identifiant_saisi'] ?? '',
    ], 'simple');
    unset($_SESSION['identifiant_saisi']);
}

/** POST ?route=auth.connexion */
function auth_connexion(): void
{
    exiger_post();
    csrf_verifier();

    $identifiant = strtolower(saisie($_POST, 'identifiant'));
    $motDePasse = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
    $journal = new JournalModel();
    $ip = ip_client();

    if ($identifiant === '' || $motDePasse === '') {
        flash('danger', 'L\'identifiant et le mot de passe sont obligatoires.');
        redirect('auth.login');
    }

    // Blocage temporaire après trop d'échecs pour cet identifiant (force brute)
    if ($journal->compterEchecsRecents($identifiant, LOGIN_DUREE_BLOCAGE) >= LOGIN_MAX_TENTATIVES) {
        $journal->ajouter('LOGIN_BLOQUE', mb_substr($identifiant, 0, 100), $ip);
        flash('danger', 'Trop de tentatives échouées. Réessayez dans ' . intdiv(LOGIN_DUREE_BLOCAGE, 60) . ' minutes.');
        redirect('auth.login');
    }

    $partenaires = new PartenaireModel();
    $partenaire = AUTH_MODE === 'ldap'
        ? auth_verifier_ldap_externe($identifiant, $motDePasse, $partenaires)
        : auth_verifier_partenaire_local($identifiant, $motDePasse, $partenaires);

    if ($partenaire === null || (int) $partenaire['actif'] !== 1) {
        $journal->ajouter('LOGIN_ECHEC', mb_substr($identifiant, 0, 100), $ip, null, null,
            'Extranet' . ($partenaire !== null ? ' — compte désactivé' : ''));
        $_SESSION['identifiant_saisi'] = $identifiant;
        // Message identique dans tous les cas : on ne révèle pas si l'identifiant existe.
        flash('danger', 'Identifiant ou mot de passe incorrect.');
        redirect('auth.login');
    }

    // Nouvel identifiant de session à la connexion (contre la fixation de session)
    session_regenerate_id(true);
    $_SESSION['partenaire'] = [
        'id'              => (int) $partenaire['id_partenaire'],
        'id_organisation' => (int) $partenaire['id_organisation'],
        'organisation'    => $partenaire['organisation'],
        'identifiant'     => $partenaire['identifiant'],
        'prenom'          => $partenaire['prenom'],
        'nom'             => $partenaire['nom'],
    ];
    $journal->ajouter('LOGIN_OK', 'partenaire#' . $partenaire['id_partenaire'], $ip, null, (int) $partenaire['id_partenaire']);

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

// ---------------------------------------------------------------------
// Vérification du mot de passe selon AUTH_MODE
// ---------------------------------------------------------------------

/**
 * Production : l'AD vérifie le mot de passe, puis on vérifie que c'est bien un compte EXTERNE.
 *
 * @return array<string, mixed>|null fiche partenaire (avec son organisation), ou null si refusé
 */
function auth_verifier_ldap_externe(string $identifiant, string $motDePasse, PartenaireModel $partenaires): ?array
{
    $infosAd = auth_ldap($identifiant, $motDePasse);
    if ($infosAd === null) {
        return null;
    }

    // Séparation intranet / extranet : seuls les comptes de OU=_Externe ET du groupe GG_externe entrent ici.
    // Un employé avec un mot de passe AD valide est donc refusé sur l'extranet.
    if (!ldap_dans_ou_externes($infosAd['dn']) || !ldap_dans_groupe($infosAd['groupes'], LDAP_GROUPE_EXTERNES)) {
        error_log("[auth] $identifiant refusé sur l'extranet : compte hors de " . LDAP_OU_EXTERNES
            . ' ou du groupe ' . LDAP_GROUPE_EXTERNES . '.');
        return null;
    }

    $partenaire = $partenaires->findByIdentifiant($identifiant);
    if ($partenaire === null) {
        error_log("[auth] $identifiant authentifié par l'AD mais aucune fiche partenaire (organisation inconnue).");
    }

    return $partenaire;
}

/**
 * Développement : mot de passe haché dans la table partenaire.
 *
 * @return array<string, mixed>|null
 */
function auth_verifier_partenaire_local(string $identifiant, string $motDePasse, PartenaireModel $partenaires): ?array
{
    $partenaire = $partenaires->findByIdentifiant($identifiant);
    // Toujours un password_verify, même sans compte : même temps de réponse,
    // donc impossible de deviner quels identifiants existent.
    $hash = $partenaire['mot_de_passe_hash'] ?? '$2y$12$qBLVxslQblpUBKB//4QXhuhZ7akfZ.PM3HaxGTFr9no8uQ5f49l9m';
    if ($partenaire === null || !password_verify($motDePasse, $hash)) {
        return null;
    }

    // Hash mis à jour si l'algorithme ou son coût a changé
    if (password_needs_rehash($partenaire['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
        $partenaires->update((int) $partenaire['id_partenaire'], ['mot_de_passe_hash' => password_hash($motDePasse, PASSWORD_DEFAULT)]);
    }

    return $partenaire;
}
