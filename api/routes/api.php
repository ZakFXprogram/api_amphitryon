<?php
/**
 * Définition des routes de l'API L'Amphitryon
 */

use App\Routes\Router;
use App\Auth\AuthController;
use App\Controllers\TableController;
use App\Controllers\PlatController;
use App\Controllers\ServiceController;
use App\Controllers\CommandeController;
use App\Controllers\AffectationController;
use App\Controllers\UtilisateurController;

$router = new Router();

// ================================
// Routes d'authentification
// ================================
$router->post('/auth/login', [AuthController::class, 'login']);
$router->post('/auth/register', [AuthController::class, 'register']);
$router->post('/auth/logout', [AuthController::class, 'logout']);
$router->get('/auth/profile', [AuthController::class, 'profile']);
$router->put('/auth/password', [AuthController::class, 'changePassword']);

// ================================
// Routes Tables (Chef de salle)
// ================================
$router->get('/tables', [TableController::class, 'index']);
$router->get('/tables/{id}', [TableController::class, 'show']);
$router->post('/tables', [TableController::class, 'store']);
$router->put('/tables/{id}', [TableController::class, 'update']);
$router->delete('/tables/{id}', [TableController::class, 'destroy']);

// ================================
// Routes Plats (Chef cuisinier)
// ================================
$router->get('/plats', [PlatController::class, 'index']);
$router->get('/plats/{id}', [PlatController::class, 'show']);
$router->post('/plats', [PlatController::class, 'store']);
$router->put('/plats/{id}', [PlatController::class, 'update']);
$router->delete('/plats/{id}', [PlatController::class, 'destroy']);

// ================================
// Routes Services
// ================================
$router->get('/services', [ServiceController::class, 'index']);
$router->get('/services/{id}', [ServiceController::class, 'show']);
$router->post('/services', [ServiceController::class, 'store']);
$router->get('/services/{id}/plats', [ServiceController::class, 'getPlats']);

// ================================
// Routes ProposerPlat (Plats proposés pour un service)
// ================================
$router->get('/propositions', [PlatController::class, 'getPropositions']);
$router->post('/propositions', [PlatController::class, 'addProposition']);
$router->put('/propositions/{id}', [PlatController::class, 'updateProposition']);
$router->delete('/propositions/{id}', [PlatController::class, 'removeProposition']);
$router->get('/propositions/disponibilites', [PlatController::class, 'getDisponibilites']);

// ================================
// Routes Affectations (Tables aux serveurs)
// ================================
$router->get('/affectations', [AffectationController::class, 'index']);
$router->get('/affectations/service/{idService}', [AffectationController::class, 'getByService']);
$router->post('/affectations', [AffectationController::class, 'store']);
$router->put('/affectations/{id}', [AffectationController::class, 'update']);
$router->delete('/affectations/{id}', [AffectationController::class, 'destroy']);

// ================================
// Routes Commandes (Serveurs)
// ================================
$router->get('/commandes', [CommandeController::class, 'index']);
$router->get('/commandes/{id}', [CommandeController::class, 'show']);
$router->post('/commandes', [CommandeController::class, 'store']);
$router->put('/commandes/{id}', [CommandeController::class, 'update']);
$router->delete('/commandes/{id}', [CommandeController::class, 'destroy']);

// ================================
// Routes Lignes de commande
// ================================
$router->get('/commandes/{id}/lignes', [CommandeController::class, 'getLignes']);
$router->post('/commandes/{id}/lignes', [CommandeController::class, 'addLigne']);
$router->put('/commandes/{idCommande}/lignes/{idLigne}', [CommandeController::class, 'updateLigne']);
$router->delete('/commandes/{idCommande}/lignes/{idLigne}', [CommandeController::class, 'removeLigne']);

// ================================
// Routes État des plats dans une commande
// ================================
$router->put('/commandes/{idCommande}/lignes/{idLigne}/etat', [CommandeController::class, 'updateEtatPlat']);

// ================================
// Routes Règlement
// ================================
$router->post('/commandes/{id}/reglement', [CommandeController::class, 'reglement']);

// ================================
// Routes Utilisateurs (Admin)
// ================================
$router->get('/utilisateurs', [UtilisateurController::class, 'index']);
$router->get('/utilisateurs/{id}', [UtilisateurController::class, 'show']);
$router->put('/utilisateurs/{id}', [UtilisateurController::class, 'update']);
$router->delete('/utilisateurs/{id}', [UtilisateurController::class, 'destroy']);
$router->get('/utilisateurs/role/{role}', [UtilisateurController::class, 'getByRole']);

// Route racine
$router->get('/', function() {
    jsonSuccess([
        'name' => APP_NAME,
        'version' => APP_VERSION,
        'documentation' => '/index.html'
    ], 'Bienvenue sur l\'API L\'Amphitryon');
});

return $router;
