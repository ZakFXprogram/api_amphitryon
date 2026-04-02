<?php
namespace App\Middleware;

use App\Auth\JWTManager;

/**
 * Middleware d'authentification
 */
class AuthMiddleware
{
    /**
     * Vérifie que l'utilisateur est authentifié
     */
    public static function authenticate(): array
    {
        $user = JWTManager::getAuthenticatedUser();

        if (!$user) {
            jsonError('Token invalide ou expiré', 401);
        }

        return $user;
    }

    /**
     * Vérifie que l'utilisateur a un rôle spécifique
     */
    public static function requireRole(string|array $roles): array
    {
        $user = self::authenticate();

        if (is_string($roles)) {
            $roles = [$roles];
        }

        // L'admin a accès à tout
        if ($user['role'] === 'admin') {
            return $user;
        }

        if (!in_array($user['role'], $roles)) {
            jsonError('Accès non autorisé pour ce rôle', 403);
        }

        return $user;
    }

    /**
     * Vérifie que l'utilisateur est chef de salle
     */
    public static function requireChefSalle(): array
    {
        return self::requireRole(['chef_salle', 'admin']);
    }

    /**
     * Vérifie que l'utilisateur est chef cuisinier
     */
    public static function requireChefCuisinier(): array
    {
        return self::requireRole(['chef_cuisinier', 'admin']);
    }

    /**
     * Vérifie que l'utilisateur est serveur
     */
    public static function requireServeur(): array
    {
        return self::requireRole(['serveur', 'admin']);
    }

    /**
     * Vérifie que l'utilisateur est admin
     */
    public static function requireAdmin(): array
    {
        return self::requireRole('admin');
    }
}
