<?php
/**
 * L'Inventaire — Intranet : tableau de bord (tous les employés connectés).
 *
 * Chaque rôle voit d'abord ce qu'il a à faire (docs/navigation.md, section 2) :
 *   RES : commandes demandées à valider + pièces en stock bas
 *   ATL : commandes validées à lancer + commandes en préparation à contrôler
 *   ACC : lots contrôlés prêts à remettre (+ recherche d'un lot par son code)
 *   ADM : tout, plus les dernières lignes du journal
 * On ne charge que les données dont le rôle a besoin.
 */

declare(strict_types=1);

/** GET ?route=dashboard.index */
function dashboard_index(): void
{
    $commandes = new CommandeModel();
    $admin = a_le_role(['ADM']);

    $donnees = [
        'titre'    => 'Tableau de bord',
        'employe'  => employe_connecte(),
        'compte'   => $commandes->compterParStatut(),
        'aValider' => null, 'aLancer' => null, 'aControler' => null, 'aRemettre' => null,
        'alertes'  => null, 'journal' => null,
    ];

    if ($admin || a_le_role(['RES'])) {
        $donnees['aValider'] = $commandes->findAllAvecDetails('demandee');
        $donnees['alertes'] = array_values(array_filter(
            (new ElementModel())->findAllAvecStock(),
            static fn (array $el): bool => $el['alerte']
        ));
    }
    if ($admin || a_le_role(['ATL'])) {
        $donnees['aLancer'] = $commandes->findAllAvecDetails('validee');
        $donnees['aControler'] = $commandes->findAllAvecDetails('en_preparation');
    }
    if ($admin || a_le_role(['ACC'])) {
        $donnees['aRemettre'] = $commandes->findAllAvecDetails('controlee');
    }
    if ($admin) {
        $donnees['journal'] = (new JournalModel())->findRecents(8);
    }

    render('intranet/dashboard/index', $donnees);
}
