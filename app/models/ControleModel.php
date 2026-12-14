<?php
/**
 * L'Inventaire — Table controle : contrôle qualité d'un lot avant sa remise.
 * Création via CommandeModel::enregistrerControle() (dans la même transaction que le statut).
 */

declare(strict_types=1);

class ControleModel extends Model
{
    protected string $table      = 'controle';
    protected string $primaryKey = 'id_controle';
    protected array  $colonnes   = [
        'date_controle', 'nb_boites_controlees', 'nb_boites_conformes', 'resultat', 'remarque',
        'id_commande', 'id_employe',
    ];
}
