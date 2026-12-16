<?php
/**
 * L'Inventaire — Authentification et contrôle des droits.
 *
 * Codes de rôle : ACC (accueil), ATL (atelier), RES (réserve et coordination), ADM (administrateur).
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Intranet (employés)
// ---------------------------------------------------------------------

/**
 * Employé connecté, ou null.
 *
 * @return array{id: int, identifiant: string, prenom: string, nom: string,
 *               role_code: string, role_libelle: string,
 *               departement_code: string, departement_libelle: string}|null
 */
function employe_connecte(): ?array
{
    return $_SESSION['employe'] ?? null;
}

/** Redirige vers la page de connexion si personne n'est connecté. */
function require_employe(): void
{
    if (employe_connecte() === null) {
        flash('info', 'Veuillez vous connecter.');
        redirect('auth.login');
    }
}

/**
 * L'employé connecté a-t-il l'un de ces rôles ? (ex. pour afficher un bouton)
 *
 * @param string[] $roles codes de rôle : ACC, ATL, RES, ADM
 */
function a_le_role(array $roles): bool
{
    $employe = employe_connecte();

    return $employe !== null && in_array($employe['role_code'], $roles, true);
}

/**
 * Refuse l'accès (403) si l'employé n'a aucun de ces rôles.
 * À appeler au début de chaque action sensible : cacher un bouton ne suffit pas.
 *
 * @param string[] $roles
 */
function require_role(array $roles): void
{
    require_employe();
    if (!a_le_role($roles)) {
        afficher_erreur(403, 'Votre rôle ne permet pas d\'accéder à cette page.');
    }
}

/**
 * Vérifie le login et le mot de passe auprès de l'Active Directory.
 *
 * @return array{dn: string, groupes: string[]}|null null si refusé ou AD injoignable
 */
function auth_ldap(string $login, string $motDePasse): ?array
{
    // Un mot de passe vide ferait un « bind anonyme » accepté par l'AD : on refuse.
    if ($login === '' || $motDePasse === '') {
        return null;
    }
    if (!function_exists('ldap_connect')) {
        error_log('[auth_ldap] Extension PHP ldap absente.');
        return null;
    }

    $connexion = ldap_connect(LDAP_URI);
    if ($connexion === false) {
        error_log('[auth_ldap] URI LDAP invalide : ' . LDAP_URI);
        return null;
    }
    ldap_set_option($connexion, LDAP_OPT_PROTOCOL_VERSION, 3);
    ldap_set_option($connexion, LDAP_OPT_REFERRALS, 0);
    ldap_set_option($connexion, LDAP_OPT_NETWORK_TIMEOUT, LDAP_TIMEOUT);

    // Bind avec le compte de l'utilisateur (login@inventaire.lan) : l'AD vérifie le mot de passe.
    if (!@ldap_bind($connexion, $login . LDAP_UPN_SUFFIX, $motDePasse)) {
        ldap_journaliser_echec($connexion, 'bind', $login);
        ldap_unbind($connexion);
        return null;
    }

    // Lecture du DN (→ OU = département) et des groupes (→ rôle). Login échappé : pas d'injection LDAP.
    $filtre = '(sAMAccountName=' . ldap_escape($login, '', LDAP_ESCAPE_FILTER) . ')';
    $recherche = @ldap_search($connexion, LDAP_BASE_DN, $filtre, ['distinguishedName', 'memberOf']);
    if ($recherche === false) {
        ldap_journaliser_echec($connexion, 'recherche', $login);
    }
    $entrees = $recherche ? ldap_get_entries($connexion, $recherche) : false;
    ldap_unbind($connexion);

    if ($entrees === false || $entrees['count'] !== 1) {
        return null;
    }

    $groupes = $entrees[0]['memberof'] ?? ['count' => 0];
    unset($groupes['count']);

    return [
        'dn'      => $entrees[0]['distinguishedname'][0] ?? $entrees[0]['dn'],
        'groupes' => array_values($groupes),
    ];
}

/**
 * Écrit dans le journal d'erreurs PHP la raison donnée par l'AD (jamais le mot de passe).
 * Exemples : « Can't contact LDAP server » (port, DNS, certificat),
 * « Invalid credentials … data 52e » (mauvais mot de passe), « data 773 » (mot de passe à changer).
 */
function ldap_journaliser_echec($connexion, string $etape, string $login): void
{
    $diagnostic = '';
    @ldap_get_option($connexion, LDAP_OPT_DIAGNOSTIC_MESSAGE, $diagnostic);
    // Le login vient de l'utilisateur : on retire les caractères de contrôle (pas de fausses lignes dans le journal).
    $loginPropre = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $login) ?? '', 0, 64);
    error_log(sprintf(
        '[auth_ldap] Échec %s pour « %s » : %s (%d) %s',
        $etape,
        $loginPropre,
        ldap_error($connexion),
        ldap_errno($connexion),
        is_string($diagnostic) ? $diagnostic : ''
    ));
}

/** Le compte AD (son DN) est-il rangé dans l'OU des comptes externes (ou une de ses sous-OU) ? */
function ldap_dans_ou_externes(string $dn): bool
{
    return str_ends_with(strtolower($dn), ',' . strtolower(LDAP_OU_EXTERNES));
}

/**
 * Le compte AD est-il membre de ce groupe ? memberOf donne des DN (« CN=GG_externe,OU=_Externe,… ») :
 * on compare le CN, sans tenir compte des majuscules (l'AD n'en tient pas compte non plus).
 *
 * @param string[] $groupes
 */
function ldap_dans_groupe(array $groupes, string $nom): bool
{
    foreach ($groupes as $groupe) {
        if (preg_match('/^CN=([^,]+)/i', $groupe, $m) && strcasecmp($m[1], $nom) === 0) {
            return true;
        }
    }

    return false;
}

// ---------------------------------------------------------------------
// Extranet (représentants des organisations partenaires)
// ---------------------------------------------------------------------

/**
 * Représentant connecté, ou null. id_organisation sert à TOUS les filtres de l'extranet.
 *
 * @return array{id: int, id_organisation: int, organisation: string, identifiant: string,
 *               prenom: string, nom: string}|null
 */
function partenaire_connecte(): ?array
{
    return $_SESSION['partenaire'] ?? null;
}

function require_partenaire(): void
{
    if (partenaire_connecte() === null) {
        flash('info', 'Veuillez vous connecter.');
        redirect('auth.login');
    }
}
