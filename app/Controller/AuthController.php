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
    public function login()
    {
        $email = $this->app->request()->data->email;
        $password = $this->app->request()->data->password;

        if ($this->auth->login($email, $password)) {
            $user = $this->auth->getUser();
            
            // Redirection selon le rôle
            switch ($user['role_id']) {
                case 1: // Admin
                    $this->app->redirect('/admin/dashboard');
                    break;
                case 2: // Gestionnaire
                    $this->app->redirect('/gestionnaire/dashboard');
                    break;
                case 3: // Bibliothécaire
                    $this->app->redirect('/bibliothecaire/dashboard');
                    break;
                case 4: 
    $this->app->redirect('/catalogue'); // Page d'accueil du client
    break;
                default:
                    $this->app->redirect('/'); // Page d'accueil par défaut
                    break;
                
            }
        } else {
            // En cas d'erreur, on renvoie la vue avec un message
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