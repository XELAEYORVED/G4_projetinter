<?php
/**
 * L'Inventaire — Intranet : modèles de boîte (lecture seule, tous les employés).
 *
 * Répond à la question du CDC : « combien de boîtes peut-on encore faire, et quelle pièce bloque ? »
 * La composition des modèles vient du client (CSV) : pas de création ni de modification ici.
 */

declare(strict_types=1);

/** GET ?route=modele.index — les jeux avec leurs boîtes possibles et leur pièce limitante. */
function modele_index(): void
{
    render('intranet/modele/index', [
        'titre'   => 'Modèles de boîte',
        'modeles' => (new ModeleModel())->findAllAvecBoitesPossibles(),
    ]);
}
