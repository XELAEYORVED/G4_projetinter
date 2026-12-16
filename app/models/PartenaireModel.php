<?php
/**
 * L'Inventaire — Table partenaire : représentants des organisations clientes (extranet).
 *
 * Chaque représentant a un compte AD dans OU=_Externe (groupe GG_externe) ; identifiant = son login AD.
 * Il appartient à UNE organisation : c'est elle qui donne les droits sur les commandes.
 */

declare(strict_types=1);

class PartenaireModel extends Model
{
    protected string $table = 'partenaire';
    protected string $primaryKey = 'id_partenaire';
    protected array $colonnes = [
        'identifiant', 'prenom', 'nom', 'email', 'mot_de_passe_hash', 'telephone', 'actif', 'id_organisation',
    ];

    /**
     * Le représentant et le nom de son organisation, à partir de son login AD.
     *
     * @return array<string, mixed>|null
     */
    public function findByIdentifiant(string $identifiant): ?array
    {
        $ligne = $this->query(
            'SELECT p.*, o.nom AS organisation
             FROM partenaire p
             JOIN organisation o ON o.id_organisation = p.id_organisation
             WHERE p.identifiant = :identifiant',
            ['identifiant' => $identifiant]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }
}
