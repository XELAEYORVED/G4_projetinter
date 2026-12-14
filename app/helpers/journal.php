<?php
/**
 * L'Inventaire — Journalisation des actions critiques de l'utilisateur connecté.
 */

declare(strict_types=1);

/**
 * Ajoute une ligne au journal au nom de l'employé (ou du partenaire) connecté.
 *
 * @param string $action ex. COMMANDE_VALIDER
 * @param string $cible  ex. commande#12
 */
function journaliser(string $action, string $cible, ?string $details = null): void
{
    $employe = employe_connecte();
    $partenaire = partenaire_connecte();

    (new JournalModel())->ajouter(
        $action,
        $cible,
        ip_client(),
        $employe['id'] ?? null,
        $employe === null ? ($partenaire['id'] ?? null) : null,
        $details
    );
}
