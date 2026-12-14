<?php

use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Controller\RegisterController;
use App\Controller\AdminUserController;
use App\Controller\AdminController;
use App\Controller\GestionnaireController;
use App\Controller\BibliothecaireController;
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
Flight::route('GET /forgot-password', [AuthController::class, 'showForgotPassword']);
Flight::route('POST /forgot-password', [AuthController::class, 'sendResetLink']);
Flight::route('GET /reset-password', [AuthController::class, 'showResetForm']);
Flight::route('POST /reset-password', [AuthController::class, 'resetPassword']);
Flight::route('GET /verify-email', [AuthController::class, 'verifyEmail']);
Flight::route('POST /resend-verification', [AuthController::class, 'resendVerification']);

// --- ROUTES ADMIN (role_id = 1) ---
Flight::route('GET /admin', function() {
    AuthMiddleware::requireRole(1);
    $controller = Flight::make(AdminUserController::class);
    $controller->index();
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

Flight::route('GET /admin/dashboard', function() {
    AuthMiddleware::requireRole(1);
    $controller = Flight::make(\App\Controller\AdminController::class);
    $controller->dashboard();
});


Flight::route('GET /admin/commandes', function() {
    AuthMiddleware::requireRole(1);
    $controller = Flight::make(AdminController::class);
    $controller->commandes();
});

Flight::route('GET /admin/journal', function() {
    AuthMiddleware::requireRole(1);
    $controller = Flight::make(AdminController::class);
    $controller->journal();
});



// Gestionnaire (role_id = 2)
Flight::route('GET /gestionnaire', function() {
    AuthMiddleware::requireRole(2);
    $controller = Flight::make(GestionnaireController::class);
    $controller->index();
});

Flight::route('GET /gestionnaire/books/create', function() {
    AuthMiddleware::requireRole(2);
    $controller = Flight::make(GestionnaireController::class);
    $controller->showCreateForm();
});

Flight::route('POST /gestionnaire/books/create', function() {
    AuthMiddleware::requireRole(2);
    $controller = Flight::make(GestionnaireController::class);
    $controller->create();
});

Flight::route('GET /gestionnaire/books/@id/edit', function($id) {
    AuthMiddleware::requireRole(2);
    $controller = Flight::make(GestionnaireController::class);
    $controller->showEditForm($id);
});

Flight::route('POST /gestionnaire/books/@id/edit', function($id) {
    AuthMiddleware::requireRole(2);
    $controller = Flight::make(GestionnaireController::class);
    $controller->update($id);
});

Flight::route('POST /gestionnaire/books/@id/delete', function($id) {
    AuthMiddleware::requireRole(2);
    $controller = Flight::make(GestionnaireController::class);
    $controller->delete($id);
});

// --- ROUTES BIBLIOTHÉCAIRE (role_id = 3) ---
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

// ... (routes existantes)

Flight::route('GET /bibliothecaire/expedier/@id', function($id) {
    AuthMiddleware::requireRole(3);
    $controller = Flight::make(BibliothecaireController::class);
    $controller->expedier($id);
});

// NOUVELLE ROUTE
Flight::route('GET /bibliothecaire/annuler/@id', function($id) {
    AuthMiddleware::requireRole(3);
    $controller = Flight::make(BibliothecaireController::class);
    $controller->annuler($id);
});
Flight::route('GET /bibliothecaire/facture/@id', function($id) {
    AuthMiddleware::requireRole(3);
    $controller = Flight::make(BibliothecaireController::class);
    $controller->showFacture($id);
});


// Routes pour le profil (accessibles à tous les utilisateurs connectés)
Flight::route('GET /profil', function() {
    $auth = Flight::make(\App\Services\Auth::class);
    if (!$auth->isLoggedIn()) {
        Flight::redirect('/login');
        return;
    }
    $controller = Flight::make(\App\Controller\ProfilController::class);
    $controller->index();
});

Flight::route('POST /profil', function() {
    $auth = Flight::make(\App\Services\Auth::class);
    if (!$auth->isLoggedIn()) {
        Flight::redirect('/login');
        return;
    }
    $controller = Flight::make(\App\Controller\ProfilController::class);
    $controller->update();
});

Flight::route('GET /profil/preferences', function() {
    $auth = Flight::make(\App\Services\Auth::class);
    if (!$auth->isLoggedIn()) { Flight::redirect('/login'); return; }
    $controller = Flight::make(\App\Controller\ProfilController::class);
    $controller->showPreferences();
});

Flight::route('POST /profil/preferences', function() {
    $auth = Flight::make(\App\Services\Auth::class);
    if (!$auth->isLoggedIn()) { Flight::redirect('/login'); return; }
    $controller = Flight::make(\App\Controller\ProfilController::class);
    $controller->savePreferences();
});

// --- ROUTES VISITEUR ---
Flight::route('GET /visiteur', [VisiteurController::class, 'index']);
Flight::route('GET /livre/@id', [VisiteurController::class, 'details']);
Flight::route('GET /livre/@id/commander', [VisiteurController::class, 'commande']);
Flight::route('GET /panier', [VisiteurController::class, 'panier']);
Flight::route('GET /panier/supprimer/@id', [VisiteurController::class, 'supprimerDuPanier']);
Flight::route('GET /commander/valider', [VisiteurController::class, 'validerCommande']);
Flight::route('GET /mes-commandes', [VisiteurController::class, 'mesCommandes']);

// Nouvelle route : afficher le détail d'une commande
Flight::route('GET /commande/detail/@id', [VisiteurController::class, 'detailCommande']);

Flight::route('GET /commande/annuler/@id', [VisiteurController::class, 'annulerCommande']);