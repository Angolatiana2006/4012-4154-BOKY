<?php
declare(strict_types=1);

namespace App\Controller;

use Flight;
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

    public function showRegister()
    {
        $this->app->render('auth/register.twig', ['show_header' => false]);
    }

    public function register()
    {
        $requestData = $this->app->request()->data;
        $nom = trim($requestData->nom ?? '');
        $email = trim($requestData->email ?? '');
        $password = $requestData->password ?? '';
        $telephone = trim($requestData->telephone ?? '');
        $adresse = trim($requestData->adresse ?? '');

        $errors = [];

        // Validation Nom
        if (empty($nom)) {
            $errors[] = "Le nom est obligatoire.";
        }

        // Validation Email
        if (empty($email)) {
            $errors[] = "L'adresse e-mail est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Veuillez saisir une adresse e-mail valide (ex: nom@domaine.com).";
        }

        // Validation Mot de passe
        if (empty($password)) {
            $errors[] = "Le mot de passe est obligatoire.";
        } elseif (strlen($password) < 6) {
            $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
        }

        // Validation Téléphone (optionnel mais validé si rempli)
        if (!empty($telephone)) {
            $cleaned = preg_replace('/[\s\-\(\)]/', '', $telephone);
            $isValidPhone = preg_match('/^0[0-9]{9}$/', $cleaned) || // Madagascar
                            preg_match('/^\+[0-9]{9,15}$/', $cleaned) || // International
                            preg_match('/^[0-9]{10}$/', $cleaned); // US
            if (!$isValidPhone) {
                $errors[] = "Numéro de téléphone invalide. Utilisez un format comme +261 34 00 000 00 ou 034 00 000 00.";
            }
        }

        // Si des erreurs, on réaffiche le formulaire
        if (!empty($errors)) {
            $this->app->render('auth/register.twig', [
                'error' => implode("<br>", $errors),
                'show_header' => false
            ]);
            return;
        }

        // Vérifier si l'email existe déjà
        $existing = $this->db->fetchRow("SELECT id FROM clients WHERE email = ?", [$email]);
        if ($existing) {
            $this->app->render('auth/register.twig', [
                'error' => "Cet email est déjà utilisé.",
                'show_header' => false
            ]);
            return;
        }

        // Hacher le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Insérer le client
        $this->db->runQuery(
            "INSERT INTO clients (nom, email, password, telephone, adresse) VALUES (?, ?, ?, ?, ?)",
            [$nom, $email, $hashedPassword, $telephone, $adresse]
        );

        // Envoyer le lien de vérification (simulé)
        $auth = Flight::make(\App\Services\Auth::class);
        $auth->sendVerificationEmail($email, 'client');

        // Rediriger avec un message
        $this->app->redirect('/login?registered=1');
    }
}