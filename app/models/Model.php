<?php
/**
 * L'Inventaire — Classe mère de tous les modèles (une classe fille par table).
 *
 * Elle fournit le CRUD générique en requêtes préparées. Une classe fille
 * déclare seulement sa table, sa clé primaire et ses colonnes modifiables :
 *
 *   class ElementModel extends Model
 *   {
 *       protected string $table      = 'element';
 *       protected string $primaryKey = 'id_element';
 *       protected array  $colonnes   = ['code_element', 'libelle', 'unites_en_reserve'];
 *   }
 *
 *   $elements = (new ElementModel())->findAll('libelle');
 */

declare(strict_types=1);

abstract class Model
{
    /** Connexion partagée fournie par Database. */
    protected PDO $db;

    /** Nom de la table SQL (défini par la classe fille). */
    protected string $table;

    /** Nom de la clé primaire (défini par la classe fille). */
    protected string $primaryKey;

    /**
     * Colonnes autorisées en écriture par create() et update() : liste blanche.
     * La clé primaire (AUTO_INCREMENT) n'en fait pas partie.
     *
     * @var string[]
     */
    protected array $colonnes = [];

    /** Format autorisé pour un nom de table ou de colonne. */
    private const IDENTIFIANT = '/^[a-z_][a-z0-9_]*$/';

    public function __construct()
    {
        // Les noms de table et de colonnes sont insérés dans le SQL (ils ne peuvent
        // pas être des paramètres préparés) : on vérifie leur format une fois ici.
        if (!isset($this->table, $this->primaryKey)) {
            throw new LogicException(static::class . ' doit définir $table et $primaryKey.');
        }
        foreach ([$this->table, $this->primaryKey, ...$this->colonnes] as $nom) {
            if (!preg_match(self::IDENTIFIANT, $nom)) {
                throw new LogicException(static::class . " : identifiant SQL invalide « $nom ».");
            }
        }

        $this->db = Database::getConnection();
    }

    // -----------------------------------------------------------------
    // CRUD générique
    // -----------------------------------------------------------------

    /**
     * Toutes les lignes de la table.
     *
     * @param string $orderBy ex. "nom", "nom ASC, prenom", "date_ajout DESC".
     *                        Seules les colonnes de la table sont acceptées.
     * @return array<int, array<string, mixed>>
     */
    public function findAll(string $orderBy = ''): array
    {
        $sql = "SELECT * FROM `{$this->table}`";
        if ($orderBy !== '') {
            $sql .= ' ORDER BY ' . $this->construireOrderBy($orderBy);
        }

        return $this->query($sql)->fetchAll();
    }

    /**
     * Une ligne par sa clé primaire, ou null si elle n'existe pas.
     *
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $ligne = $this->query(
            "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id",
            ['id' => $id]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Insère une ligne et retourne son identifiant.
     * Les clés de $data qui ne sont pas dans $colonnes sont ignorées.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $data = $this->filtrer($data);
        if ($data === []) {
            throw new InvalidArgumentException('Aucune colonne valide à insérer dans ' . $this->table . '.');
        }

        $colonnes = '`' . implode('`, `', array_keys($data)) . '`';
        $marqueurs = ':' . implode(', :', array_keys($data));

        $this->query("INSERT INTO `{$this->table}` ($colonnes) VALUES ($marqueurs)", $data);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Modifie une ligne. Retourne true si la ligne existe
     * (même si les nouvelles valeurs sont identiques aux anciennes).
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $data = $this->filtrer($data);
        if ($data === []) {
            throw new InvalidArgumentException('Aucune colonne valide à modifier dans ' . $this->table . '.');
        }

        $affectations = implode(', ', array_map(
            static fn (string $col): string => "`$col` = :$col",
            array_keys($data)
        ));

        // Le marqueur de l'identifiant ne peut pas entrer en conflit avec une colonne :
        // les noms de colonnes ne commencent jamais par deux soulignés.
        $requete = $this->query(
            "UPDATE `{$this->table}` SET $affectations WHERE `{$this->primaryKey}` = :__id",
            [...$data, '__id' => $id]
        );

        return $requete->rowCount() > 0 || $this->findById($id) !== null;
    }

    /**
     * Supprime une ligne. Retourne false si elle n'existait pas.
     * Une PDOException est levée si une clé étrangère l'interdit (ON DELETE RESTRICT).
     */
    public function delete(int $id): bool
    {
        return $this->query(
            "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = :id",
            ['id' => $id]
        )->rowCount() > 0;
    }

    /** Nombre total de lignes de la table. */
    public function count(): int
    {
        return (int) $this->query("SELECT COUNT(*) FROM `{$this->table}`")->fetchColumn();
    }

    // -----------------------------------------------------------------
    // Outils pour les classes filles
    // -----------------------------------------------------------------

    /**
     * Garde uniquement les clés présentes dans $colonnes (liste blanche) :
     * un champ ajouté dans un formulaire ne peut pas modifier une autre colonne.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function filtrer(array $data): array
    {
        return array_intersect_key($data, array_flip($this->colonnes));
    }

    /**
     * Prépare et exécute une requête. TOUTES les valeurs passent par $params,
     * jamais par concaténation dans $sql.
     *
     * @param array<string|int, mixed> $params
     */
    protected function query(string $sql, array $params = []): PDOStatement
    {
        $requete = $this->db->prepare($sql);
        $requete->execute($params);

        return $requete;
    }

    /**
     * Transforme "nom ASC, prenom" en "`nom` ASC, `prenom` ASC" après vérification :
     * chaque colonne doit appartenir à la table.
     */
    private function construireOrderBy(string $orderBy): string
    {
        $autorisees = [$this->primaryKey, ...$this->colonnes];
        $morceaux = [];

        foreach (explode(',', $orderBy) as $morceau) {
            if (!preg_match('/^\s*([a-z_][a-z0-9_]*)(?:\s+(ASC|DESC))?\s*$/i', $morceau, $m)
                || !in_array($m[1], $autorisees, true)) {
                throw new InvalidArgumentException("Tri invalide pour {$this->table} : « $morceau ».");
            }
            $morceaux[] = "`{$m[1]}` " . strtoupper($m[2] ?? 'ASC');
        }

        return implode(', ', $morceaux);
    }
}
