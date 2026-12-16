<?php
/**
 * L'Inventaire — Outils pour les formulaires : lecture de la saisie, affichage
 * des valeurs et des erreurs, contrôles de format, mise en forme des dates.
 */

declare(strict_types=1);

/** Valeur texte saisie (trim), '' si absente ou si ce n'est pas du texte. */
function saisie(array $source, string $cle): string
{
    return is_string($source[$cle] ?? null) ? trim($source[$cle]) : '';
}

/** Entier positif saisi, ou null. */
function saisie_id(array $source, string $cle): ?int
{
    $valeur = filter_var($source[$cle] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $valeur === false ? null : $valeur;
}

/** Valeur d'un champ, échappée, pour l'attribut value="…". */
function f_valeur(array $donnees, string $champ): string
{
    return e($donnees[$champ] ?? '');
}

/** Classe « is-invalid » si le champ a une erreur (définie dans front/app.css). */
function f_classe(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ]) ? ' is-invalid' : '';
}

/** Message d'erreur sous le champ. */
function f_erreur(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ]) ? '<div class="invalid-feedback">' . e($erreurs[$champ]) . '</div>' : '';
}

/** Attribut selected / checked. */
function f_selected(bool $condition): string
{
    return $condition ? ' selected' : '';
}

function f_checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}

/** Date au format AAAA-MM-JJ et réelle (refuse le 31/02). */
function date_valide(string $date): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);

    return $d !== false && $d->format('Y-m-d') === $date;
}

/** Heure HH:MM (ou HH:MM:SS). */
function heure_valide(string $heure): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $heure);
}

/** 2026-12-09 → 09/12/2026 */
function date_fr(?string $date): string
{
    return $date === null || $date === '' ? '' : date('d/m/Y', strtotime($date));
}

/** 2026-12-09 14:05:00 → 09/12/2026 14:05 */
function date_heure_fr(?string $dateHeure): string
{
    return $dateHeure === null || $dateHeure === '' ? '' : date('d/m/Y H:i', strtotime($dateHeure));
}

/** 13:30:00 → 13:30 */
function heure_courte(?string $heure): string
{
    return $heure === null ? '' : substr($heure, 0, 5);
}

/** Jour abrégé : 2026-12-09 → « mer. 09/12 » */
function jour_court(string $date): string
{
    $jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];

    return $jours[(int) date('w', strtotime($date))] . ' ' . date('d/m', strtotime($date));
}

/** Code d'erreur MySQL d'une PDOException (1062 = doublon, 1451 = bloqué par une clé étrangère). */
function erreur_sql(PDOException $e): ?int
{
    return isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : null;
}

/**
 * Bouton « Supprimer » + fenêtre de confirmation (<dialog> natif ouvert par assets/js/app.js,
 * formulaire POST avec jeton CSRF).
 */
function bouton_suppression(string $idModal, string $action, string $titre, string $texte, string $libelle = 'Supprimer'): string
{
    $idTitre = $idModal . '-titre';

    return '<button type="button" class="btn btn-danger-outline btn-sm" data-dialog-open="' . e($idModal) . '">'
        . icone('poubelle') . e($libelle) . '</button>'
        . '<dialog class="dialog text-left" id="' . e($idModal) . '" aria-labelledby="' . e($idTitre) . '">'
        . '<form method="post" action="' . e($action) . '">'
        . csrf_champ()
        . '<div class="dialog-body"><h2 class="dialog-title" id="' . e($idTitre) . '">' . e($titre) . '</h2>'
        . '<p class="text-sm text-muted whitespace-normal">' . e($texte) . '</p></div>'
        . '<div class="dialog-footer"><button type="button" class="btn btn-secondary" data-dialog-close>Annuler</button>'
        . '<button type="submit" class="btn btn-danger">' . e($libelle) . '</button></div>'
        . '</form></dialog>';
}

/**
 * Lien « Accueil › Section › Page » en haut des pages.
 *
 * @param array<int, array{0: string, 1: string|null}> $elements [libellé, url ou null pour la page courante]
 */
function fil_ariane(array $elements): string
{
    $morceaux = [];
    foreach ($elements as [$libelle, $lien]) {
        $morceaux[] = $lien === null
            ? '<span class="font-medium text-fg" aria-current="page">' . e($libelle) . '</span>'
            : '<a href="' . e($lien) . '">' . e($libelle) . '</a>';
    }

    return '<nav aria-label="Fil d\'Ariane" class="breadcrumb anim-entree">' . implode(icone('chevron'), $morceaux) . '</nav>';
}

/** Taille lisible d'un fichier : 2 048 → « 2 Ko », 3 500 000 → « 3,3 Mo ». */
function taille_fichier(int $octets): string
{
    if ($octets < 1024) {
        return $octets . ' o';
    }
    if ($octets < 1024 * 1024) {
        return round($octets / 1024) . ' Ko';
    }

    return number_format($octets / (1024 * 1024), 1, ',', ' ') . ' Mo';
}
