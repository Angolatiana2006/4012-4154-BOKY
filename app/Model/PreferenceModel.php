<?php
declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class PreferenceModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function getPreferences(int $user_id): ?array
    {
        $pref = $this->db->fetchRow("SELECT * FROM user_preferences WHERE user_id = ?", [$user_id]);
        
        // Si aucune préférence n'existe, on renvoie les valeurs par défaut
        if (!$pref) {
            return ['language' => 'fr', 'notifications_enabled' => 1];
        }
        
        return (array) $pref;
    }

    public function savePreferences(int $user_id, string $language, int $notifications): void
    {
        // On utilise INSERT OR REPLACE pour créer ou mettre à jour la ligne
        $this->db->runQuery(
            "INSERT OR REPLACE INTO user_preferences (user_id, language, notifications_enabled) VALUES (?, ?, ?)",
            [$user_id, $language, $notifications]
        );
    }
}