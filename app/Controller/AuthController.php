<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\Auth;
use flight\Engine;
use App\Model\AdminModel;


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
        $requestData = $this->app->request()->data;
        $email = trim($requestData->email ?? $requestData['email'] ?? '');
        $password = $requestData->password ?? $requestData['password'] ?? '';

        $errors = [];

        // Validation email
        if (empty($email)) {
            $errors[] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Veuillez saisir une adresse e-mail valide (ex: nom@domaine.com).";
        }

        // Validation mot de passe
        if (empty($password)) {
            $errors[] = "Le mot de passe est obligatoire.";
        }

        if (!empty($errors)) {
            $this->app->render('auth/login.twig', [
                'error' => implode("<br>", $errors),
                'show_header' => false
            ]);
            return;
        }

        // Tentative de connexion
        if ($this->auth->login($email, $password)) {
            $user = $this->auth->getUser();
            
            switch ($user['role_id']) {
                case 1: $this->app->redirect('/admin/dashboard'); break;
                case 2: $this->app->redirect('/gestionnaire'); break;
                case 3: $this->app->redirect('/bibliothecaire'); break;
                case 4: $this->app->redirect('/visiteur'); break;
                default: $this->app->redirect('/'); break;
            }
        } else {

        $db = $this->app->db();
        $adminModel = new AdminModel($db);
        $userId = null;
        $adminModel->enregistrerLog(
             $userId,
                'LOGIN_FAILED',
                $email,
                'Mot de passe incorrect'
        );
            // Message générique pour ne pas révéler si l'email ou le mot de passe est faux
            $this->app->render('auth/login.twig', [
                'error' => 'Identifiant invalide.',
                'show_header' => false
            ]);
        }
    }

    // Déconnexion
    public function logout()
    {
        $this->auth->logout();
        $this->app->redirect('/login');
    }
}