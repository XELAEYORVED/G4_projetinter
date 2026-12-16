<?php
/**
 * L'Inventaire — Table journal (actions critiques). Ajout seul : ni modification ni suppression.
 */

declare(strict_types=1);

class JournalModel extends Model
{
    protected string $table = 'journal';
    protected string $primaryKey = 'id_journal';
    protected array $colonnes = [
        'action', 'cible', 'adresse_ip', 'details', 'id_employe', 'id_partenaire',
    ];

    /**
     * Ajoute une ligne. L'auteur est un employé OU un partenaire (ou personne).
     */
    public function ajouter(
        string $action,
        string $cible,
        string $ip,
        ?int $idEmploye = null,
        ?int $idPartenaire = null,
        ?string $details = null
    ): int {
        if ($idEmploye !== null && $idPartenaire !== null) {
            throw new InvalidArgumentException('Une action du journal a un seul auteur : employé ou partenaire.');
        }

        return $this->create([
            'action'        => mb_substr($action, 0, 50),
            'cible'         => mb_substr($cible, 0, 100),
            'adresse_ip'    => mb_substr($ip, 0, 45),
            'details'       => $details,
            'id_employe'    => $idEmploye,
            'id_partenaire' => $idPartenaire,
        ]);
    }

    /**
     * Dernières actions, avec le nom de l'auteur.
     *
     * @param array{action?: string, id_employe?: int, date_debut?: string, date_fin?: string} $filtres
     * @return array<int, array<string, mixed>>
     */
    public function findRecents(int $limite = 100, array $filtres = []): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filtres['action'])) {
            $conditions[] = 'j.action = :action';
            $params['action'] = $filtres['action'];
        }
        if (!empty($filtres['id_employe'])) {
            $conditions[] = 'j.id_employe = :id_employe';
            $params['id_employe'] = (int) $filtres['id_employe'];
        }
        if (!empty($filtres['date_debut'])) {
            $conditions[] = 'j.date_action >= :date_debut';
            $params['date_debut'] = $filtres['date_debut'] . ' 00:00:00';
        }
        if (!empty($filtres['date_fin'])) {
            $conditions[] = 'j.date_action <= :date_fin';
            $params['date_fin'] = $filtres['date_fin'] . ' 23:59:59';
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $limite = max(1, min($limite, 1000));   // entier borné : sûr à écrire dans le SQL

        return $this->query(
            "SELECT j.*,
                    CONCAT(e.prenom, ' ', e.nom) AS employe_nom,
                    CONCAT(p.prenom, ' ', p.nom, ' (', o.nom, ')') AS partenaire_nom
             FROM journal j
             LEFT JOIN employe e    ON e.id_employe    = j.id_employe
             LEFT JOIN partenaire p ON p.id_partenaire = j.id_partenaire
             LEFT JOIN organisation o ON o.id_organisation = p.id_organisation
             $where
             ORDER BY j.date_action DESC, j.id_journal DESC
             LIMIT $limite",
            $params
        )->fetchAll();
    }

    /** @return string[] les types d'action déjà présents (liste du filtre) */
    public function findActions(): array
    {
        return $this->query('SELECT DISTINCT action FROM journal ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Nombre d'échecs de connexion pour ce login pendant les dernières $secondes
     * (blocage temporaire contre les attaques par force brute).
     */
    public function compterEchecsRecents(string $login, int $secondes): int
    {
        return (int) $this->query(
            "SELECT COUNT(*) FROM journal
             WHERE action = 'LOGIN_ECHEC'
               AND cible = :login
               AND date_action >= NOW() - INTERVAL :secondes SECOND",
            ['login' => mb_substr($login, 0, 100), 'secondes' => $secondes]
        )->fetchColumn();
    }

    /** Interdit : le journal ne se modifie pas. */
    public function update(int $id, array $data): bool
    {
        throw new LogicException('Le journal est en ajout seul : modification interdite.');
    }

    /** Interdit : le journal ne se supprime pas. */
    public function delete(int $id): bool
    {
        throw new LogicException('Le journal est en ajout seul : suppression interdite.');
    }
}
