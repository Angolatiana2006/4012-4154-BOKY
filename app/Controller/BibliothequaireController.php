<?php
namespace App\Controller;
use Flight;

class BibliothequaireController {
    public function index() {
        Flight::render('bibliothequaire/accueilBibliothequaire.twig');
    }
}