<?php
/**
 * L'Inventaire — Connexion à la base de données.
 *
 * Fournit UNE seule connexion PDO pour toute la requête HTTP (singleton).
 * Utilisée uniquement par la couche Modèle (classe Model et ses filles).
 *
 *   $pdo = Database::getConnection();
 */

declare(strict_types=1);

final class Database
{
    /** Connexion partagée, créée au premier appel de getConnection(). */
    private static ?PDO $instance = null;

    /** Constructeur privé : la classe ne s'instancie pas avec new. */
    private function __construct()
    {
    }

    /** Copie interdite. */
    private function __clone()
    {
    }

    /**
     * Retourne la connexion PDO (la crée au premier appel).
     *
     * @throws RuntimeException si la connexion échoue (message générique,
     *                          le détail est écrit dans le journal d'erreurs PHP)
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    // Toute erreur SQL lève une PDOException
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    // Résultats en tableaux associatifs ['nom' => 'Dupont']
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Vraies requêtes préparées côté MySQL (protection injection SQL)
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    // Entiers et décimaux renvoyés avec leur type, pas en texte
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]);
            } catch (PDOException $e) {
                // On journalise le détail, mais on ne l'affiche jamais à l'utilisateur
                // (il contiendrait l'hôte, l'utilisateur, la base…).
                error_log('[Database] Connexion impossible : ' . $e->getMessage());
                throw new RuntimeException('Connexion à la base de données impossible.');
            }
        }

        return self::$instance;
    }
}
