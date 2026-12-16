<?php
/**
 * L'Inventaire — Table compte_local (DÉVELOPPEMENT UNIQUEMENT, AUTH_MODE = 'local').
 * En production la table reste vide : les mots de passe sont dans l'AD.
 */

declare(strict_types=1);

class CompteLocalModel extends Model
{
    protected string $table = 'compte_local';
    protected string $primaryKey = 'id_compte';
    protected array $colonnes = ['mot_de_passe_hash', 'id_employe'];

    /** @return array<string, mixed>|null */
    public function findByEmploye(int $idEmploye): ?array
    {
        $ligne = $this->query(
            'SELECT * FROM compte_local WHERE id_employe = :id',
            ['id' => $idEmploye]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }
}
