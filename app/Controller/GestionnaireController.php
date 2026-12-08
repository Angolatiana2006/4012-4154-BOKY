<?php
namespace App\Controller;
use Flight;

class GestionnaireController {
    public function index() {
        Flight::render('gestionnaire/accueilGestionnaire.twig');
    }
}