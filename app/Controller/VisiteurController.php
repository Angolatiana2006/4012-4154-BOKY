<?php
namespace App\Controller;

use Flight;

class VisiteurController {
    public function index() {
        try {
            
            $db = Flight::db();

           
            $stmt = $db->query("SELECT * FROM books");
            
            
            $tousLesLivres = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            
            Flight::render('visiteur/accueil.twig', ['livres' => $tousLesLivres]);
            
        } catch (\Exception $e) {
            
            die("Erreur de base de données : " . $e->getMessage());
        }
    }
}