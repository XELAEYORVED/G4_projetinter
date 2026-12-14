<?php
/**
 * L'Inventaire — Table role (niveau de droits = groupe de l'Active Directory).
 */

declare(strict_types=1);

class RoleModel extends Model
{
    protected string $table = 'role';
    protected string $primaryKey = 'id_role';
    protected array $colonnes = ['code_role', 'libelle', 'groupe_ad'];

    /** Priorité quand un employé est dans plusieurs groupes : le plus élevé gagne. */
    private const PRIORITE = ['ADM', 'RES', 'ATL', 'ACC'];

    /**
     * Rôle le plus élevé parmi les groupes AD d'un employé.
     * Accepte les noms courts ("GG_Inventaire_Atelier") ou les DN renvoyés par
     * l'attribut memberOf ("CN=GG_Inventaire_Atelier,OU=Groupes,DC=…").
     *
     * @param string[] $groupes
     * @return array<string, mixed>|null null si aucun groupe de l'application
     */
    public function findByGroupeAd(array $groupes): ?array
    {
        $noms = [];
        foreach ($groupes as $groupe) {
            $noms[] = preg_match('/^CN=([^,]+)/i', $groupe, $m) ? $m[1] : $groupe;
        }
        $noms = array_values(array_unique($noms));
        if ($noms === []) {
            return null;
        }

        $marqueursGroupes = $this->marqueurs('g', count($noms));
        $marqueursPriorite = $this->marqueurs('p', count(self::PRIORITE));

        $params = array_combine(array_map(fn ($i) => "g$i", array_keys($noms)), $noms)
                + array_combine(array_map(fn ($i) => "p$i", array_keys(self::PRIORITE)), self::PRIORITE);

        $ligne = $this->query(
            "SELECT * FROM role
             WHERE groupe_ad IN ($marqueursGroupes)
             ORDER BY FIELD(code_role, $marqueursPriorite)
             LIMIT 1",
            $params
        )->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** @return array<string, mixed>|null */
    public function findByCode(string $code): ?array
    {
        $ligne = $this->query('SELECT * FROM role WHERE code_role = :code', ['code' => $code])->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** ":g0, :g1, :g2" */
    private function marqueurs(string $prefixe, int $nombre): string
    {
        return implode(', ', array_map(fn ($i) => ":$prefixe$i", range(0, $nombre - 1)));
    }
}
