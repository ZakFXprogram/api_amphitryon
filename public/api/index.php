<?php
/**
 * Point d'entrée de l'API L'Amphitryon
 */

// Chargement de l'autoloader Composer
require_once __DIR__ . '/../vendor/autoload.php';

// Chargement de la configuration
require_once __DIR__ . '/../api/config/config.php';

// Chargement du routeur
$router = require_once __DIR__ . '/../api/routes/api.php';

// Résolution de la route
$router->resolve();
