<?php
declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class AdminUserController
{
    private SimplePdo $db;
    private Engine $app;

    public function __construct(SimplePdo $db, Engine $app)
    {
        $this->db = $db;
        $this->app = $app;
    }

    public function showCreateForm()
    {
        $this->app->render('admin/user_create.twig');
    }

    public function index() {
        $this->app->render('admin/dashboard.twig');
    }


    public function create()
    {
        $nom = $this->app->request()->data->nom;
        $email = $this->app->request()->data->email;
        $password = $this->app->request()->data->password;
        $role_id = (int) $this->app->request()->data->role_id;
        $telephone = $this->app->request()->data->telephone;

        // 1. Vérifier si l'email existe déjà dans users
        $existing = $this->db->fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            $this->app->render('admin/user_create.twig', ['error' => 'Cet email est déjà utilisé.']);
            return;
        }

        // 2. Hacher le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // 3. Insérer dans la table users
        $this->db->runQuery(
            "INSERT INTO users (nom, email, password, role_id, telephone) VALUES (?, ?, ?, ?, ?)",
            [$nom, $email, $hashedPassword, $role_id, $telephone]
        );

        $auth = Flight::make(Auth::class);
        $adminUser = $auth->getUser();
        
        if ($adminUser) {
            $adminModel = new AdminModel($this->db);
            
            
            $roleNames = [1 => 'Admin', 2 => 'Gestionnaire', 3 => 'Bibliothécaire', 4 => 'Visiteur'];
            $roleNom = $roleNames[$role_id] ?? 'Inconnu';

            $adminModel->enregistrerLog(
                (int) $adminUser['id'], 
                'ROLE_CHANGED',        
                'user#' . $nom,         
                'Création de compte avec le rôle : ' . $roleNom
            );
        }
        
        // 4. Rediriger vers le dashboard avec succès
        $this->app->redirect('/admin/dashboard');
    }
}