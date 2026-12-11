<?php
declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class BookModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    // --- LECTURE DES LIVRES ---
    
        public function getBooks(array $filters): array
    {
        $query = "
            SELECT b.*, a.nom AS auteur_nom, c.nom AS categorie_nom,
                   (SELECT pourcentage_reduction FROM promotions p WHERE p.book_id = b.id AND date('now') BETWEEN p.date_debut AND p.date_fin LIMIT 1) AS promo_pct
            FROM books b 
            JOIN auteurs a ON b.auteur_id = a.id 
            JOIN categories c ON b.categorie_id = c.id
            WHERE 1=1
        ";
        $params = [];

        // Recherche par Titre ou Auteur
        if (!empty($filters['search'])) {
            $query .= " AND (b.titre LIKE ? OR a.nom LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }

        if (!empty($filters['categorie_id'])) {
            $query .= " AND b.categorie_id = ?";
            $params[] = $filters['categorie_id'];
        }

        if ($filters['stock'] === 'rupture') {
            $query .= " AND b.stock_actuel = 0";
        } elseif ($filters['stock'] === 'faible') {
            $query .= " AND b.stock_actuel > 0 AND b.stock_actuel <= 5";
        } elseif ($filters['stock'] === 'normal') {
            $query .= " AND b.stock_actuel > 5";
        }

        if (!empty($filters['promo'])) {
            $query .= " AND promo_pct IS NOT NULL";
        }

        // Tri
        switch ($filters['sort']) {
            case 'titre_asc': $query .= " ORDER BY b.titre ASC"; break;
            case 'titre_desc': $query .= " ORDER BY b.titre DESC"; break;
            case 'stock_asc': $query .= " ORDER BY b.stock_actuel ASC"; break;
            case 'date_asc': $query .= " ORDER BY b.date_ajout ASC"; break;
            case 'prix_asc': $query .= " ORDER BY b.prix ASC"; break;
            case 'prix_desc': $query .= " ORDER BY b.prix DESC"; break;
            case 'date_desc':
            default: $query .= " ORDER BY b.date_ajout DESC"; break;
        }

        return $this->db->fetchAll($query, $params);
    }

    public function getBookById(int $id)
    {
        return $this->db->fetchRow("SELECT * FROM books WHERE id = ?", [$id]);
    }

    public function getPromoForBook(int $id)
    {
        return $this->db->fetchRow("SELECT * FROM promotions WHERE book_id = ? AND date('now') <= date_fin ORDER BY id DESC LIMIT 1", [$id]);
    }

    public function getCategories(): array
    {
        return $this->db->fetchAll("SELECT * FROM categories");
    }

    public function getAuteurs(): array
    {
        return $this->db->fetchAll("SELECT * FROM auteurs");
    }

    // --- ECRITURE / MODIFICATION ---

    public function createBook(array $data, ?string $imagePath): int
    {
        $this->db->runQuery(
            "INSERT INTO books (titre, description, prix, stock_actuel, categorie_id, auteur_id, image_couverture) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$data['titre'], $data['description'], $data['prix'], $data['stock_actuel'], $data['categorie_id'], $data['auteur_id'], $imagePath]
        );
        return (int) $this->db->lastInsertId();
    }

    public function updateBook(int $id, array $data, ?string $imagePath): void
    {
        $this->db->runQuery(
            "UPDATE books SET titre = ?, description = ?, prix = ?, stock_actuel = ?, categorie_id = ?, auteur_id = ?, image_couverture = ? WHERE id = ?",
            [$data['titre'], $data['description'], $data['prix'], $data['stock_actuel'], $data['categorie_id'], $data['auteur_id'], $imagePath, $id]
        );
    }

    public function deleteBook(int $id): void
    {
        $this->db->runQuery("DELETE FROM books WHERE id = ?", [$id]);
    }

    public function addPromotion(int $book_id, int $pct, string $date_debut, string $date_fin): void
    {
        $this->db->runQuery(
            "INSERT INTO promotions (book_id, pourcentage_reduction, date_debut, date_fin) VALUES (?, ?, ?, ?)",
            [$book_id, $pct, $date_debut, $date_fin]
        );
    }
    public function updatePromotion(int $promo_id, int $pct, string $date_debut, string $date_fin): void
    {
        $this->db->runQuery(
            "UPDATE promotions SET pourcentage_reduction = ?, date_debut = ?, date_fin = ? WHERE id = ?",
            [$pct, $date_debut, $date_fin, $promo_id]
        );
    }

    public function deletePromotionForBook(int $book_id): void
    {
        $this->db->runQuery("DELETE FROM promotions WHERE book_id = ?", [$book_id]);
    }

    // --- AUTEURS & CATEGORIES (Création à la volée) ---

    public function findAuteurByName(string $nom)
    {
        return $this->db->fetchRow("SELECT id FROM auteurs WHERE nom = ?", [$nom]);
    }

    public function createAuteur(string $nom): int
    {
        $this->db->runQuery("INSERT INTO auteurs (nom) VALUES (?)", [$nom]);
        return (int) $this->db->lastInsertId();
    }

    public function findCategorieByName(string $nom)
    {
        return $this->db->fetchRow("SELECT id FROM categories WHERE nom = ?", [$nom]);
    }

    public function createCategorie(string $nom): int
    {
        $this->db->runQuery("INSERT INTO categories (nom) VALUES (?)", [$nom]);
        return (int) $this->db->lastInsertId();
    }

    // --- HISTORIQUE & VERIFICATIONS ---

    public function addHistory(int $book_id, int $user_id, string $action, array $valeur): void
    {
        $this->db->runQuery(
            "INSERT INTO book_history (book_id, user_id, action, valeur) VALUES (?, ?, ?, ?)",
            [$book_id, $user_id, $action, json_encode($valeur)]
        );
    }

    public function isBookInOrders(int $book_id): bool
    {
        $count = $this->db->fetchField("SELECT COUNT(*) FROM order_items WHERE book_id = ?", [$book_id]);
        return $count > 0;
    }
}