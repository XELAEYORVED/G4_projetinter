<?php
/**
 * L'Inventaire — Protection CSRF : chaque formulaire POST contient un jeton
 * secret propre à la session, vérifié à la réception.
 */

declare(strict_types=1);

/** Jeton de la session (créé au premier appel). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Champ caché à placer dans chaque formulaire POST. */
function csrf_champ(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Arrête la requête (403) si le jeton est absent ou faux. */
function csrf_verifier(): void
{
    $recu = $_POST['csrf_token'] ?? '';

    if (!is_string($recu) || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $recu)) {
        afficher_erreur(403, 'Formulaire expiré ou invalide. Rechargez la page et recommencez.');
    }
}
