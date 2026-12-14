<?php
/**
 * L'Inventaire — Table employe (fiche du personnel, reliée à l'AD par identifiant).
 */

declare(strict_types=1);

class EmployeModel extends Model
{
    protected string $table = 'employe';
    protected string $primaryKey = 'id_employe';
    protected array $colonnes = [
        'code_employe', 'prenom', 'nom', 'fonction', 'identifiant', 'actif',
        'derniere_connexion', 'id_departement', 'id_role',
    ];

    /** Colonnes communes aux requêtes avec rôle et département. */
    private const SELECT_COMPLET =
        'SELECT e.*, r.code_role AS role_code, r.libelle AS role_libelle,
                d.code_departement AS departement_code, d.libelle AS departement_libelle
         FROM employe e
         JOIN role r        ON r.id_role        = e.id_role
         JOIN departement d ON d.id_departement = e.id_departement';

    /**
     * Fiche + rôle et département (utile à la connexion pour la session).
     *
     * @return array<string, mixed>|null
     */
    public function findByIdentifiant(string $identifiant): ?array
    {
        $ligne = $this->query(
            self::SELECT_COMPLET . ' WHERE e.identifiant = :identifiant',
            ['identifiant' => $identifiant]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** @return array<int, array<string, mixed>> */
    public function findAllAvecDepartementEtRole(): array
    {
        return $this->query(
            self::SELECT_COMPLET . ' ORDER BY e.actif DESC, d.code_departement, e.nom, e.prenom'
        )->fetchAll();
    }

    /** Recopie le rôle (groupe AD) et le département (OU AD) lus à la connexion. */
    public function synchroniserDepuisAd(int $id, int $idRole, int $idDepartement): bool
    {
        return $this->update($id, ['id_role' => $idRole, 'id_departement' => $idDepartement]);
    }

    public function majDerniereConnexion(int $id): bool
    {
        return $this->query(
            'UPDATE employe SET derniere_connexion = NOW() WHERE id_employe = :id',
            ['id' => $id]
        )->rowCount() > 0;
    }

    /** Un employé n'est jamais supprimé (historique, journal) : il est désactivé. */
    public function desactiver(int $id): bool
    {
        return $this->update($id, ['actif' => 0]);
    }
}
