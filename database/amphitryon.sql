-- =============================================
-- Base de données L'Amphitryon
-- Script de création des tables
-- Version 1.0.0
-- =============================================

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS amphitryon 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE amphitryon;

-- =============================================
-- Table Utilisateur
-- =============================================
CREATE TABLE IF NOT EXISTS Utilisateur (
    idUtilisateur INT AUTO_INCREMENT PRIMARY KEY,
    loginUtilisateur VARCHAR(50) NOT NULL UNIQUE,
    mdpUtilisateur VARCHAR(255) NOT NULL,
    nomUtilisateur VARCHAR(100) NOT NULL,
    prenomUtilisateur VARCHAR(100) NOT NULL,
    role ENUM('serveur', 'chef_cuisinier', 'chef_salle', 'admin') NOT NULL,
    dateCreation DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login (loginUtilisateur),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- =============================================
-- Table Service (Midi / Soir)
-- =============================================
CREATE TABLE IF NOT EXISTS Service (
    idService INT AUTO_INCREMENT PRIMARY KEY,
    nomService VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- =============================================
-- Table TableRestaurant
-- =============================================
CREATE TABLE IF NOT EXISTS TableRestaurant (
    numTable INT AUTO_INCREMENT PRIMARY KEY,
    nbPlaces INT NOT NULL CHECK (nbPlaces >= 2),
    INDEX idx_places (nbPlaces)
) ENGINE=InnoDB;

-- =============================================
-- Table Plat
-- =============================================
CREATE TABLE IF NOT EXISTS Plat (
    idPlat INT AUTO_INCREMENT PRIMARY KEY,
    nomPlat VARCHAR(150) NOT NULL,
    descriptif TEXT,
    categorie ENUM('entree', 'plat_principal', 'dessert') NOT NULL,
    INDEX idx_categorie (categorie),
    INDEX idx_nom (nomPlat)
) ENGINE=InnoDB;

-- =============================================
-- Table ProposerPlat (Plats proposés pour un service donné)
-- =============================================
CREATE TABLE IF NOT EXISTS ProposerPlat (
    idProposition INT AUTO_INCREMENT PRIMARY KEY,
    idPlat INT NOT NULL,
    idService INT NOT NULL,
    dateProposition DATE NOT NULL,
    prixVente DECIMAL(10, 2) NOT NULL CHECK (prixVente >= 0),
    quantiteProposee INT NOT NULL DEFAULT 0 CHECK (quantiteProposee >= 0),
    FOREIGN KEY (idPlat) REFERENCES Plat(idPlat) ON DELETE CASCADE,
    FOREIGN KEY (idService) REFERENCES Service(idService) ON DELETE CASCADE,
    UNIQUE KEY uk_plat_service_date (idPlat, idService, dateProposition),
    INDEX idx_date (dateProposition),
    INDEX idx_service_date (idService, dateProposition)
) ENGINE=InnoDB;

-- =============================================
-- Table Affectation (Tables affectées aux serveurs)
-- =============================================
CREATE TABLE IF NOT EXISTS Affectation (
    idAffectation INT AUTO_INCREMENT PRIMARY KEY,
    numTable INT NOT NULL,
    idServeur INT NOT NULL,
    idService INT NOT NULL,
    dateAffectation DATE NOT NULL,
    FOREIGN KEY (numTable) REFERENCES TableRestaurant(numTable) ON DELETE CASCADE,
    FOREIGN KEY (idServeur) REFERENCES Utilisateur(idUtilisateur) ON DELETE CASCADE,
    FOREIGN KEY (idService) REFERENCES Service(idService) ON DELETE CASCADE,
    UNIQUE KEY uk_table_service_date (numTable, idService, dateAffectation),
    INDEX idx_serveur_date (idServeur, dateAffectation),
    INDEX idx_date (dateAffectation)
) ENGINE=InnoDB;

-- =============================================
-- Table Commande
-- =============================================
CREATE TABLE IF NOT EXISTS Commande (
    idCommande INT AUTO_INCREMENT PRIMARY KEY,
    numTable INT NOT NULL,
    idServeur INT NOT NULL,
    heureCommande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    etatCommande ENUM('en_cours', 'terminee', 'reglee') NOT NULL DEFAULT 'en_cours',
    FOREIGN KEY (numTable) REFERENCES TableRestaurant(numTable),
    FOREIGN KEY (idServeur) REFERENCES Utilisateur(idUtilisateur),
    INDEX idx_table (numTable),
    INDEX idx_serveur (idServeur),
    INDEX idx_date (heureCommande),
    INDEX idx_etat (etatCommande)
) ENGINE=InnoDB;

-- =============================================
-- Table LigneCommande
-- =============================================
CREATE TABLE IF NOT EXISTS LigneCommande (
    idLigne INT AUTO_INCREMENT PRIMARY KEY,
    idCommande INT NOT NULL,
    idProposition INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1 CHECK (quantite > 0),
    commentaire VARCHAR(255),
    etatPlat ENUM('commande', 'servi', 'desservi') NOT NULL DEFAULT 'commande',
    FOREIGN KEY (idCommande) REFERENCES Commande(idCommande) ON DELETE CASCADE,
    FOREIGN KEY (idProposition) REFERENCES ProposerPlat(idProposition),
    INDEX idx_commande (idCommande),
    INDEX idx_etat (etatPlat)
) ENGINE=InnoDB;

-- =============================================
-- Insertion des données initiales
-- =============================================

-- Services (Midi et Soir)
INSERT INTO Service (nomService) VALUES 
('Midi'),
('Soir');

-- Utilisateur admin par défaut (mot de passe: admin123)
INSERT INTO Utilisateur (loginUtilisateur, mdpUtilisateur, nomUtilisateur, prenomUtilisateur, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur', 'System', 'admin');

-- Chef de salle (mot de passe: chefsalle123)
INSERT INTO Utilisateur (loginUtilisateur, mdpUtilisateur, nomUtilisateur, prenomUtilisateur, role) VALUES 
('chefsalle', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Martin', 'Pierre', 'chef_salle');

-- Chef cuisinier (mot de passe: chefcuisine123)
INSERT INTO Utilisateur (loginUtilisateur, mdpUtilisateur, nomUtilisateur, prenomUtilisateur, role) VALUES 
('chefcuisine', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dupont', 'Jacques', 'chef_cuisinier');

-- Serveurs (mot de passe: serveur123)
INSERT INTO Utilisateur (loginUtilisateur, mdpUtilisateur, nomUtilisateur, prenomUtilisateur, role) VALUES 
('serveur1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Durand', 'Marie', 'serveur'),
('serveur2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bernard', 'Luc', 'serveur'),
('serveur3', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Petit', 'Sophie', 'serveur');

-- Tables du restaurant
INSERT INTO TableRestaurant (nbPlaces) VALUES 
(2), (2), (4), (4), (4), (6), (6), (8), (8), (10);

-- Plats - Entrées
INSERT INTO Plat (nomPlat, descriptif, categorie) VALUES 
('Foie gras maison', 'Foie gras mi-cuit fait maison, chutney de figues et pain brioché toasté', 'entree'),
('Salade de chèvre chaud', 'Mesclun, crottin de chèvre rôti au miel, noix et vinaigrette balsamique', 'entree'),
('Soupe à l''oignon gratinée', 'Soupe à l''oignon traditionnelle, croûtons et gruyère fondu', 'entree'),
('Tartare de saumon', 'Saumon frais coupé au couteau, avocat, citron vert et aneth', 'entree'),
('Escargots de Bourgogne', 'Six escargots préparés au beurre persillé', 'entree'),
('Velouté de champignons', 'Velouté crémeux aux champignons de saison et éclats de noisettes', 'entree');

-- Plats - Plats principaux
INSERT INTO Plat (nomPlat, descriptif, categorie) VALUES 
('Magret de canard', 'Magret de canard rôti, sauce aux cerises, pommes sarladaises', 'plat_principal'),
('Bœuf bourguignon', 'Bœuf mijoté au vin rouge de Bourgogne, carottes, champignons et lardons', 'plat_principal'),
('Filet de bar rôti', 'Bar de ligne, risotto aux légumes de saison et émulsion citron', 'plat_principal'),
('Confit de canard', 'Cuisse de canard confite, pommes de terre à la sarladaise', 'plat_principal'),
('Entrecôte grillée', 'Entrecôte de bœuf charolais, sauce au poivre ou béarnaise, frites maison', 'plat_principal'),
('Blanquette de veau', 'Veau mijoté à la crème, riz pilaf et légumes glacés', 'plat_principal'),
('Pavé de saumon', 'Saumon d''Écosse grillé, légumes de saison et beurre blanc', 'plat_principal'),
('Côte de porc fermier', 'Côte de porc fermier, purée maison et jus au thym', 'plat_principal');

-- Plats - Desserts
INSERT INTO Plat (nomPlat, descriptif, categorie) VALUES 
('Crème brûlée', 'Crème brûlée à la vanille de Madagascar', 'dessert'),
('Tarte Tatin', 'Tarte aux pommes caramélisées, crème fraîche', 'dessert'),
('Mousse au chocolat', 'Mousse au chocolat noir 70%, éclats de fèves de cacao', 'dessert'),
('Profiteroles', 'Choux garnis de glace vanille, sauce chocolat chaud', 'dessert'),
('Île flottante', 'Blancs en neige sur crème anglaise, caramel et pralin', 'dessert'),
('Assiette de fromages', 'Sélection de fromages affinés de nos régions', 'dessert'),
('Café gourmand', 'Café accompagné de trois mignardises du chef', 'dessert');

-- =============================================
-- Vues utiles
-- =============================================

-- Vue des plats disponibles aujourd'hui
CREATE OR REPLACE VIEW v_plats_disponibles AS
SELECT 
    pp.idProposition,
    p.idPlat,
    p.nomPlat,
    p.descriptif,
    p.categorie,
    s.idService,
    s.nomService,
    pp.dateProposition,
    pp.prixVente,
    pp.quantiteProposee,
    COALESCE(SUM(lc.quantite), 0) as quantiteVendue,
    (pp.quantiteProposee - COALESCE(SUM(lc.quantite), 0)) as quantiteRestante
FROM ProposerPlat pp
JOIN Plat p ON pp.idPlat = p.idPlat
JOIN Service s ON pp.idService = s.idService
LEFT JOIN LigneCommande lc ON pp.idProposition = lc.idProposition
LEFT JOIN Commande c ON lc.idCommande = c.idCommande 
    AND DATE(c.heureCommande) = pp.dateProposition
GROUP BY pp.idProposition;

-- Vue des commandes du jour avec total
CREATE OR REPLACE VIEW v_commandes_jour AS
SELECT 
    c.idCommande,
    c.numTable,
    t.nbPlaces,
    c.idServeur,
    CONCAT(u.prenomUtilisateur, ' ', u.nomUtilisateur) as nomServeur,
    c.heureCommande,
    c.etatCommande,
    COUNT(lc.idLigne) as nbLignes,
    COALESCE(SUM(lc.quantite * pp.prixVente), 0) as totalCommande
FROM Commande c
JOIN TableRestaurant t ON c.numTable = t.numTable
JOIN Utilisateur u ON c.idServeur = u.idUtilisateur
LEFT JOIN LigneCommande lc ON c.idCommande = lc.idCommande
LEFT JOIN ProposerPlat pp ON lc.idProposition = pp.idProposition
WHERE DATE(c.heureCommande) = CURDATE()
GROUP BY c.idCommande;

-- =============================================
-- Procédures stockées
-- =============================================

DELIMITER //

-- Procédure pour proposer les plats du jour
CREATE PROCEDURE sp_proposer_plats_jour(
    IN p_date DATE,
    IN p_idService INT
)
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_idPlat INT;
    DECLARE v_prix DECIMAL(10,2);
    
    -- Prix par défaut selon catégorie
    DECLARE cur_plats CURSOR FOR 
        SELECT idPlat, 
            CASE categorie 
                WHEN 'entree' THEN 12.00
                WHEN 'plat_principal' THEN 24.00
                WHEN 'dessert' THEN 9.00
            END as prix
        FROM Plat;
    
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN cur_plats;
    
    read_loop: LOOP
        FETCH cur_plats INTO v_idPlat, v_prix;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        -- Insérer si pas déjà proposé
        INSERT IGNORE INTO ProposerPlat (idPlat, idService, dateProposition, prixVente, quantiteProposee)
        VALUES (v_idPlat, p_idService, p_date, v_prix, 20);
    END LOOP;
    
    CLOSE cur_plats;
END //

DELIMITER ;

-- =============================================
-- Données de test (propositions pour aujourd'hui)
-- =============================================

-- Propositions pour le service du midi
INSERT INTO ProposerPlat (idPlat, idService, dateProposition, prixVente, quantiteProposee)
SELECT idPlat, 1, CURDATE(), 
    CASE categorie 
        WHEN 'entree' THEN ROUND(10 + RAND() * 8, 2)
        WHEN 'plat_principal' THEN ROUND(18 + RAND() * 15, 2)
        WHEN 'dessert' THEN ROUND(7 + RAND() * 5, 2)
    END,
    FLOOR(10 + RAND() * 20)
FROM Plat
ON DUPLICATE KEY UPDATE quantiteProposee = quantiteProposee;

-- Propositions pour le service du soir
INSERT INTO ProposerPlat (idPlat, idService, dateProposition, prixVente, quantiteProposee)
SELECT idPlat, 2, CURDATE(), 
    CASE categorie 
        WHEN 'entree' THEN ROUND(12 + RAND() * 10, 2)
        WHEN 'plat_principal' THEN ROUND(22 + RAND() * 18, 2)
        WHEN 'dessert' THEN ROUND(8 + RAND() * 6, 2)
    END,
    FLOOR(15 + RAND() * 25)
FROM Plat
ON DUPLICATE KEY UPDATE quantiteProposee = quantiteProposee;

-- Affectations de test pour aujourd'hui
INSERT INTO Affectation (numTable, idServeur, idService, dateAffectation)
VALUES 
-- Service midi
(1, 4, 1, CURDATE()), (2, 4, 1, CURDATE()), (3, 4, 1, CURDATE()),
(4, 5, 1, CURDATE()), (5, 5, 1, CURDATE()), (6, 5, 1, CURDATE()),
(7, 6, 1, CURDATE()), (8, 6, 1, CURDATE()), (9, 6, 1, CURDATE()), (10, 6, 1, CURDATE()),
-- Service soir
(1, 4, 2, CURDATE()), (2, 4, 2, CURDATE()), (3, 4, 2, CURDATE()),
(4, 5, 2, CURDATE()), (5, 5, 2, CURDATE()), (6, 5, 2, CURDATE()),
(7, 6, 2, CURDATE()), (8, 6, 2, CURDATE()), (9, 6, 2, CURDATE()), (10, 6, 2, CURDATE());

-- =============================================
-- Fin du script
-- =============================================

SELECT 'Base de données amphitryon créée avec succès !' as Message;
SELECT CONCAT('Utilisateurs créés: ', COUNT(*)) as Info FROM Utilisateur;
SELECT CONCAT('Tables créées: ', COUNT(*)) as Info FROM TableRestaurant;
SELECT CONCAT('Plats créés: ', COUNT(*)) as Info FROM Plat;
