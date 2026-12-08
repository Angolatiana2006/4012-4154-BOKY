<?php
namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class VisiteurController {
    
    private SimplePdo $db;
    private Engine $app;

    
    public function __construct(SimplePdo $db, Engine $app)
    {
        $this->db = $db;
        $this->app = $app;
    }

    public function index() {
        try {
            
            $auteurs = $this->db->fetchAll("SELECT id, nom, prenom FROM auteurs");

          
            $auteur_id = $_GET['auteur'] ?? null;
            $prix_filtre = $_GET['prix'] ?? null;

       
            $sql = "SELECT b.*, a.nom AS auteur_nom 
                    FROM books b 
                    JOIN auteurs a ON b.auteur_id = a.id 
                    WHERE 1=1";

            $params = [];

            if ($auteur_id) {
                $sql .= " AND a.id = ?";
                $params[] = $auteur_id;
            }

     
            if ($prix_filtre === 'moins_cher') {
                $sql .= " ORDER BY b.prix ASC";
            } elseif ($prix_filtre === 'plus_cher') {
                $sql .= " ORDER BY b.prix DESC";
            }

    
            $livres = $this->db->fetchAll($sql, $params);

    
            $this->app->render('visiteur/accueil.twig', [
                'livres' => $livres,
                'auteurs' => $auteurs,
                'auteur_actif' => $auteur_id,
                'prix_actif' => $prix_filtre
            ]);
            
        } catch (\Exception $e) {
            die("Erreur de base de données : " . $e->getMessage());
        }
    }
        public function details($id) {
        try {
            
            $sql = "SELECT b.*, a.nom AS auteur_nom, c.nom AS categorie_nom 
                    FROM books b 
                    JOIN auteurs a ON b.auteur_id = a.id 
                    JOIN categories c ON b.categorie_id = c.id
                    WHERE b.id = ?";
                    

            $livre = $this->db->fetchRow($sql, [$id]);

            if (!$livre) {
                $this->app->halt(404, "Livre non trouvé");
            }

            $this->app->render('visiteur/detailsLivre.twig', [
                'livre' => $livre
            ]);
            
        } catch (\Exception $e) {
            die("Erreur de base de données : " . $e->getMessage());
        }
    }

        public function commande($id) {
        try {
            
            $order = $this->db->fetchRow("SELECT id FROM orders WHERE mode_achat = 'en_ligne' AND total = 0 OR id IN (SELECT order_id FROM order_items) ORDER BY id DESC LIMIT 1");
            
           
            $order_id = $order ? $order['id'] : null;

            if (!$order_id) {
                $this->db->runQuery("INSERT INTO orders (total, mode_achat) VALUES (0, 'en_ligne')");
                $order_id = $this->db->lastInsertId();
            }

          
            $item = $this->db->fetchRow(
                "SELECT * FROM order_items WHERE order_id = ? AND book_id = ?", 
                [$order_id, $id]
            );

            $livre = $this->db->fetchRow("SELECT prix FROM books WHERE id = ?", [$id]);

            if ($item) {
              
                $this->db->runQuery(
                    "UPDATE order_items SET quantite = quantite + 1 WHERE id = ?", 
                    [$item['id']]
                );
            } else {
               
                $this->db->runQuery(
                    "INSERT INTO order_items (order_id, book_id, quantite, prix_unitaire_achat) VALUES (?, ?, 1, ?)", 
                    [$order_id, $id, $livre['prix']]
                );
            }

           
            $total = $this->db->fetchRow(
                "SELECT SUM(quantite * prix_unitaire_achat) as total FROM order_items WHERE order_id = ?", 
                [$order_id]
            );
            $this->db->runQuery(
                "UPDATE orders SET total = ? WHERE id = ?", 
                [$total['total'] ?? 0, $order_id]
            );

            $this->app->redirect('/panier');

        } catch (\Exception $e) {
            die("Erreur : " . $e->getMessage());
        }
    }

        public function panier() {
        $panier = [];
        $total = 0;

       
        $order = $this->db->fetchRow("SELECT id, total FROM orders ORDER BY id DESC LIMIT 1");
        
        if ($order) {
            $order_id = $order['id'];
            $total = $order['total'];

  
            $sql = "SELECT oi.id as item_id, oi.quantite, oi.prix_unitaire_achat, b.*, a.nom AS auteur_nom 
                    FROM order_items oi 
                    JOIN books b ON oi.book_id = b.id 
                    JOIN auteurs a ON b.auteur_id = a.id
                    WHERE oi.order_id = ?";
            $panier = $this->db->fetchAll($sql, [$order_id]);
        }

        $this->app->render('visiteur/commande.twig', [
            'panier' => $panier,
            'total' => $total
        ]);
    }

  
        public function supprimerDuPanier($id) {
      
        $order = $this->db->fetchRow("SELECT id FROM orders ORDER BY id DESC LIMIT 1");
        
        if ($order) {
            $order_id = $order['id'];

          
            $this->db->runQuery("DELETE FROM order_items WHERE id = ?", [$id]);

            
            $total = $this->db->fetchRow(
                "SELECT SUM(quantite * prix_unitaire_achat) as total FROM order_items WHERE order_id = ?", 
                [$order_id]
            );
            $this->db->runQuery(
                "UPDATE orders SET total = ? WHERE id = ?", 
                [$total['total'] ?? 0, $order_id]
            );
        }
        
        $this->app->redirect('/panier');
    }

        public function validerCommande() {
     
        $order = $this->db->fetchRow("SELECT id FROM orders ORDER BY id DESC LIMIT 1");
        
        if ($order) {
            $order_id = $order['id'];

          
            $historique = $this->db->fetchRow("SELECT * FROM order_history WHERE order_id = ?", [$order_id]);
            if ($historique) {
                $this->db->runQuery("UPDATE order_history SET status_id = 2 WHERE order_id = ?", [$order_id]);
            } else {
                $this->db->runQuery("INSERT INTO order_history (order_id, status_id) VALUES (?, 2)", [$order_id]);
            }

            
            unset($_SESSION['order_id']);
        }

       
        $this->app->redirect('/commande/succes');
    }
}