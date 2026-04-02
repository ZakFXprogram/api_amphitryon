<?php
namespace App\Controllers;

use App\Models\Database;
use App\Middleware\AuthMiddleware;
use App\Auth\JWTManager;

/**
 * Controller pour la gestion des commandes
 */
class CommandeController
{
    /**
     * Liste les commandes
     */
    public function index(): void
    {
        $user = AuthMiddleware::authenticate();

        $date = $_GET['date'] ?? date('Y-m-d');
        $etat = $_GET['etat'] ?? null;

        // Les serveurs ne voient que leurs commandes
        if ($user['role'] === 'serveur') {
            $sql = "SELECT c.*, t.nbPlaces 
                    FROM Commande c
                    JOIN TableRestaurant t ON c.numTable = t.numTable
                    WHERE c.idServeur = ? AND DATE(c.heureCommande) = ?";
            $params = [$user['id'], $date];

            if ($etat) {
                $sql .= " AND c.etatCommande = ?";
                $params[] = $etat;
            }

            $sql .= " ORDER BY c.heureCommande DESC";
            $commandes = Database::query($sql, $params);
        } else {
            $sql = "SELECT c.*, t.nbPlaces, u.nomUtilisateur as nomServeur, u.prenomUtilisateur as prenomServeur
                    FROM Commande c
                    JOIN TableRestaurant t ON c.numTable = t.numTable
                    LEFT JOIN Utilisateur u ON c.idServeur = u.idUtilisateur
                    WHERE DATE(c.heureCommande) = ?";
            $params = [$date];

            if ($etat) {
                $sql .= " AND c.etatCommande = ?";
                $params[] = $etat;
            }

            $sql .= " ORDER BY c.heureCommande DESC";
            $commandes = Database::query($sql, $params);
        }

        jsonSuccess($commandes);
    }

    /**
     * Affiche une commande spécifique avec ses lignes
     */
    public function show(int $id): void
    {
        $user = AuthMiddleware::authenticate();

        $commande = Database::queryOne(
            "SELECT c.*, t.nbPlaces, u.nomUtilisateur as nomServeur, u.prenomUtilisateur as prenomServeur
             FROM Commande c
             JOIN TableRestaurant t ON c.numTable = t.numTable
             LEFT JOIN Utilisateur u ON c.idServeur = u.idUtilisateur
             WHERE c.idCommande = ?",
            [$id]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        // Vérifier que le serveur a le droit de voir cette commande
        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        // Récupérer les lignes de commande
        $lignes = Database::query(
            "SELECT lc.*, p.nomPlat, p.categorie, pp.prixVente
             FROM LigneCommande lc
             JOIN ProposerPlat pp ON lc.idProposition = pp.idProposition
             JOIN Plat p ON pp.idPlat = p.idPlat
             WHERE lc.idCommande = ?
             ORDER BY p.categorie, p.nomPlat",
            [$id]
        );

        $commande['lignes'] = $lignes;

        // Calculer le total
        $total = 0;
        foreach ($lignes as $ligne) {
            $total += $ligne['prixVente'] * $ligne['quantite'];
        }
        $commande['total'] = $total;

        jsonSuccess($commande);
    }

    /**
     * Crée une nouvelle commande
     */
    public function store(): void
    {
        $user = AuthMiddleware::requireServeur();

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['numTable'])) {
            jsonError("Le champ 'numTable' est requis", 400);
        }

        // Vérifier que la table existe
        $table = Database::queryOne(
            "SELECT * FROM TableRestaurant WHERE numTable = ?",
            [$input['numTable']]
        );

        if (!$table) {
            jsonError('Table non trouvée', 404);
        }

        // Vérifier que la table est affectée à ce serveur (si serveur)
        if ($user['role'] === 'serveur') {
            $date = date('Y-m-d');
            $affectation = Database::queryOne(
                "SELECT * FROM Affectation 
                 WHERE numTable = ? AND idServeur = ? AND dateAffectation = ?",
                [$input['numTable'], $user['id'], $date]
            );

            if (!$affectation) {
                jsonError('Cette table ne vous est pas affectée', 403);
            }
        }

        $id = Database::insert(
            "INSERT INTO Commande (numTable, idServeur, heureCommande, etatCommande) 
             VALUES (?, ?, NOW(), 'en_cours')",
            [$input['numTable'], $user['id']]
        );

        jsonSuccess(['idCommande' => $id], 'Commande créée avec succès');
    }

    /**
     * Met à jour une commande
     */
    public function update(int $id): void
    {
        $user = AuthMiddleware::requireServeur();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$id]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        $updates = [];
        $params = [];

        if (isset($input['etatCommande'])) {
            $etatsValides = ['en_cours', 'terminee', 'reglee'];
            if (!in_array($input['etatCommande'], $etatsValides)) {
                jsonError('État invalide', 400);
            }
            $updates[] = "etatCommande = ?";
            $params[] = $input['etatCommande'];
        }

        if (empty($updates)) {
            jsonError('Aucun champ à mettre à jour', 400);
        }

        $params[] = $id;
        Database::execute(
            "UPDATE Commande SET " . implode(', ', $updates) . " WHERE idCommande = ?",
            $params
        );

        jsonSuccess(null, 'Commande mise à jour avec succès');
    }

    /**
     * Supprime une commande
     */
    public function destroy(int $id): void
    {
        $user = AuthMiddleware::requireServeur();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$id]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        if ($commande['etatCommande'] === 'reglee') {
            jsonError('Impossible de supprimer une commande réglée', 400);
        }

        // Supprimer les lignes de commande d'abord
        Database::execute("DELETE FROM LigneCommande WHERE idCommande = ?", [$id]);
        
        Database::execute("DELETE FROM Commande WHERE idCommande = ?", [$id]);

        jsonSuccess(null, 'Commande supprimée avec succès');
    }

    /**
     * Récupère les lignes d'une commande
     */
    public function getLignes(int $id): void
    {
        $user = AuthMiddleware::authenticate();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$id]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        $lignes = Database::query(
            "SELECT lc.*, p.nomPlat, p.categorie, pp.prixVente
             FROM LigneCommande lc
             JOIN ProposerPlat pp ON lc.idProposition = pp.idProposition
             JOIN Plat p ON pp.idPlat = p.idPlat
             WHERE lc.idCommande = ?
             ORDER BY p.categorie, p.nomPlat",
            [$id]
        );

        jsonSuccess($lignes);
    }

    /**
     * Ajoute une ligne à une commande
     */
    public function addLigne(int $id): void
    {
        $user = AuthMiddleware::requireServeur();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$id]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        if ($commande['etatCommande'] === 'reglee') {
            jsonError('Impossible de modifier une commande réglée', 400);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['idProposition']) || !isset($input['quantite'])) {
            jsonError("Les champs 'idProposition' et 'quantite' sont requis", 400);
        }

        // Vérifier que la proposition existe et qu'il reste assez de quantité
        $proposition = Database::queryOne(
            "SELECT pp.*, p.nomPlat FROM ProposerPlat pp 
             JOIN Plat p ON pp.idPlat = p.idPlat 
             WHERE pp.idProposition = ?",
            [$input['idProposition']]
        );

        if (!$proposition) {
            jsonError('Plat non disponible', 404);
        }

        $idLigne = Database::insert(
            "INSERT INTO LigneCommande (idCommande, idProposition, quantite, commentaire, etatPlat) 
             VALUES (?, ?, ?, ?, 'commande')",
            [$id, $input['idProposition'], $input['quantite'], $input['commentaire'] ?? null]
        );

        jsonSuccess(['idLigne' => $idLigne], 'Plat ajouté à la commande');
    }

    /**
     * Met à jour une ligne de commande
     */
    public function updateLigne(int $idCommande, int $idLigne): void
    {
        $user = AuthMiddleware::requireServeur();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$idCommande]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        $updates = [];
        $params = [];

        if (isset($input['quantite'])) {
            $updates[] = "quantite = ?";
            $params[] = $input['quantite'];
        }

        if (isset($input['commentaire'])) {
            $updates[] = "commentaire = ?";
            $params[] = $input['commentaire'];
        }

        if (empty($updates)) {
            jsonError('Aucun champ à mettre à jour', 400);
        }

        $params[] = $idLigne;
        $params[] = $idCommande;

        $affected = Database::execute(
            "UPDATE LigneCommande SET " . implode(', ', $updates) . " WHERE idLigne = ? AND idCommande = ?",
            $params
        );

        if ($affected === 0) {
            jsonError('Ligne non trouvée', 404);
        }

        jsonSuccess(null, 'Ligne mise à jour avec succès');
    }

    /**
     * Supprime une ligne de commande
     */
    public function removeLigne(int $idCommande, int $idLigne): void
    {
        $user = AuthMiddleware::requireServeur();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$idCommande]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        if ($commande['etatCommande'] === 'reglee') {
            jsonError('Impossible de modifier une commande réglée', 400);
        }

        $affected = Database::execute(
            "DELETE FROM LigneCommande WHERE idLigne = ? AND idCommande = ?",
            [$idLigne, $idCommande]
        );

        if ($affected === 0) {
            jsonError('Ligne non trouvée', 404);
        }

        jsonSuccess(null, 'Ligne supprimée avec succès');
    }

    /**
     * Met à jour l'état d'un plat (commandé, servi, desservi)
     */
    public function updateEtatPlat(int $idCommande, int $idLigne): void
    {
        $user = AuthMiddleware::requireServeur();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$idCommande]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['etatPlat'])) {
            jsonError("Le champ 'etatPlat' est requis", 400);
        }

        $etatsValides = ['commande', 'servi', 'desservi'];
        if (!in_array($input['etatPlat'], $etatsValides)) {
            jsonError('État invalide. Valeurs acceptées: commande, servi, desservi', 400);
        }

        $affected = Database::execute(
            "UPDATE LigneCommande SET etatPlat = ? WHERE idLigne = ? AND idCommande = ?",
            [$input['etatPlat'], $idLigne, $idCommande]
        );

        if ($affected === 0) {
            jsonError('Ligne non trouvée', 404);
        }

        jsonSuccess(null, 'État du plat mis à jour');
    }

    /**
     * Enregistre le règlement d'une commande
     */
    public function reglement(int $id): void
    {
        $user = AuthMiddleware::requireServeur();

        $commande = Database::queryOne(
            "SELECT * FROM Commande WHERE idCommande = ?",
            [$id]
        );

        if (!$commande) {
            jsonError('Commande non trouvée', 404);
        }

        if ($user['role'] === 'serveur' && $commande['idServeur'] != $user['id']) {
            jsonError('Accès non autorisé à cette commande', 403);
        }

        if ($commande['etatCommande'] === 'reglee') {
            jsonError('Cette commande est déjà réglée', 400);
        }

        Database::execute(
            "UPDATE Commande SET etatCommande = 'reglee' WHERE idCommande = ?",
            [$id]
        );

        // Calculer le total
        $lignes = Database::query(
            "SELECT lc.quantite, pp.prixVente
             FROM LigneCommande lc
             JOIN ProposerPlat pp ON lc.idProposition = pp.idProposition
             WHERE lc.idCommande = ?",
            [$id]
        );

        $total = 0;
        foreach ($lignes as $ligne) {
            $total += $ligne['quantite'] * $ligne['prixVente'];
        }

        jsonSuccess(['total' => $total], 'Commande réglée avec succès');
    }
}
