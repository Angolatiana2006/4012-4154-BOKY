<?php

use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Controller\RegisterController;
use App\Controller\AdminUserController; // <-- Ajoute cette ligne
use App\Controller\GestionnaireController; // <-- Ajoute cette ligne
use App\Controller\BibliothequaireController; // <-- Ajoute cette ligne
use App\Controller\VisiteurController;


// Route par défaut (racine du site)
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
Flight::route('GET /admin', [AdminUserController::class, 'index']);
Flight::route('GET /gestionnaire', [GestionnaireController::class, 'index']);
Flight::route('GET /bibliothecaire', [BibliothequaireController::class, 'index']);

// --- ROUTES PROTÉGÉES ---

// Admin (role_id = 1)
Flight::route('GET /admin/dashboard', function() {
    AuthMiddleware::requireRole(1);
    Flight::render('admin/dashboard.twig');
});

// Gestionnaire (role_id = 2)
Flight::route('GET /gestionnaire/dashboard', function() {
    AuthMiddleware::requireRole(2);
    Flight::render('gestionnaire/dashboard.twig');
});

// Bibliothécaire (role_id = 3)
Flight::route('GET /bibliothecaire/dashboard', function() {
    AuthMiddleware::requireRole(3);
    Flight::render('bibliothecaire/dashboard.twig');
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

// --- ROUTES CLIENTS (role_id = 4) ---
