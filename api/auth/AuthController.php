<?php
namespace App\Auth;

use App\Models\Database;

/**
 * Controller d'authentification
 */
class AuthController
{
    /**
     * Connexion d'un utilisateur
     */
    public function login(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['login']) || !isset($input['password'])) {
            jsonError('Login et mot de passe requis', 400);
        }

        $login = $input['login'];
        $password = $input['password'];

        // Recherche de l'utilisateur
        $user = Database::queryOne(
            "SELECT * FROM Utilisateur WHERE loginUtilisateur = ?",
            [$login]
        );

        if (!$user) {
            jsonError('Identifiants incorrects', 401);
        }

        // Vérification du mot de passe
        if (!password_verify($password, $user['mdpUtilisateur'])) {
            jsonError('Identifiants incorrects', 401);
        }

        // Génération du token
        $token = JWTManager::generateToken($user);

        jsonSuccess([
            'token' => $token,
            'user' => [
                'id' => $user['idUtilisateur'],
                'nom' => $user['nomUtilisateur'],
                'prenom' => $user['prenomUtilisateur'],
                'role' => $user['role']
            ],
            'expires_in' => JWT_EXPIRATION
        ], 'Connexion réussie');
    }

    /**
     * Inscription d'un nouvel utilisateur (réservé admin)
     */
    public function register(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $required = ['login', 'password', 'nom', 'prenom', 'role'];
        foreach ($required as $field) {
            if (!isset($input[$field])) {
                jsonError("Le champ '$field' est requis", 400);
            }
        }

        // Vérification du rôle
        $rolesValides = ['serveur', 'chef_cuisinier', 'chef_salle', 'admin'];
        if (!in_array($input['role'], $rolesValides)) {
            jsonError('Rôle invalide', 400);
        }

        // Vérification si le login existe déjà
        $existing = Database::queryOne(
            "SELECT idUtilisateur FROM Utilisateur WHERE loginUtilisateur = ?",
            [$input['login']]
        );

        if ($existing) {
            jsonError('Ce login est déjà utilisé', 409);
        }

        // Hachage du mot de passe
        $hashedPassword = password_hash($input['password'], PASSWORD_DEFAULT);

        // Insertion de l'utilisateur
        $id = Database::insert(
            "INSERT INTO Utilisateur (loginUtilisateur, mdpUtilisateur, nomUtilisateur, prenomUtilisateur, role) 
             VALUES (?, ?, ?, ?, ?)",
            [$input['login'], $hashedPassword, $input['nom'], $input['prenom'], $input['role']]
        );

        jsonSuccess(['id' => $id], 'Utilisateur créé avec succès');
    }

    /**
     * Déconnexion (côté client, suppression du token)
     */
    public function logout(): void
    {
        jsonSuccess(null, 'Déconnexion réussie');
    }

    /**
     * Récupère le profil de l'utilisateur connecté
     */
    public function profile(): void
    {
        $user = JWTManager::getAuthenticatedUser();

        if (!$user) {
            jsonError('Non authentifié', 401);
        }

        $userData = Database::queryOne(
            "SELECT idUtilisateur, loginUtilisateur, nomUtilisateur, prenomUtilisateur, role 
             FROM Utilisateur WHERE idUtilisateur = ?",
            [$user['id']]
        );

        if (!$userData) {
            jsonError('Utilisateur non trouvé', 404);
        }

        jsonSuccess($userData);
    }

    /**
     * Modification du mot de passe
     */
    public function changePassword(): void
    {
        $user = JWTManager::getAuthenticatedUser();

        if (!$user) {
            jsonError('Non authentifié', 401);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['current_password']) || !isset($input['new_password'])) {
            jsonError('Mot de passe actuel et nouveau mot de passe requis', 400);
        }

        // Vérification du mot de passe actuel
        $userData = Database::queryOne(
            "SELECT mdpUtilisateur FROM Utilisateur WHERE idUtilisateur = ?",
            [$user['id']]
        );

        if (!password_verify($input['current_password'], $userData['mdpUtilisateur'])) {
            jsonError('Mot de passe actuel incorrect', 401);
        }

        // Mise à jour du mot de passe
        $hashedPassword = password_hash($input['new_password'], PASSWORD_DEFAULT);
        Database::execute(
            "UPDATE Utilisateur SET mdpUtilisateur = ? WHERE idUtilisateur = ?",
            [$hashedPassword, $user['id']]
        );

        jsonSuccess(null, 'Mot de passe modifié avec succès');
    }
}
