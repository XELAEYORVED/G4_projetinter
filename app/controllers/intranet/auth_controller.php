<?php
/**
 * L'Inventaire — Intranet : connexion et déconnexion des employés.
 *
 * AUTH_MODE = 'ldap'  : mot de passe vérifié par l'Active Directory (inventaire.lan) ;
 *                       rôle (groupe AD) et département (OU AD) recopiés dans la fiche
 *                       à chaque connexion → quand quelqu'un change d'équipe, ses accès suivent.
 * AUTH_MODE = 'local' : mot de passe vérifié dans compte_local (développement).
 */

declare(strict_types=1);

/** GET ?route=auth.login */
function auth_login(): void
{
    if (employe_connecte() !== null) {
        redirect('dashboard.index');
    }

    render('intranet/auth/login', [
        'titre'      => 'Connexion',
        'loginSaisi' => $_SESSION['login_saisi'] ?? '',
    ], 'simple');
    unset($_SESSION['login_saisi']);
}

/** POST ?route=auth.connexion */
function auth_connexion(): void
{
    exiger_post();
    csrf_verifier();

    $login = strtolower(saisie($_POST, 'login'));
    $motDePasse = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';
    $journal = new JournalModel();
    $ip = ip_client();

    if ($login === '' || $motDePasse === '') {
        flash('danger', 'L\'identifiant et le mot de passe sont obligatoires.');
        redirect('auth.login');
    }

    // Blocage temporaire après trop d'échecs pour ce login (force brute)
    if ($journal->compterEchecsRecents($login, LOGIN_DUREE_BLOCAGE) >= LOGIN_MAX_TENTATIVES) {
        $journal->ajouter('LOGIN_BLOQUE', $login, $ip);
        flash('danger', 'Trop de tentatives échouées. Réessayez dans ' . intdiv(LOGIN_DUREE_BLOCAGE, 60) . ' minutes.');
        redirect('auth.login');
    }

    $employes = new EmployeModel();
    $employe = AUTH_MODE === 'ldap'
        ? auth_verifier_ldap($login, $motDePasse, $employes)
        : auth_verifier_compte_local($login, $motDePasse, $employes);

    if ($employe === null || (int) $employe['actif'] !== 1) {
        $journal->ajouter('LOGIN_ECHEC', $login, $ip, null, null,
            $employe !== null ? 'Compte désactivé' : null);
        $_SESSION['login_saisi'] = $login;
        // Message identique dans tous les cas : on ne révèle pas si le login existe.
        flash('danger', 'Identifiant ou mot de passe incorrect.');
        redirect('auth.login');
    }

    // Nouvel identifiant de session à la connexion (contre la fixation de session)
    session_regenerate_id(true);
    $_SESSION['employe'] = [
        'id'                  => (int) $employe['id_employe'],
        'identifiant'         => $employe['identifiant'],
        'prenom'              => $employe['prenom'],
        'nom'                 => $employe['nom'],
        'role_code'           => $employe['role_code'],
        'role_libelle'        => $employe['role_libelle'],
        'departement_code'    => $employe['departement_code'],
        'departement_libelle' => $employe['departement_libelle'],
    ];

    $employes->majDerniereConnexion((int) $employe['id_employe']);
    $journal->ajouter('LOGIN_OK', 'employe#' . $employe['id_employe'], $ip, (int) $employe['id_employe']);

    redirect('dashboard.index');
}

/** POST ?route=auth.logout */
function auth_logout(): void
{
    exiger_post();
    csrf_verifier();

    $employe = employe_connecte();
    if ($employe !== null) {
        (new JournalModel())->ajouter('LOGOUT', 'employe#' . $employe['id'], ip_client(), $employe['id']);
    }

    session_detruire();
    session_demarrer(SESSION_NAME_INTRANET);
    flash('success', 'Vous êtes déconnecté.');
    redirect('auth.login');
}

// ---------------------------------------------------------------------
// Vérification du mot de passe selon AUTH_MODE
// ---------------------------------------------------------------------

/**
 * Production : l'AD vérifie le mot de passe ; on relit le rôle (groupe) et le département (OU).
 *
 * @return array<string, mixed>|null fiche employé à jour, ou null si refusé
 */
function auth_verifier_ldap(string $login, string $motDePasse, EmployeModel $employes): ?array
{
    $infosAd = auth_ldap($login, $motDePasse);
    if ($infosAd === null) {
        return null;
    }

    // Séparation intranet / extranet : un compte externe (OU=_Externe ou groupe GG_externe) n'entre
    // JAMAIS sur l'intranet, même si on l'avait ajouté par erreur à un groupe du personnel.
    if (ldap_dans_ou_externes($infosAd['dn']) || ldap_dans_groupe($infosAd['groupes'], LDAP_GROUPE_EXTERNES)) {
        error_log("[auth] $login refusé sur l'intranet : compte externe (" . LDAP_OU_EXTERNES . ').');
        return null;
    }

    $employe = $employes->findByIdentifiant($login);
    $role = (new RoleModel())->findByGroupeAd($infosAd['groupes']);
    $departement = (new DepartementModel())->findByOuAd($infosAd['dn']);

    // Compte AD valide mais pas de fiche, ou hors des groupes / OU de l'application
    if ($employe === null || $role === null || $departement === null) {
        error_log("[auth] $login authentifié par l'AD mais fiche, groupe ou OU de l'application manquant.");
        return null;
    }

    $employes->synchroniserDepuisAd(
        (int) $employe['id_employe'],
        (int) $role['id_role'],
        (int) $departement['id_departement']
    );

    return $employes->findByIdentifiant($login);
}

/**
 * Développement : mot de passe haché dans compte_local.
 *
 * @return array<string, mixed>|null
 */
function auth_verifier_compte_local(string $login, string $motDePasse, EmployeModel $employes): ?array
{
    $employe = $employes->findByIdentifiant($login);
    $compte = $employe !== null ? (new CompteLocalModel())->findByEmploye((int) $employe['id_employe']) : null;

    // Toujours un password_verify, même sans compte : même temps de réponse,
    // donc impossible de deviner quels logins existent.
    $hash = $compte['mot_de_passe_hash'] ?? '$2y$12$qBLVxslQblpUBKB//4QXhuhZ7akfZ.PM3HaxGTFr9no8uQ5f49l9m';
    $valide = password_verify($motDePasse, $hash);

    return ($compte !== null && $valide) ? $employe : null;
}
