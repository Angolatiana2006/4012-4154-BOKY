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
}