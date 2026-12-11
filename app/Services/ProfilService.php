<?php
declare(strict_types=1);

namespace App\Services;

use App\Model\UserModel;

class ProfilService
{
    private UserModel $userModel;

    public function __construct(UserModel $userModel)
    {
        $this->userModel = $userModel;
    }

    public function getUserData(int $id, string $type)
    {
        return $this->userModel->getUserById($id, $type);
    }

    public function updateProfile(int $id, string $type, array $data): array
    {
        $nom = trim($data['nom'] ?? '');
        $email = trim($data['email'] ?? '');
        $old_password = $data['old_password'] ?? '';
        $new_password = $data['new_password'] ?? '';

        $errors = [];

        // Validation de base
        if (empty($nom)) $errors[] = "Le nom est obligatoire.";
        if (empty($email)) {
            $errors[] = "L'email est obligatoire.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Format d'email invalide.";
        }

        // Vérifier si l'email existe déjà pour un autre compte
        if (empty($errors)) {
            $existing = $this->userModel->findByEmail($email, $type, $id);
            if ($existing) {
                $errors[] = "Cet email est déjà utilisé par un autre compte.";
            }
        }

        // Gestion du mot de passe
        $hashedNewPassword = null;
        if (!empty($new_password)) {
            if (empty($old_password)) {
                $errors[] = "L'ancien mot de passe est requis pour changer de mot de passe.";
            } else {
                $user = $this->userModel->getUserById($id, $type);
                if (!$user || !password_verify($old_password, $user->password)) {
                    $errors[] = "L'ancien mot de passe est incorrect.";
                } else {
                    $hashedNewPassword = password_hash($new_password, PASSWORD_BCRYPT);
                }
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Mise à jour
        $updateData = [
            'nom' => $nom,
            'email' => $email,
            'password' => $hashedNewPassword
        ];

        $this->userModel->updateUser($id, $type, $updateData);

        return ['success' => true, 'data' => ['nom' => $nom, 'email' => $email]];
    }
}