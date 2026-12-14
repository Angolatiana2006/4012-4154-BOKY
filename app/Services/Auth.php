<?php
declare(strict_types=1);

namespace App\Services;

use flight\database\SimplePdo;
use flight\Session;

class Auth
{
    private Session $session;
    private SimplePdo $db;

    public function __construct(Session $session, SimplePdo $db)
    {
        $this->session = $session;
        $this->db = $db;
    }

    /**
     * Tente de connecter un utilisateur.
     * Bloque si l'email n'est pas vérifié.
     */
    public function login(string $email, string $password): bool
    {
        // 1. Personnel (users)
        $user = $this->db->fetchRow("SELECT * FROM users WHERE email = ?", [$email]);
        
        if ($user && password_verify($password, $user->password)) {
            // Vérification de l'email
            if ($user->email_verified_at === null) {
                return false; // Bloqué
            }
            
            $this->session->set('user', [
                'id' => $user->id,
                'nom' => $user->nom,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'type' => 'personnel'
            ]);
            return true;
        }

        // 2. Clients
        $client = $this->db->fetchRow("SELECT * FROM clients WHERE email = ?", [$email]);
        
        if ($client && $client->password && password_verify($password, $client->password)) {
            // Vérification de l'email
            if ($client->email_verified_at === null) {
                return false; // Bloqué
            }
            
            $this->session->set('user', [
                'id' => $client->id,
                'nom' => $client->nom,
                'email' => $client->email,
                'role_id' => 4,
                'type' => 'client'
            ]);
            return true;
        }

        return false;
    }

    /**
     * Déconnecte l'utilisateur.
     */
    public function logout(): void
    {
        $this->session->clear();
    }

    /**
     * Vérifie si un utilisateur est connecté.
     */
    public function isLoggedIn(): bool
    {
        return $this->session->get('user') !== null;
    }

    /**
     * Récupère l'utilisateur connecté.
     */
    public function getUser(): ?array
    {
        return $this->session->get('user');
    }

    /**
     * Vérifie si l'utilisateur a un rôle spécifique.
     */
    public function hasRole(int $roleId): bool
    {
        $user = $this->getUser();
        return $user !== null && $user['role_id'] === $roleId;
    }

    /**
     * Envoyer le lien de vérification (simulé dans un fichier log)
     */
    public function sendVerificationEmail(string $email, string $type = 'client'): void
    {
        $table = ($type === 'personnel') ? 'users' : 'clients';
        $token = bin2hex(random_bytes(32));
        
        // Stocker le token en base
        $this->db->runQuery("UPDATE $table SET verification_token = ? WHERE email = ?", [$token, $email]);

        // Log du lien
        $verifyLink = "http://localhost:8080/verify-email?token=" . $token;
        $logMessage = date('Y-m-d H:i:s') . " - Vérification pour $email : $verifyLink\n";
        file_put_contents(__DIR__ . '/../../app/log/email_verification.log', $logMessage, FILE_APPEND);
    }

    /**
     * Vérifier l'email via le token
     */
    public function verifyEmail(string $token): bool
    {
        // Chercher dans users
        $user = $this->db->fetchRow("SELECT id FROM users WHERE verification_token = ?", [$token]);
        $table = 'users';
        
        // Si pas trouvé, chercher dans clients
        if (!$user) {
            $user = $this->db->fetchRow("SELECT id FROM clients WHERE verification_token = ?", [$token]);
            $table = 'clients';
        }

        if (!$user) return false;

        // Marquer comme vérifié
        $this->db->runQuery(
            "UPDATE $table SET email_verified_at = datetime('now'), verification_token = NULL WHERE id = ?",
            [$user->id]
        );
        return true;
    }
}