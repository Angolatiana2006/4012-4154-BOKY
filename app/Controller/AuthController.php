<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\Auth;
use flight\Engine;


class AuthController
{
    private Auth $auth;
    private Engine $app;

    public function __construct(Auth $auth, Engine $app)
    {
        $this->auth = $auth;
        $this->app = $app;
    }

    // Affiche le formulaire de connexion
    public function showLogin()
    {
        $this->app->render('auth/login.twig', ['show_header' => false]);
    }

    
        // Traite la connexion
        // Traite la connexion
    public function login()
    {
        // 1. Récupération robuste des données POST
        $requestData = $this->app->request()->data;
        $email = $requestData->email ?? $requestData['email'] ?? null;
        $password = $requestData->password ?? $requestData['password'] ?? null;

        // 2. On vérifie que les données existent et que l'authentification réussit
        if ($email && $password && $this->auth->login($email, $password)) {
            $user = $this->auth->getUser();
            
            // 3. Redirection selon le rôle
            switch ($user['role_id']) {
                case 1: // Admin
                    $this->app->redirect('/admin/dashboard');
                    break;
                case 2: // Gestionnaire
                    $this->app->redirect('/gestionnaire');
                    break;
                case 3: // Bibliothécaire
                    $this->app->redirect('/bibliothecaire');
                    break;
                case 4: // Client
                    $this->app->redirect('/visiteur');
                    break;
                default:
                    $this->app->redirect('/'); 
                    break;
            }
        } else {
            // 4. En cas d'échec, on réaffiche le formulaire avec un message d'erreur
            $this->app->render('auth/login.twig', ['error' => 'Email ou mot de passe incorrect.']);
        }
    }

    // Déconnexion
    public function logout()
    {
        $this->auth->logout();
        $this->app->redirect('/login');
    }
}