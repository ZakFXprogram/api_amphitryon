<?php
namespace App\Controllers;

use App\Models\Database;
use App\Middleware\AuthMiddleware;

/**
 * Controller pour la gestion des plats
 */
class PlatController
{
    /**
     * Liste tous les plats
     */
    public function index(): void
    {
        AuthMiddleware::authenticate();

        $categorie = $_GET['categorie'] ?? null;

        if ($categorie) {
            $plats = Database::query(
                "SELECT * FROM Plat WHERE categorie = ? ORDER BY nomPlat",
                [$categorie]
            );
        } else {
            $plats = Database::query("SELECT * FROM Plat ORDER BY categorie, nomPlat");
        }

        jsonSuccess($plats);
    }

    /**
     * Affiche un plat spécifique
     */
    public function show(int $id): void
    {
        AuthMiddleware::authenticate();

        $plat = Database::queryOne(
            "SELECT * FROM Plat WHERE idPlat = ?",
            [$id]
        );

        if (!$plat) {
            jsonError('Plat non trouvé', 404);
        }

        jsonSuccess($plat);
    }

    /**
     * Crée un nouveau plat
     */
    public function store(): void
    {
        AuthMiddleware::requireChefCuisinier();

        $input = json_decode(file_get_contents('php://input'), true);

        $required = ['nomPlat', 'descriptif', 'categorie'];
        foreach ($required as $field) {
            if (!isset($input[$field])) {
                jsonError("Le champ '$field' est requis", 400);
            }
        }

        // Vérification de la catégorie
        $categoriesValides = ['entree', 'plat_principal', 'dessert'];
        if (!in_array($input['categorie'], $categoriesValides)) {
            jsonError('Catégorie invalide. Valeurs acceptées: entree, plat_principal, dessert', 400);
        }

        $id = Database::insert(
            "INSERT INTO Plat (nomPlat, descriptif, categorie) VALUES (?, ?, ?)",
            [$input['nomPlat'], $input['descriptif'], $input['categorie']]
        );

        jsonSuccess(['idPlat' => $id], 'Plat créé avec succès');
    }

    /**
     * Met à jour un plat
     */
    public function update(int $id): void
    {
        AuthMiddleware::requireChefCuisinier();

        $input = json_decode(file_get_contents('php://input'), true);

        // Vérifier que le plat existe
        $plat = Database::queryOne("SELECT * FROM Plat WHERE idPlat = ?", [$id]);
        if (!$plat) {
            jsonError('Plat non trouvé', 404);
        }

        $updates = [];
        $params = [];

        if (isset($input['nomPlat'])) {
            $updates[] = "nomPlat = ?";
            $params[] = $input['nomPlat'];
        }

        if (isset($input['descriptif'])) {
            $updates[] = "descriptif = ?";
            $params[] = $input['descriptif'];
        }

        if (isset($input['categorie'])) {
            $categoriesValides = ['entree', 'plat_principal', 'dessert'];
            if (!in_array($input['categorie'], $categoriesValides)) {
                jsonError('Catégorie invalide', 400);
            }
            $updates[] = "categorie = ?";
            $params[] = $input['categorie'];
        }

        if (empty($updates)) {
            jsonError('Aucun champ à mettre à jour', 400);
        }

        $params[] = $id;
        Database::execute(
            "UPDATE Plat SET " . implode(', ', $updates) . " WHERE idPlat = ?",
            $params
        );

        jsonSuccess(null, 'Plat mis à jour avec succès');
    }

    /**
     * Supprime un plat
     */
    public function destroy(int $id): void
    {
        AuthMiddleware::requireChefCuisinier();

        $affected = Database::execute(
            "DELETE FROM Plat WHERE idPlat = ?",
            [$id]
        );

        if ($affected === 0) {
            jsonError('Plat non trouvé', 404);
        }

        jsonSuccess(null, 'Plat supprimé avec succès');
    }

    /**
     * Liste les propositions de plats (pour un service/date donnés)
     */
    public function getPropositions(): void
    {
        AuthMiddleware::authenticate();

        $idService = $_GET['idService'] ?? null;
        $date = $_GET['date'] ?? date('Y-m-d');

        if ($idService) {
            $propositions = Database::query(
                "SELECT pp.*, p.nomPlat, p.descriptif, p.categorie, s.nomService
                 FROM ProposerPlat pp
                 JOIN Plat p ON pp.idPlat = p.idPlat
                 JOIN Service s ON pp.idService = s.idService
                 WHERE pp.idService = ? AND pp.dateProposition = ?
                 ORDER BY p.categorie, p.nomPlat",
                [$idService, $date]
            );
        } else {
            $propositions = Database::query(
                "SELECT pp.*, p.nomPlat, p.descriptif, p.categorie, s.nomService
                 FROM ProposerPlat pp
                 JOIN Plat p ON pp.idPlat = p.idPlat
                 JOIN Service s ON pp.idService = s.idService
                 WHERE pp.dateProposition = ?
                 ORDER BY s.idService, p.categorie, p.nomPlat",
                [$date]
            );
        }

        jsonSuccess($propositions);
    }

    /**
     * Ajoute un plat proposé pour un service
     */
    public function addProposition(): void
    {
        AuthMiddleware::requireChefCuisinier();

        $input = json_decode(file_get_contents('php://input'), true);

        $required = ['idPlat', 'idService', 'prixVente', 'quantiteProposee'];
        foreach ($required as $field) {
            if (!isset($input[$field])) {
                jsonError("Le champ '$field' est requis", 400);
            }
        }

        $date = $input['dateProposition'] ?? date('Y-m-d');

        // Vérifier si la proposition existe déjà
        $existing = Database::queryOne(
            "SELECT * FROM ProposerPlat WHERE idPlat = ? AND idService = ? AND dateProposition = ?",
            [$input['idPlat'], $input['idService'], $date]
        );

        if ($existing) {
            jsonError('Ce plat est déjà proposé pour ce service à cette date', 409);
        }

        $id = Database::insert(
            "INSERT INTO ProposerPlat (idPlat, idService, dateProposition, prixVente, quantiteProposee) 
             VALUES (?, ?, ?, ?, ?)",
            [$input['idPlat'], $input['idService'], $date, $input['prixVente'], $input['quantiteProposee']]
        );

        jsonSuccess(['idProposition' => $id], 'Plat proposé avec succès');
    }

    /**
     * Met à jour une proposition
     */
    public function updateProposition(int $id): void
    {
        AuthMiddleware::requireChefCuisinier();

        $input = json_decode(file_get_contents('php://input'), true);

        $updates = [];
        $params = [];

        if (isset($input['prixVente'])) {
            $updates[] = "prixVente = ?";
            $params[] = $input['prixVente'];
        }

        if (isset($input['quantiteProposee'])) {
            $updates[] = "quantiteProposee = ?";
            $params[] = $input['quantiteProposee'];
        }

        if (empty($updates)) {
            jsonError('Aucun champ à mettre à jour', 400);
        }

        $params[] = $id;
        $affected = Database::execute(
            "UPDATE ProposerPlat SET " . implode(', ', $updates) . " WHERE idProposition = ?",
            $params
        );

        if ($affected === 0) {
            jsonError('Proposition non trouvée', 404);
        }

        jsonSuccess(null, 'Proposition mise à jour avec succès');
    }

    /**
     * Retire un plat proposé
     */
    public function removeProposition(int $id): void
    {
        AuthMiddleware::requireChefCuisinier();

        $affected = Database::execute(
            "DELETE FROM ProposerPlat WHERE idProposition = ?",
            [$id]
        );

        if ($affected === 0) {
            jsonError('Proposition non trouvée', 404);
        }

        jsonSuccess(null, 'Plat retiré de la proposition');
    }

    /**
     * Affiche les disponibilités (quantités disponibles et vendues)
     */
    public function getDisponibilites(): void
    {
        AuthMiddleware::authenticate();

        $date = $_GET['date'] ?? date('Y-m-d');
        $idService = $_GET['idService'] ?? null;

        $sql = "SELECT 
                    pp.idProposition,
                    p.idPlat,
                    p.nomPlat,
                    p.categorie,
                    s.idService,
                    s.nomService,
                    pp.quantiteProposee,
                    pp.prixVente,
                    COALESCE(SUM(lc.quantite), 0) as quantiteVendue,
                    (pp.quantiteProposee - COALESCE(SUM(lc.quantite), 0)) as quantiteDisponible
                FROM ProposerPlat pp
                JOIN Plat p ON pp.idPlat = p.idPlat
                JOIN Service s ON pp.idService = s.idService
                LEFT JOIN LigneCommande lc ON pp.idProposition = lc.idProposition
                LEFT JOIN Commande c ON lc.idCommande = c.idCommande AND DATE(c.heureCommande) = pp.dateProposition
                WHERE pp.dateProposition = ?";
        
        $params = [$date];

        if ($idService) {
            $sql .= " AND pp.idService = ?";
            $params[] = $idService;
        }

        $sql .= " GROUP BY pp.idProposition ORDER BY s.idService, p.categorie, p.nomPlat";

        $disponibilites = Database::query($sql, $params);
        jsonSuccess($disponibilites);
    }
}
