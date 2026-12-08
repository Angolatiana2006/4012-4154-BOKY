<?php

use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Controller\RegisterController;
use App\Controller\AdminUserController;
use App\Controller\GestionnaireController;
use App\Controller\BibliothecaireController; // <-- Sans 'u'
use App\Controller\VisiteurController;

// --- ROUTE PAR DÉFAUT ---
Flight::route('GET /', function() {
    Flight::redirect('/login');
});

// --- ROUTES PUBLIQUES ---
Flight::route('GET /login', [AuthController::class, 'showLogin']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('GET /register', [RegisterController::class, 'showRegister']);
Flight::route('POST /register', [RegisterController::class, 'register']);
Flight::route('GET /logout', [AuthController::class, 'logout']);
Flight::route('GET /visiteur', [VisiteurController::class, 'index']);

// --- ROUTES PROTÉGÉES ---

// Admin (role_id = 1)
Flight::route('GET /admin', [AdminUserController::class, 'index']);
Flight::route('GET /admin/dashboard', function() {
    AuthMiddleware::requireRole(1);
    Flight::render('admin/dashboard.twig');
});
Flight::route('GET /admin/users/create', function() {
    AuthMiddleware::requireRole(1);
    $controller = Flight::make(AdminUserController::class);
    $controller->showCreateForm();
});
Flight::route('POST /admin/users/create', function() {
    AuthMiddleware::requireRole(1);
    $controller = Flight::make(AdminUserController::class);
    $controller->create();
});

// Gestionnaire (role_id = 2)
Flight::route('GET /gestionnaire', [GestionnaireController::class, 'index']);
Flight::route('GET /gestionnaire/dashboard', function() {
    AuthMiddleware::requireRole(2);
    Flight::render('gestionnaire/dashboard.twig');
});

// Bibliothécaire (role_id = 3) - SANS 'U'
Flight::route('GET /bibliothecaire', function() {
    AuthMiddleware::requireRole(3);
    $controller = Flight::make(BibliothecaireController::class);
    $controller->index();
});

Flight::route('GET /bibliothecaire/add-order', function() {
    AuthMiddleware::requireRole(3);
    $controller = Flight::make(BibliothecaireController::class);
    $controller->showAddOrder();
});

Flight::route('POST /bibliothecaire/add-order', function() {
    AuthMiddleware::requireRole(3);
    $controller = Flight::make(BibliothecaireController::class);
    $controller->addOrder();
});
Flight::route('GET /bibliothecaire/facture/@id', function($id) {
    AuthMiddleware::requireRole(3);
    $controller = Flight::make(BibliothecaireController::class);
    $controller->showFacture($id);
});

Flight::route('GET /livre/@id', [VisiteurController::class, 'details']);
Flight::route('GET /livre/@id/commander', [VisiteurController::class, 'commande']);
Flight::route('GET /panier', [VisiteurController::class, 'panier']);
Flight::route('GET /panier/supprimer/@id', [VisiteurController::class, 'supprimerDuPanier']);
Flight::route('GET /commander/valider', [VisiteurController::class, 'validerCommande']);
Flight::route('GET /commande/succes', function() {
    Flight::render('visiteur/succesCommande.twig');
});