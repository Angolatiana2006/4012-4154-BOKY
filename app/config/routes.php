<?php

use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Controller\RegisterController;
use App\Controller\AdminUserController; // <-- Ajoute cette ligne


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
Flight::route('GET /catalogue', function() {
    $db = Flight::db();
    $books = $db->fetchAll("SELECT b.*, a.nom AS auteur_nom FROM books b JOIN auteurs a ON b.auteur_id = a.id");
    Flight::render('client/catalogue.twig', ['books' => $books]);
});