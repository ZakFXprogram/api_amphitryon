<?php
namespace App\Controllers;

use App\Models\Database;
use App\Middleware\AuthMiddleware;

/**
 * Controller pour la gestion des affectations (tables aux serveurs)
 */
class AffectationController
{
    /**
     * Liste toutes les affectations
     */
    public function index(): void
    {
        $user = AuthMiddleware::authenticate();

        $date = $_GET['date'] ?? date('Y-m-d');

        if ($user['role'] === 'serveur') {
            // Le serveur ne voit que ses propres affectations
            $affectations = Database::query(
                "SELECT a.*, t.nbPlaces, s.nomService
                 FROM Affectation a
                 JOIN TableRestaurant t ON a.numTable = t.numTable
                 JOIN Service s ON a.idService = s.idService
                 WHERE a.idServeur = ? AND a.dateAffectation = ?
                 ORDER BY s.idService, t.numTable",
                [$user['id'], $date]
            );
        } else {
            $affectations = Database::query(
                "SELECT a.*, t.nbPlaces, s.nomService, u.nomUtilisateur, u.prenomUtilisateur
                 FROM Affectation a
                 JOIN TableRestaurant t ON a.numTable = t.numTable
                 JOIN Service s ON a.idService = s.idService
                 JOIN Utilisateur u ON a.idServeur = u.idUtilisateur
                 WHERE a.dateAffectation = ?
                 ORDER BY s.idService, t.numTable",
                [$date]
            );
        }

        jsonSuccess($affectations);
    }

    /**
     * Liste les affectations pour un service donné
     */
    public function getByService(int $idService): void
    {
        $user = AuthMiddleware::authenticate();

        $date = $_GET['date'] ?? date('Y-m-d');

        if ($user['role'] === 'serveur') {
            $affectations = Database::query(
                "SELECT a.*, t.nbPlaces
                 FROM Affectation a
                 JOIN TableRestaurant t ON a.numTable = t.numTable
                 WHERE a.idServeur = ? AND a.idService = ? AND a.dateAffectation = ?
                 ORDER BY t.numTable",
                [$user['id'], $idService, $date]
            );
        } else {
            $affectations = Database::query(
                "SELECT a.*, t.nbPlaces, u.nomUtilisateur, u.prenomUtilisateur
                 FROM Affectation a
                 JOIN TableRestaurant t ON a.numTable = t.numTable
                 JOIN Utilisateur u ON a.idServeur = u.idUtilisateur
                 WHERE a.idService = ? AND a.dateAffectation = ?
                 ORDER BY t.numTable",
                [$idService, $date]
            );
        }

        jsonSuccess($affectations);
    }

    /**
     * Crée une nouvelle affectation
     */
    public function store(): void
    {
        AuthMiddleware::requireChefSalle();

        $input = json_decode(file_get_contents('php://input'), true);

        $required = ['numTable', 'idServeur', 'idService'];
        foreach ($required as $field) {
            if (!isset($input[$field])) {
                jsonError("Le champ '$field' est requis", 400);
            }
        }

        $date = $input['dateAffectation'] ?? date('Y-m-d');

        // Vérifier que la table n'est pas déjà affectée pour ce service
        $existing = Database::queryOne(
            "SELECT * FROM Affectation 
             WHERE numTable = ? AND idService = ? AND dateAffectation = ?",
            [$input['numTable'], $input['idService'], $date]
        );

        if ($existing) {
            jsonError('Cette table est déjà affectée pour ce service', 409);
        }

        // Vérifier que le serveur existe et a le bon rôle
        $serveur = Database::queryOne(
            "SELECT * FROM Utilisateur WHERE idUtilisateur = ? AND role = 'serveur'",
            [$input['idServeur']]
        );

        if (!$serveur) {
            jsonError('Serveur non trouvé', 404);
        }

        $id = Database::insert(
            "INSERT INTO Affectation (numTable, idServeur, idService, dateAffectation) 
             VALUES (?, ?, ?, ?)",
            [$input['numTable'], $input['idServeur'], $input['idService'], $date]
        );

        jsonSuccess(['idAffectation' => $id], 'Affectation créée avec succès');
    }

    /**
     * Met à jour une affectation
     */
    public function update(int $id): void
    {
        AuthMiddleware::requireChefSalle();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['idServeur'])) {
            jsonError("Le champ 'idServeur' est requis", 400);
        }

        // Vérifier que le serveur existe
        $serveur = Database::queryOne(
            "SELECT * FROM Utilisateur WHERE idUtilisateur = ? AND role = 'serveur'",
            [$input['idServeur']]
        );

        if (!$serveur) {
            jsonError('Serveur non trouvé', 404);
        }

        $affected = Database::execute(
            "UPDATE Affectation SET idServeur = ? WHERE idAffectation = ?",
            [$input['idServeur'], $id]
        );

        if ($affected === 0) {
            jsonError('Affectation non trouvée', 404);
        }

        jsonSuccess(null, 'Affectation mise à jour avec succès');
    }

    /**
     * Supprime une affectation
     */
    public function destroy(int $id): void
    {
        AuthMiddleware::requireChefSalle();

        $affected = Database::execute(
            "DELETE FROM Affectation WHERE idAffectation = ?",
            [$id]
        );

        if ($affected === 0) {
            jsonError('Affectation non trouvée', 404);
        }

        jsonSuccess(null, 'Affectation supprimée avec succès');
    }
}
