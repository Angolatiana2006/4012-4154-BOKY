<?php
declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class RegisterController
{
    private SimplePdo $db;
    private Engine $app;

    public function __construct(SimplePdo $db, Engine $app)
    {
        $this->db = $db;
        $this->app = $app;
    }

    // Affiche le formulaire
    public function showRegister()
    {
        $this->app->render('auth/register.twig', ['show_header' => false]);
    }

    // Traite l'inscription
    public function register()
    {
        $nom = $this->app->request()->data->nom;
        $email = $this->app->request()->data->email;
        $password = $this->app->request()->data->password;
        $telephone = $this->app->request()->data->telephone;
        $adresse = $this->app->request()->data->adresse;

        // 1. Vérifier si l'email existe déjà
        $existing = $this->db->fetchRow("SELECT id FROM clients WHERE email = ?", [$email]);
        if ($existing) {
            $this->app->render('auth/register.twig', ['error' => 'Cet email est déjà utilisé.']);
            return;
        }

        // 2. Hacher le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // 3. Insérer le client
        $this->db->runQuery(
            "INSERT INTO clients (nom, email, password, telephone, adresse) VALUES (?, ?, ?, ?, ?)",
            [$nom, $email, $hashedPassword, $telephone, $adresse]
        );

        // 4. Rediriger vers la page de connexion avec un message de succès
        $this->app->redirect('/login?registered=1');
    }
}