<?php
declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class BookController
{
    private SimplePdo $db;
    private Engine $app;

    public function __construct(SimplePdo $db, Engine $app)
    {
        $this->db = $db;
        $this->app = $app;
    }

    public function index()
    {
        // ✅ Utilise fetchField() pour récupérer une seule valeur (COUNT)
        $totalBooks = $this->db->fetchField("SELECT COUNT(*) as total FROM books");

        // ✅ fetchAll() fonctionne déjà bien
        $books = $this->db->fetchAll("SELECT titre, prix FROM books LIMIT 3");

        $this->app->json([
            'status' => 'success',
            'message' => 'Connexion PDO SQLite réussie ! 🎉',
            'total_books' => $totalBooks, // fetchField retourne directement la valeur
            'apercu_livres' => $books
        ]);
    }
}