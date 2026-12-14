<?php
/**
 * L'Inventaire — Affichage : vues + gabarit, redirections, messages flash, erreurs.
 */

declare(strict_types=1);

/** Échappe une valeur pour l'afficher dans du HTML (protection XSS). */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Affiche une vue à l'intérieur d'un gabarit :
 *   1. les données deviennent des variables ($commandes, $titre…) ;
 *   2. ob_start() capture le HTML produit par la vue ;
 *   3. ce HTML est placé dans $contenu, que le gabarit affiche.
 *
 * @param string $vue     chemin sous app/views, sans .php (ex. "intranet/dashboard/index")
 * @param array<string, mixed> $donnees
 * @param string $gabarit fichier de app/views/layouts (ex. "intranet", "simple")
 */
function render(string $vue, array $donnees = [], string $gabarit = 'intranet'): void
{
    if (!preg_match('#^[a-z0-9_/-]+$#', $vue) || str_contains($vue, '..')
        || !preg_match('#^[a-z0-9_-]+$#', $gabarit)) {
        throw new InvalidArgumentException("Nom de vue invalide : $vue");
    }

    extract($donnees, EXTR_SKIP);

    ob_start();
    require VIEW_PATH . "/$vue.php";
    $contenu = ob_get_clean();

    require VIEW_PATH . "/layouts/$gabarit.php";
}

/**
 * URL d'une route : url('commande.show', ['id' => 3]) → "index.php?route=commande.show&id=3"
 *
 * @param array<string, scalar> $params
 */
function url(string $route, array $params = []): string
{
    return 'index.php?' . http_build_query(['route' => $route] + $params);
}

/**
 * Redirige vers une route et arrête le script.
 *
 * @param array<string, scalar> $params
 */
function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

/** Message affiché une seule fois, à la page suivante. $type : success, danger, warning, info. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère les messages flash et les efface.
 *
 * @return array<int, array{type: string, message: string}>
 */
function flash_lire(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

/** Affiche une page d'erreur (403, 404, 405, 500…) et arrête le script. */
function afficher_erreur(int $code, string $message = ''): never
{
    $titres = [
        403 => 'Accès refusé',
        404 => 'Page introuvable',
        405 => 'Méthode non autorisée',
        500 => 'Erreur interne',
    ];

    http_response_code($code);
    render('erreurs/erreur', [
        'titre'   => $titres[$code] ?? 'Erreur',
        'code'    => $code,
        'message' => $message,
    ], 'simple');
    exit;
}

/** Refuse la requête si elle n'est pas en POST (toute action qui modifie des données). */
function exiger_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        afficher_erreur(405, 'Cette action doit être envoyée par un formulaire.');
    }
}

/** Adresse IP du client (pour le journal). */
function ip_client(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue');
}
