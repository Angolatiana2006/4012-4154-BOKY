<?php
declare(strict_types=1);

namespace App\Services;

use App\Model\PreferenceModel;

class PreferenceService
{
    private PreferenceModel $preferenceModel;

    public function __construct(PreferenceModel $preferenceModel)
    {
        $this->preferenceModel = $preferenceModel;
    }

    public function getUserPreferences(int $user_id): array
    {
        return $this->preferenceModel->getPreferences($user_id);
    }

    public function updatePreferences(int $user_id, array $data): array
    {
        $language = $data['language'] ?? 'fr';
        $notifications = isset($data['notifications']) ? 1 : 0;

        $errors = [];
        if (!in_array($language, ['fr', 'en'])) {
            $errors[] = "Langue non supportée.";
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->preferenceModel->savePreferences($user_id, $language, $notifications);
        
        return ['success' => true];
    }
}