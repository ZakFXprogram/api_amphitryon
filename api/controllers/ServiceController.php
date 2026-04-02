<?php
namespace App\Controllers;

use App\Models\Database;
use App\Middleware\AuthMiddleware;

/**
 * Controller pour la gestion des services (midi/soir)
 */
class ServiceController
{
    /**
     * Liste tous les services
     */
    public function index(): void
    {
        AuthMiddleware::authenticate();

        $services = Database::query("SELECT * FROM Service ORDER BY idService");
        jsonSuccess($services);
    }

    /**
     * Affiche un service spécifique
     */
    public function show(int $id): void
    {
        AuthMiddleware::authenticate();

        $service = Database::queryOne(
            "SELECT * FROM Service WHERE idService = ?",
            [$id]
        );

        if (!$service) {
            jsonError('Service non trouvé', 404);
        }

        jsonSuccess($service);
    }

    /**
     * Crée un nouveau service
     */
    public function store(): void
    {
        AuthMiddleware::requireChefSalle();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['nomService'])) {
            jsonError("Le champ 'nomService' est requis", 400);
        }

        $id = Database::insert(
            "INSERT INTO Service (nomService) VALUES (?)",
            [$input['nomService']]
        );

        jsonSuccess(['idService' => $id], 'Service créé avec succès');
    }

    /**
     * Récupère les plats proposés pour un service
     */
    public function getPlats(int $id): void
    {
        AuthMiddleware::authenticate();

        $date = $_GET['date'] ?? date('Y-m-d');

        $plats = Database::query(
            "SELECT pp.*, p.nomPlat, p.descriptif, p.categorie
             FROM ProposerPlat pp
             JOIN Plat p ON pp.idPlat = p.idPlat
             WHERE pp.idService = ? AND pp.dateProposition = ?
             ORDER BY p.categorie, p.nomPlat",
            [$id, $date]
        );

        jsonSuccess($plats);
    }
}
