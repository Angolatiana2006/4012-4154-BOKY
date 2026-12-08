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
     */
        public function login(string $email, string $password): bool
    {
        // 1. On cherche d'abord dans la table users (Personnel)
        $user = $this->db->fetchRow("SELECT * FROM users WHERE email = ?", [$email]);
        
        if ($user && password_verify($password, $user->password)) {
            $this->session->set('user', [
                'id' => $user->id,
                'nom' => $user->nom,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'type' => 'personnel'
            ]);
            return true;
        }

        // 2. Si on ne trouve pas, on cherche dans la table clients
        $client = $this->db->fetchRow("SELECT * FROM clients WHERE email = ?", [$email]);
        
        if ($client && password_verify($password, $client->password)) {
            $this->session->set('user', [
                'id' => $client->id,
                'nom' => $client->nom,
                'email' => $client->email,
                'role_id' => 4, // Le rôle 4 (visiteur/client)
                'type' => 'client'
            ]);
            return true;
        }

        return false; // Aucun compte trouvé
    }

        /**
     * Déconnecte l'utilisateur.
     */
    public function logout(): void
    {
        // Détruire complètement la session
        $this->session->clear();
        // ou si clear() n'existe pas, utilise : $this->session->destroy();
    }

    /**
     * Vérifie si un utilisateur est connecté.
     */
    public function isLoggedIn(): bool
    {
        // On vérifie simplement si la clé 'user' existe et n'est pas nulle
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


}