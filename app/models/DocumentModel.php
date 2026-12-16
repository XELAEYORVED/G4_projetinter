<?php
/**
 * L'Inventaire — Table document : fichiers joints à une commande (PDF, PNG, JPG ; 10 Mo maximum).
 *
 * Le fichier est stocké en base (colonne contenu, LONGBLOB) car l'intranet et l'extranet
 * tournent sur deux serveurs. Les listes ne lisent JAMAIS la colonne contenu (elle peut peser
 * 10 Mo par ligne) : seul findContenu() la lit, au moment du téléchargement.
 *
 * Un document est déposé par un employé OU par un partenaire (exactement un des deux).
 * Le partenaire ne voit que les documents visibles (visible_partenaire = 1) de SES commandes.
 */

declare(strict_types=1);

class DocumentModel extends Model
{
    protected string $table      = 'document';
    protected string $primaryKey = 'id_document';
    protected array  $colonnes   = [
        'titre', 'nom_original', 'contenu', 'type_mime', 'taille', 'visible_partenaire',
        'id_commande', 'id_employe', 'id_partenaire',
    ];

    /** Colonnes lues par les listes et les fiches : tout sauf contenu, plus le nom de l'auteur. */
    private const SELECT_INFOS = "
        SELECT d.id_document, d.titre, d.nom_original, d.type_mime, d.taille, d.visible_partenaire,
               d.depose_le, d.id_commande, d.id_employe, d.id_partenaire,
               CONCAT(e.prenom, ' ', e.nom) AS employe_nom,
               CONCAT(p.prenom, ' ', p.nom) AS partenaire_nom
        FROM document d
        LEFT JOIN employe e    ON e.id_employe    = d.id_employe
        LEFT JOIN partenaire p ON p.id_partenaire = d.id_partenaire";

    /**
     * Tous les documents d'une commande (intranet), les plus récents d'abord.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findDeCommande(int $idCommande): array
    {
        return $this->query(
            self::SELECT_INFOS . ' WHERE d.id_commande = :c ORDER BY d.depose_le DESC, d.id_document DESC',
            ['c' => $idCommande]
        )->fetchAll();
    }

    /**
     * Les documents visibles d'une commande, SEULEMENT si elle appartient à cette organisation (extranet).
     *
     * @return array<int, array<string, mixed>>
     */
    public function findVisiblesDeLOrganisation(int $idCommande, int $idOrganisation): array
    {
        return $this->query(
            self::SELECT_INFOS . '
             JOIN commande c    ON c.id_commande = d.id_commande
             JOIN partenaire cp ON cp.id_partenaire = c.id_partenaire
             WHERE d.id_commande = :c AND cp.id_organisation = :o AND d.visible_partenaire = 1
             ORDER BY d.depose_le DESC, d.id_document DESC',
            ['c' => $idCommande, 'o' => $idOrganisation]
        )->fetchAll();
    }

    /**
     * Informations d'un document (sans le contenu), ou null.
     *
     * @return array<string, mixed>|null
     */
    public function findInfos(int $id): ?array
    {
        $ligne = $this->query(self::SELECT_INFOS . ' WHERE d.id_document = :id', ['id' => $id])->fetch();

        return $ligne === false ? null : $ligne;
    }

    /**
     * Un document SEULEMENT s'il est joint à une commande de cette organisation ET visible par elle.
     * Le filtre est dans la requête : changer l'id dans l'URL ne donne pas accès au document d'une autre.
     *
     * @return array<string, mixed>|null
     */
    public function findPourOrganisation(int $id, int $idOrganisation): ?array
    {
        $ligne = $this->query(
            self::SELECT_INFOS . '
             JOIN commande c    ON c.id_commande = d.id_commande
             JOIN partenaire cp ON cp.id_partenaire = c.id_partenaire
             WHERE d.id_document = :id AND cp.id_organisation = :o AND d.visible_partenaire = 1',
            ['id' => $id, 'o' => $idOrganisation]
        )->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** Le fichier lui-même (octets), ou null. À n'appeler qu'après la vérification des droits. */
    public function findContenu(int $id): ?string
    {
        $contenu = $this->query('SELECT contenu FROM document WHERE id_document = :id', ['id' => $id])->fetchColumn();

        return $contenu === false ? null : (string) $contenu;
    }

    /**
     * Enregistre un fichier déjà vérifié (extension, type réel, taille) et retourne son id.
     * L'auteur est un employé OU un partenaire, jamais les deux.
     */
    public function ajouter(
        int $idCommande,
        string $titre,
        string $nomOriginal,
        string $contenu,
        string $typeMime,
        bool $visiblePartenaire,
        ?int $idEmploye,
        ?int $idPartenaire
    ): int {
        if (($idEmploye === null) === ($idPartenaire === null)) {
            throw new InvalidArgumentException('Un document est déposé par un employé OU par un partenaire.');
        }

        // Requête écrite ici (et pas avec create()) pour envoyer le contenu en PARAM_LOB : données binaires.
        $requete = $this->db->prepare(
            'INSERT INTO document (titre, nom_original, contenu, type_mime, taille, visible_partenaire,
                                   id_commande, id_employe, id_partenaire)
             VALUES (:titre, :nom, :contenu, :mime, :taille, :visible, :commande, :employe, :partenaire)'
        );
        $requete->bindValue('titre', mb_substr($titre, 0, 150));
        $requete->bindValue('nom', mb_substr($nomOriginal, 0, 255));
        $requete->bindValue('contenu', $contenu, PDO::PARAM_LOB);
        $requete->bindValue('mime', $typeMime);
        $requete->bindValue('taille', strlen($contenu), PDO::PARAM_INT);
        $requete->bindValue('visible', $visiblePartenaire ? 1 : 0, PDO::PARAM_INT);
        $requete->bindValue('commande', $idCommande, PDO::PARAM_INT);
        $requete->bindValue('employe', $idEmploye, $idEmploye === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $requete->bindValue('partenaire', $idPartenaire, $idPartenaire === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $requete->execute();

        return (int) $this->db->lastInsertId();
    }

    /** Rend le document visible (ou non) pour le partenaire de la commande. */
    public function changerVisibilite(int $id, bool $visible): void
    {
        // Pas update() : en cas de valeur inchangée, il relirait la ligne entière (contenu compris).
        $this->query('UPDATE document SET visible_partenaire = :v WHERE id_document = :id',
            ['v' => $visible ? 1 : 0, 'id' => $id]);
    }
}
