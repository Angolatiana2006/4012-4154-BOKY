<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Services\Auth;
use Flight;

class AuthMiddleware
{
    private static ?Auth $auth = null;

    // Ce constructeur sera appelé par Dice si on utilise la classe via le conteneur,
    // mais on va surtout utiliser les méthodes statiques directement.
    public function __construct(Auth $auth)
    {
        self::$auth = $auth;
    }

    public static function requireLogin(): void
    {
        // Si l'instance de Auth n'est pas encore chargée, on la récupère via Flight
        if (self::$auth === null) {
            self::$auth = Flight::make(Auth::class);
        }

        if (!self::$auth->isLoggedIn()) {
            Flight::redirect('/login');
            exit;
        }
    }

    public static function requireRole(int $roleId): void
    {
        self::requireLogin();
        
        if (!self::$auth->hasRole($roleId)) {
            Flight::halt(403, 'Accès refusé. Vous n\'avez pas les droits nécessaires.');
        }
    }
}