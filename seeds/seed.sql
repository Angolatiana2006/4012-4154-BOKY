-- Activation des clés étrangères
PRAGMA foreign_keys = ON;

-- 1. Rôles
INSERT INTO roles (nom_role) VALUES 
('admin'), 
('gestionnaire'), 
('bibliothequaire'), 
('visiteur');

-- 2. Statuts de commande
INSERT INTO order_statuses (libelle) VALUES 
('En attente'), 
('Payée'), 
('Expédiée'), 
('Annulée'), 
('Retirée en magasin');

-- 3. Catégories
INSERT INTO categories (nom) VALUES 
('Roman'), 
('Science-Fiction'), 
('Histoire'), 
('Informatique'), 
('Bande Dessinée');

-- 4. Auteurs
INSERT INTO auteurs (nom, prenom, biographie) VALUES 
('Hugo', 'Victor', 'Écrivain français du 19e siècle.'),
('Asimov', 'Isaac', 'Maître de la science-fiction.'),
('Martin', 'George R.R.', 'Auteur de Game of Thrones.'),
('Knuth', 'Donald', 'Pionnier de l''algorithmique.'),
('Uderzo', 'Albert', 'Dessinateur d''Astérix.'),
('Collen', 'Hover', 'Une romancière américaine de romance contemporaine, young adult et thriller psychologique'),
('Florian', 'Dennisson', 'Auteur de polars, thriller suspense jeunesse');

INSERT INTO users (role_id, nom, email, password, telephone, date_creation) VALUES 
(1, 'Alice Admin', 'admin@biblio.com', 'temp', '0102030405', '2025-01-01 09:00:00'),
(2, 'Bob Gestionnaire', 'bob@biblio.com', 'temp', '0203040506', '2025-01-02 10:00:00'),
(3, 'Claire Biblio', 'claire@biblio.com', 'temp', '0304050607', '2025-01-03 11:00:00'),
(3, 'David Biblio', 'david@biblio.com', 'temp', '0405060708', '2025-01-04 14:00:00');

-- 6. Clients
INSERT INTO clients (nom, email, telephone, adresse, date_inscription) VALUES 
('Jean Dupont', 'jean.dupont@email.com', '0601020304', '12 rue de Paris', '2025-02-01 10:00:00'),
('Marie Curie', 'marie.curie@email.com', '0701020304', '5 avenue des Sciences', '2025-02-15 14:30:00'),
('Visiteur Anonyme', NULL, NULL, NULL, NULL),
('Pierre Martin', NULL, NULL, NULL, NULL);

-- 7. Livres (Prix en Ariary - ex: 45 000 Ar)
-- 7. Livres (Prix en Ariary - ex: 45 000 Ar)
INSERT INTO books (categorie_id, auteur_id, titre, description, prix, stock_actuel, image_couverture, date_ajout) VALUES 
(1, 1, 'Les Misérables', 'Un classique de la littérature.', 45000, 50, '/images/miserables.jpeg', '2025-03-01 09:00:00'),
(2, 2, 'Fondation', 'Le premier tome du cycle.', 35000, 30, '/images/fondation.jpeg', '2025-03-01 09:05:00'),
(2, 3, 'Le Trône de Fer', 'L''intégrale de la saga.', 80000, 20, '/images/troneFer.jpeg', '2025-03-01 09:10:00'),
(4, 4, 'The Art of Computer Prog.', 'La bible de l''algorithmique.', 250000, 10, '/images/ArtComputing.jpeg', '2025-03-01 09:15:00'),
(1, 1, 'Notre-Dame de Paris', 'L''histoire de Quasimodo.', 30000, 15, '/images/notreDame.jpeg', '2025-03-01 09:20:00'),
(1, 7, 'Rien que le froid', 'Un thriller au suspense intenable', 20000, 15, '/images/rienQuelefroid.jpg', '2025-03-01 09:20:00');

-- 8. Promotions
INSERT INTO promotions (book_id, pourcentage_reduction, date_debut, date_fin) VALUES 
(1, 20, '2025-12-01 00:00:00', '2025-12-31 23:59:59'),
(3, 10, '2025-12-10 00:00:00', '2026-01-10 23:59:59');

-- 9. Commandes (Totaux en Ariary)
INSERT INTO orders (client_id, user_id, total, mode_achat, date_creation) VALUES 
(1, NULL, 80000, 'en_ligne', '2025-03-10 14:00:00'),      -- 45 000 + 35 000
(NULL, 3, 250000, 'sur_place', '2025-03-11 10:30:00'),   -- 250 000
(2, NULL, 80000, 'en_ligne', '2025-03-12 16:45:00'),     -- 80 000
(3, NULL, 45000, 'en_ligne', '2025-03-13 09:15:00');     -- 45 000

-- 10. Détails des commandes
INSERT INTO order_items (order_id, book_id, quantite, prix_unitaire_achat) VALUES 
(1, 1, 1, 45000),
(1, 2, 1, 35000),
(2, 4, 1, 250000),
(3, 3, 1, 80000),
(4, 1, 1, 45000);

-- 11. Mouvements de stock
INSERT INTO stock_movements (book_id, user_id, type_mouvement, quantite, date_mouvement) VALUES 
(1, 2, 'entree', 50, '2025-03-01 09:00:00'),
(2, 2, 'entree', 30, '2025-03-01 09:05:00'),
(1, 2, 'sortie', 1, '2025-03-10 14:00:00'),
(2, 2, 'sortie', 1, '2025-03-10 14:00:00'),
(4, 2, 'sortie', 1, '2025-03-11 10:30:00'),
(3, 2, 'sortie', 1, '2025-03-12 16:45:00'),
(1, 2, 'sortie', 1, '2025-03-13 09:15:00');

-- 12. Historique des commandes
INSERT INTO order_history (order_id, status_id, changed_by_user_id, date_modification) VALUES 
(1, 1, NULL, '2025-03-10 14:00:00'),  
(1, 2, 2, '2025-03-10 14:05:00'),     
(2, 2, 3, '2025-03-11 10:30:00'),     
(3, 1, NULL, '2025-03-12 16:45:00'),  
(4, 1, NULL, '2025-03-13 09:15:00'),  
(4, 4, 2, '2025-03-13 10:00:00');     

-- 13. Historique des livres
INSERT INTO book_history (book_id, user_id, action, valeur, date_action) VALUES 
(1, 2, 'creation', '{"titre": "Les Misérables", "prix": 45000, "stock": 50}', '2025-03-01 09:00:00'),
(2, 2, 'creation', '{"titre": "Fondation", "prix": 35000, "stock": 30}', '2025-03-01 09:05:00'),
(1, 2, 'modification', '{"prix": 45000}', '2025-03-05 10:00:00'),
(1, 2, 'modification', '{"prix": 40000}', '2025-03-05 10:05:00'),
(1, 2, 'ajout_stock', '{"stock_ajoute": 10, "nouveau_stock": 60}', '2025-03-06 11:00:00');

-- 14. Journal d'audit (Audit Logs)
INSERT INTO audit_logs (user_id, action, cible, detail, ip, date_action) VALUES 
(1, 'LOGIN_FAILED', 'admin@biblio.com', 'Mot de passe incorrect', '192.168.1.10', '2025-03-15 08:30:00'),
(2, 'ROLE_CHANGED', 'user#4', 'client -> gestionnaire', '192.168.1.15', '2025-03-15 09:15:00'),
(1, 'HARD_DELETE_ORDER', 'order#99', 'Commande annulée définitivement', '192.168.1.10', '2025-03-15 10:00:00'),
(NULL, 'LOGIN_FAILED', 'inconnu@test.com', 'Tentative sur un compte inexistant', '45.12.33.1', '2025-03-15 11:45:00'),
(3, 'DELETE_BOOK', 'book#5', 'Livre retiré du catalogue (suppression logique)', '192.168.1.20', '2025-03-16 14:20:00');
