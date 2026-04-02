<?php
namespace App\Controllers;

use App\Models\Database;
use App\Middleware\AuthMiddleware;

/**
 * Controller pour la gestion des utilisateurs
 */
class UtilisateurController
{
    /**
     * Liste tous les utilisateurs
     */
    public function index(): void
    {
        AuthMiddleware::requireRole(['chef_salle', 'admin']);

        $utilisateurs = Database::query(
            "SELECT idUtilisateur, loginUtilisateur, nomUtilisateur, prenomUtilisateur, role 
             FROM Utilisateur 
             ORDER BY role, nomUtilisateur"
        );

        jsonSuccess($utilisateurs);
    }

    /**
     * Affiche un utilisateur spécifique
     */
    public function show(int $id): void
    {
        AuthMiddleware::requireRole(['chef_salle', 'admin']);

        $utilisateur = Database::queryOne(
            "SELECT idUtilisateur, loginUtilisateur, nomUtilisateur, prenomUtilisateur, role 
             FROM Utilisateur WHERE idUtilisateur = ?",
            [$id]
        );

        if (!$utilisateur) {
            jsonError('Utilisateur non trouvé', 404);
        }

        jsonSuccess($utilisateur);
    }

    /**
     * Met à jour un utilisateur
     */
    public function update(int $id): void
    {
        AuthMiddleware::requireAdmin();

        $input = json_decode(file_get_contents('php://input'), true);

        $updates = [];
        $params = [];

        if (isset($input['nomUtilisateur'])) {
            $updates[] = "nomUtilisateur = ?";
            $params[] = $input['nomUtilisateur'];
        }

        if (isset($input['prenomUtilisateur'])) {
            $updates[] = "prenomUtilisateur = ?";
            $params[] = $input['prenomUtilisateur'];
        }

        if (isset($input['role'])) {
            $rolesValides = ['serveur', 'chef_cuisinier', 'chef_salle', 'admin'];
            if (!in_array($input['role'], $rolesValides)) {
                jsonError('Rôle invalide', 400);
            }
            $updates[] = "role = ?";
            $params[] = $input['role'];
        }

        if (empty($updates)) {
            jsonError('Aucun champ à mettre à jour', 400);
        }

        $params[] = $id;
        $affected = Database::execute(
            "UPDATE Utilisateur SET " . implode(', ', $updates) . " WHERE idUtilisateur = ?",
            $params
        );

        if ($affected === 0) {
            jsonError('Utilisateur non trouvé', 404);
        }

        jsonSuccess(null, 'Utilisateur mis à jour avec succès');
    }

    /**
     * Supprime un utilisateur
     */
    public function destroy(int $id): void
    {
        AuthMiddleware::requireAdmin();

        // Vérifier qu'il reste au moins un admin
        $user = Database::queryOne(
            "SELECT role FROM Utilisateur WHERE idUtilisateur = ?",
            [$id]
        );

        if (!$user) {
            jsonError('Utilisateur non trouvé', 404);
        }

        if ($user['role'] === 'admin') {
            $countAdmins = Database::queryOne(
                "SELECT COUNT(*) as count FROM Utilisateur WHERE role = 'admin'"
            );
            if ($countAdmins['count'] <= 1) {
                jsonError('Impossible de supprimer le dernier administrateur', 400);
            }
        }

        Database::execute("DELETE FROM Utilisateur WHERE idUtilisateur = ?", [$id]);

        jsonSuccess(null, 'Utilisateur supprimé avec succès');
    }

    /**
     * Liste les utilisateurs par rôle
     */
    public function getByRole(string $role): void
    {
        AuthMiddleware::requireRole(['chef_salle', 'admin']);

        $rolesValides = ['serveur', 'chef_cuisinier', 'chef_salle', 'admin'];
        if (!in_array($role, $rolesValides)) {
            jsonError('Rôle invalide', 400);
        }

        $utilisateurs = Database::query(
            "SELECT idUtilisateur, loginUtilisateur, nomUtilisateur, prenomUtilisateur, role 
             FROM Utilisateur 
             WHERE role = ?
             ORDER BY nomUtilisateur",
            [$role]
        );

        jsonSuccess($utilisateurs);
    }
}
