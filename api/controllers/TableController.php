<?php
namespace App\Controllers;

use App\Models\Database;
use App\Middleware\AuthMiddleware;

/**
 * Controller pour la gestion des tables du restaurant
 */
class TableController
{
    /**
     * Liste toutes les tables
     */
    public function index(): void
    {
        AuthMiddleware::authenticate();

        $tables = Database::query("SELECT * FROM TableRestaurant ORDER BY numTable");
        jsonSuccess($tables);
    }

    /**
     * Affiche une table spécifique
     */
    public function show(int $id): void
    {
        AuthMiddleware::authenticate();

        $table = Database::queryOne(
            "SELECT * FROM TableRestaurant WHERE numTable = ?",
            [$id]
        );

        if (!$table) {
            jsonError('Table non trouvée', 404);
        }

        jsonSuccess($table);
    }

    /**
     * Crée une nouvelle table
     */
    public function store(): void
    {
        AuthMiddleware::requireChefSalle();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['nbPlaces']) || $input['nbPlaces'] < 2) {
            jsonError('Le nombre de places doit être au minimum de 2', 400);
        }

        $id = Database::insert(
            "INSERT INTO TableRestaurant (nbPlaces) VALUES (?)",
            [$input['nbPlaces']]
        );

        jsonSuccess(['numTable' => $id], 'Table créée avec succès');
    }

    /**
     * Met à jour une table
     */
    public function update(int $id): void
    {
        AuthMiddleware::requireChefSalle();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['nbPlaces']) || $input['nbPlaces'] < 2) {
            jsonError('Le nombre de places doit être au minimum de 2', 400);
        }

        $affected = Database::execute(
            "UPDATE TableRestaurant SET nbPlaces = ? WHERE numTable = ?",
            [$input['nbPlaces'], $id]
        );

        if ($affected === 0) {
            jsonError('Table non trouvée', 404);
        }

        jsonSuccess(null, 'Table mise à jour avec succès');
    }

    /**
     * Supprime une table
     */
    public function destroy(int $id): void
    {
        AuthMiddleware::requireChefSalle();

        // Vérifier si la table a des commandes en cours
        $commandesEnCours = Database::queryOne(
            "SELECT COUNT(*) as count FROM Commande WHERE numTable = ? AND etatCommande != 'reglee'",
            [$id]
        );

        if ($commandesEnCours && $commandesEnCours['count'] > 0) {
            jsonError('Impossible de supprimer une table avec des commandes en cours', 400);
        }

        $affected = Database::execute(
            "DELETE FROM TableRestaurant WHERE numTable = ?",
            [$id]
        );

        if ($affected === 0) {
            jsonError('Table non trouvée', 404);
        }

        jsonSuccess(null, 'Table supprimée avec succès');
    }
}
