<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\Auth;
use flight\Engine;
use App\Model\AdminModel;
use flight\database\SimplePdo;


class AuthController
{
    private Auth $auth;
    private Engine $app;
    private SimplePdo $db; 

    public function __construct(Auth $auth, Engine $app, SimplePdo $db)
    {
        $this->auth = $auth;
        $this->app = $app;
        $this->db = $db; // Maintenant $db est défini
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

     // Affiche le formulaire de demande
    public function showForgotPassword()
    {
        $this->app->render('auth/forgot_password.twig', ['show_header' => false]);
    }

    // Traite la demande
    public function sendResetLink()
    {
        $email = trim($this->app->request()->data->email ?? '');
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->app->render('auth/forgot_password.twig', [
                'error' => 'Veuillez saisir une adresse e-mail valide.',
                'show_header' => false
            ]);
            return;
        }

        // 1. Vérifier si l'utilisateur existe (dans users ou clients)
        $user = $this->db->fetchRow("SELECT email FROM users WHERE email = ?", [$email]); // <-- $this->db
        if (!$user) {
            $user = $this->db->fetchRow("SELECT email FROM clients WHERE email = ?", [$email]);
        }

        $successMessage = "Si un compte est associé à cette adresse, un lien de réinitialisation vous a été envoyé.";

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $this->db->runQuery( // <-- $this->db
                "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)",
                [$email, $token, $expiresAt]
            );

            $resetLink = "http://localhost:8080/reset-password?token=" . $token;
            $logMessage = date('Y-m-d H:i:s') . " - Lien de réinitialisation pour $email : $resetLink\n";
            file_put_contents(__DIR__ . '/../../app/log/reset_links.log', $logMessage, FILE_APPEND);
        }

        $this->app->render('auth/forgot_password.twig', [
            'success' => $successMessage,
            'show_header' => false
        ]);
    }

    // Affiche le formulaire de nouveau mot de passe
    public function showResetForm()
    {
        $token = $_GET['token'] ?? '';
        
        if (empty($token)) {
            $this->app->redirect('/login');
            return;
        }

        $this->app->render('auth/reset_password.twig', [
            'token' => $token,
            'show_header' => false
        ]);
    }

    // Traite le nouveau mot de passe
    public function resetPassword()
    {
        $token = $this->app->request()->data->token ?? '';
        $password = $this->app->request()->data->password ?? '';
        $confirmPassword = $this->app->request()->data->confirm_password ?? '';

        // 1. Vérifier le jeton
        $reset = $this->db->fetchRow( // <-- $this->db
            "SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > datetime('now')",
            [$token]
        );

        if (!$reset) {
            $this->app->render('auth/reset_password.twig', [
                'token' => $token,
                'error' => 'Ce lien est invalide ou a expiré.',
                'show_header' => false
            ]);
            return;
        }

        // 2. Valider le mot de passe
        if (empty($password) || strlen($password) < 6) {
            $this->app->render('auth/reset_password.twig', [
                'token' => $token,
                'error' => 'Le mot de passe doit contenir au moins 6 caractères.',
                'show_header' => false
            ]);
            return;
        }

        if ($password !== $confirmPassword) {
            $this->app->render('auth/reset_password.twig', [
                'token' => $token,
                'error' => 'Les mots de passe ne correspondent pas.',
                'show_header' => false
            ]);
            return;
        }

        // 3. Hacher le nouveau mot de passe
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // 4. Mettre à jour l'utilisateur
        $this->db->runQuery("UPDATE users SET password = ? WHERE email = ?", [$hashedPassword, $reset->email]); // <-- $this->db
        $this->db->runQuery("UPDATE clients SET password = ? WHERE email = ?", [$hashedPassword, $reset->email]);

        // 5. Invalider le jeton
        $this->db->runQuery("UPDATE password_resets SET used = 1 WHERE id = ?", [$reset->id]);

        $this->app->redirect('/login?reset=1');
    }

        // Affiche la page de succès de vérification
    public function verifyEmail()
    {
        $token = $_GET['token'] ?? '';
        $success = $this->auth->verifyEmail($token);

        if ($success) {
            $this->app->render('auth/verify_success.twig', ['show_header' => false]);
        } else {
            $this->app->render('auth/verify_error.twig', ['show_header' => false]);
        }
    }

    // Renvoyer le lien
    public function resendVerification()
    {
        $email = trim($this->app->request()->data->email ?? '');
        
        if (empty($email)) {
            $this->app->redirect('/login');
            return;
        }

        // Vérifier si l'utilisateur existe et n'est pas déjà vérifié
        $user = $this->db->fetchRow("SELECT email_verified_at FROM users WHERE email = ?", [$email]);
        $type = 'personnel';
        if (!$user) {
            $user = $this->db->fetchRow("SELECT email_verified_at FROM clients WHERE email = ?", [$email]);
            $type = 'client';
        }

        if ($user && empty($user->email_verified_at)) {
            $this->auth->sendVerificationEmail($email, $type);
        }

        // Même message (sécurité)
        $this->app->render('auth/login.twig', [
            'error' => 'Si votre compte n\'est pas vérifié, un nouveau lien vous a été envoyé.',
            'show_header' => false
        ]);
    }
}