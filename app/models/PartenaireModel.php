<?php
/**
 * L'Inventaire — Table partenaire (comptes de l'extranet, hors Active Directory).
 */

declare(strict_types=1);

class PartenaireModel extends Model
{
    protected string $table = 'partenaire';
    protected string $primaryKey = 'id_partenaire';
    protected array $colonnes = [
        'organisation', 'prenom', 'nom', 'email', 'mot_de_passe_hash', 'telephone', 'actif',
    ];

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $ligne = $this->query(
            'SELECT * FROM partenaire WHERE email = :email',
            ['email' => $email]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }
}
