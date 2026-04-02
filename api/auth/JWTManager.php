<?php
namespace App\Auth;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

/**
 * Gestionnaire de tokens JWT
 */
class JWTManager
{
    /**
     * Génère un token JWT pour un utilisateur
     */
    public static function generateToken(array $userData): string
    {
        $issuedAt = time();
        $expirationTime = $issuedAt + JWT_EXPIRATION;

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'data' => [
                'id' => $userData['idUtilisateur'],
                'nom' => $userData['nomUtilisateur'],
                'prenom' => $userData['prenomUtilisateur'],
                'role' => $userData['role']
            ]
        ];

        return JWT::encode($payload, JWT_SECRET, JWT_ALGORITHM);
    }

    /**
     * Vérifie et décode un token JWT
     */
    public static function verifyToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key(JWT_SECRET, JWT_ALGORITHM));
            return (array) $decoded->data;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Extrait le token du header Authorization
     */
    public static function getTokenFromHeader(): ?string
    {
        $headers = getallheaders();
        
        if (!isset($headers['Authorization'])) {
            return null;
        }

        $authHeader = $headers['Authorization'];
        
        if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Récupère les données de l'utilisateur authentifié
     */
    public static function getAuthenticatedUser(): ?array
    {
        $token = self::getTokenFromHeader();
        
        if (!$token) {
            return null;
        }

        return self::verifyToken($token);
    }
}
