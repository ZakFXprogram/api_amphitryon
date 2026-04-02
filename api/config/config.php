<?php
/**
 * Configuration de l'application L'Amphitryon
 */

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'amphitryon');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuration JWT
define('JWT_SECRET', 'votre_cle_secrete_jwt_amphitryon_2025');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRATION', 3600 * 8); // 8 heures

// Configuration de l'application
define('APP_NAME', "L'Amphitryon");
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', true);

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=UTF-8');

// Gestion des requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Gestion des erreurs
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Fonction de réponse JSON
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

// Fonction d'erreur JSON
function jsonError($message, $statusCode = 400) {
    jsonResponse(['success' => false, 'error' => $message], $statusCode);
}

// Fonction de succès JSON
function jsonSuccess($data, $message = 'Opération réussie') {
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
}
