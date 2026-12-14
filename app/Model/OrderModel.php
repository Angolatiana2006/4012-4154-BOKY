<?php
declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class OrderModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

        // Remplace la méthode getOrders par celle-ci :
    public function getOrders(array $filters, int $limit = 10, int $offset = 0): array
    {
        $query = "
            SELECT o.id, o.total, o.mode_achat, o.date_creation, 
                   COALESCE(c.nom, u.nom) AS nom_client, 
                   os.libelle AS statut
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN users u ON o.user_id = u.id
            JOIN (
                SELECT order_id, status_id 
                FROM order_history oh1
                WHERE date_modification = (
                    SELECT MAX(date_modification) 
                    FROM order_history oh2 
                    WHERE oh2.order_id = oh1.order_id
                )
            ) last_status ON o.id = last_status.order_id
            JOIN order_statuses os ON last_status.status_id = os.id
            WHERE 1=1
        ";
        $params = [];
if (!empty($filters['search'])) {
    $search = '%' . trim($filters['search']) . '%';
   $query .= " AND (c.nom LIKE ? OR CAST(o.id AS TEXT) LIKE ?)";
$params[] = "%{$filters['search']}%";
$params[] = "%{$filters['search']}%";
}

        if (!empty($filters['statut_id'])) {
            $query .= " AND os.id = ?";
            $params[] = $filters['statut_id'];
        }

        if (!empty($filters['mode_achat'])) {
            $query .= " AND o.mode_achat = ?";
            $params[] = $filters['mode_achat'];
        }

        switch ($filters['sort']) {
            case 'date_asc': $query .= " ORDER BY o.date_creation ASC"; break;
            case 'total_desc': $query .= " ORDER BY o.total DESC"; break;
            case 'total_asc': $query .= " ORDER BY o.total ASC"; break;
            case 'id_asc': $query .= " ORDER BY o.id ASC"; break;
            case 'id_desc': $query .= " ORDER BY o.id DESC"; break;
            case 'date_desc':
            default: $query .= " ORDER BY o.date_creation DESC"; break;
        }

        // Ajout de la pagination
        $query .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        
        return $this->db->fetchAll($query, $params);
    }

    // Ajoute cette méthode pour compter le total
    public function countOrders(array $filters): int
    {
        $query = "
            SELECT COUNT(*) as total
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN users u ON o.user_id = u.id
            JOIN (
                SELECT order_id, status_id 
                FROM order_history oh1
                WHERE date_modification = (
                    SELECT MAX(date_modification) 
                    FROM order_history oh2 
                    WHERE oh2.order_id = oh1.order_id
                )
            ) last_status ON o.id = last_status.order_id
            JOIN order_statuses os ON last_status.status_id = os.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['search'])) {
            $query .= " AND (c.nom LIKE ? OR u.nom LIKE ? OR CAST(o.id AS TEXT) LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }

        if (!empty($filters['statut_id'])) {
            $query .= " AND os.id = ?";
            $params[] = $filters['statut_id'];
        }

        if (!empty($filters['mode_achat'])) {
            $query .= " AND o.mode_achat = ?";
            $params[] = $filters['mode_achat'];
        }

        $result = $this->db->fetchRow($query, $params);
        return (int) ($result->total ?? 0);
    }

    public function getOrderById(int $id)
    {
        return $this->db->fetchRow("
            SELECT o.*, COALESCE(c.nom, u.nom) AS nom_client, os.libelle AS statut
            FROM orders o
            LEFT JOIN clients c ON o.client_id = c.id
            LEFT JOIN users u ON o.user_id = u.id
            JOIN (
                SELECT order_id, status_id FROM order_history oh1
                WHERE date_modification = (SELECT MAX(date_modification) FROM order_history oh2 WHERE oh2.order_id = oh1.order_id)
            ) last_status ON o.id = last_status.order_id
            JOIN order_statuses os ON last_status.status_id = os.id
            WHERE o.id = ?
        ", [$id]);
    }

    public function getOrderItems(int $order_id): array
    {
        return $this->db->fetchAll("
            SELECT oi.*, b.titre 
            FROM order_items oi
            JOIN books b ON oi.book_id = b.id
            WHERE oi.order_id = ?
        ", [$order_id]);
    }

    public function getStatuses(): array
    {
        return $this->db->fetchAll("SELECT * FROM order_statuses");
    }

    public function getAvailableBooks(): array
    {
        return $this->db->fetchAll("SELECT id, titre, prix, stock_actuel FROM books WHERE stock_actuel > 0");
    }

 public function createClient(string $nom): int
{
    $this->db->runQuery("INSERT INTO clients (nom) VALUES (?)", [$nom]);
    return (int) $this->db->lastInsertId();
}

    public function createOrder(int $client_id, int $user_id, int $total, string $mode_achat): int
    {
        $this->db->runQuery(
            "INSERT INTO orders (client_id, user_id, total, mode_achat) VALUES (?, ?, ?, ?)",
            [$client_id, $user_id, $total, $mode_achat]
        );
        return (int) $this->db->lastInsertId();
    }

    public function addOrderItem(int $order_id, int $book_id, int $quantite, int $prix_unitaire): void
    {
        $this->db->runQuery(
            "INSERT INTO order_items (order_id, book_id, quantite, prix_unitaire_achat) VALUES (?, ?, ?, ?)",
            [$order_id, $book_id, $quantite, $prix_unitaire]
        );
    }

    public function updateStock(int $book_id, int $quantite): void
    {
        $this->db->runQuery(
            "UPDATE books SET stock_actuel = stock_actuel - ? WHERE id = ?",
            [$quantite, $book_id]
        );
    }

    public function addStockMovement(int $book_id, int $user_id, string $type, int $quantite): void
    {
        $this->db->runQuery(
            "INSERT INTO stock_movements (book_id, user_id, type_mouvement, quantite) VALUES (?, ?, ?, ?)",
            [$book_id, $user_id, $type, $quantite]
        );
    }

    public function addOrderHistory(int $order_id, int $status_id, int $user_id): void
    {
        $this->db->runQuery(
            "INSERT INTO order_history (order_id, status_id, changed_by_user_id) VALUES (?, ?, ?)",
            [$order_id, $status_id, $user_id]
        );
    }

        // Ajoute ceci dans OrderModel.php
    public function getBookByIdForSale(int $id)
    {
        return $this->db->fetchRow("SELECT prix, stock_actuel FROM books WHERE id = ?", [$id]);
    }

     public function getStatusIdByName(string $libelle): ?int
    {
        $result = $this->db->fetchRow("SELECT id FROM order_statuses WHERE libelle = ?", [$libelle]);
        return $result ? (int) $result->id : null;
    }

    public function updateOrderStatus(int $order_id, int $status_id, int $user_id): void
    {
        $this->db->runQuery(
            "INSERT INTO order_history (order_id, status_id, changed_by_user_id) VALUES (?, ?, ?)",
            [$order_id, $status_id, $user_id]
        );
    }
        public function getOrderHistory(int $order_id): array
    {
        return $this->db->fetchAll("
            SELECT oh.*, os.libelle AS statut, u.nom AS utilisateur
            FROM order_history oh
            JOIN order_statuses os ON oh.status_id = os.id
            LEFT JOIN users u ON oh.changed_by_user_id = u.id
            WHERE oh.order_id = ?
            ORDER BY oh.date_modification ASC
        ", [$order_id]);
    }
}