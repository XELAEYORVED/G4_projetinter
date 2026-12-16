<?php
/**
 * L'Inventaire — Table departement (ACC, ATL, RES = OU de l'Active Directory).
 */

declare(strict_types=1);

class DepartementModel extends Model
{
    protected string $table = 'departement';
    protected string $primaryKey = 'id_departement';
    protected array $colonnes = ['code_departement', 'libelle', 'ou_ad'];

    /** @return array<string, mixed>|null */
    public function findByCode(string $code): ?array
    {
        $ligne = $this->query(
            'SELECT * FROM departement WHERE code_departement = :code',
            ['code' => $code]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Département correspondant à une OU de l'AD.
     * Accepte l'OU seule ("OU=Assemblage,DC=inventaire,DC=lan")
     * ou le DN complet d'un utilisateur ("CN=Jonas Rolin,OU=Assemblage,…") :
     * on cherche le département dont l'OU termine ce DN.
     *
     * @return array<string, mixed>|null
     */
    public function findByOuAd(string $ou): ?array
    {
        $ligne = $this->query(
            "SELECT * FROM departement
             WHERE :dn = ou_ad OR :dn_suffixe LIKE CONCAT('%,', ou_ad)
             ORDER BY CHAR_LENGTH(ou_ad) DESC
             LIMIT 1",
            ['dn' => $ou, 'dn_suffixe' => $ou]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }
}
