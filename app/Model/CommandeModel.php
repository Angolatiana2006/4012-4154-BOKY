<?php
namespace App\Model;

use flight\database\SimplePdo;

class CommandeModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }


    public function getCommandeEnCours($client_id = 1) 
    {

        $order = $this->db->fetchRow(
            "SELECT id FROM orders WHERE client_id = ? AND (total = 0 OR id IN (SELECT order_id FROM order_items)) ORDER BY id DESC LIMIT 1",
            [$client_id]
        );
        
        if ($order) {
            return $order['id'];
        }


        $this->db->runQuery(
            "INSERT INTO orders (client_id, total, mode_achat) VALUES (?, 0, 'en_ligne')", 
            [$client_id]
        );
        return $this->db->lastInsertId();
    }


    public function ajouterLivre($order_id, $book_id, $prix)
    {
        $item = $this->db->fetchRow(
            "SELECT * FROM order_items WHERE order_id = ? AND book_id = ?", 
            [$order_id, $book_id]
        );

        if ($item) {
            $this->db->runQuery(
                "UPDATE order_items SET quantite = quantite + 1 WHERE id = ?", 
                [$item['id']]
            );
        } else {
            $this->db->runQuery(
                "INSERT INTO order_items (order_id, book_id, quantite, prix_unitaire_achat) VALUES (?, ?, 1, ?)", 
                [$order_id, $book_id, $prix]
            );
        }
        $this->mettreAJourTotal($order_id);
    }


    public function mettreAJourTotal($order_id)
    {
        $total = $this->db->fetchRow(
            "SELECT SUM(quantite * prix_unitaire_achat) as total FROM order_items WHERE order_id = ?", 
            [$order_id]
        );
        $this->db->runQuery(
            "UPDATE orders SET total = ? WHERE id = ?", 
            [$total['total'] ?? 0, $order_id]
        );
    }


    public function getPanier($order_id)
    {
        $sql = "SELECT oi.id as item_id, oi.quantite, oi.prix_unitaire_achat, b.*, a.nom AS auteur_nom 
                FROM order_items oi 
                JOIN books b ON oi.book_id = b.id 
                JOIN auteurs a ON b.auteur_id = a.id
                WHERE oi.order_id = ?";
        return $this->db->fetchAll($sql, [$order_id]);
    }


    public function supprimerArticle($item_id, $order_id)
    {
        $this->db->runQuery("DELETE FROM order_items WHERE id = ?", [$item_id]);
        $this->mettreAJourTotal($order_id);
    }


    public function getTotal($order_id)
    {
        $order = $this->db->fetchRow("SELECT total FROM orders WHERE id = ?", [$order_id]);
        return $order['total'] ?? 0;
    }


    public function validerCommande($order_id, $client_id)
    {

        $historique = $this->db->fetchRow("SELECT * FROM order_history WHERE order_id = ?", [$order_id]);
        if ($historique) {
            $this->db->runQuery("UPDATE order_history SET status_id = 1 WHERE order_id = ?", [$order_id]);
        } else {
            $this->db->runQuery("INSERT INTO order_history (order_id, status_id) VALUES (?, 1)", [$order_id]);
        }
    }


    public function getCommandesVisiteur($client_id)
    {
        return $this->db->fetchAll("
            SELECT o.*, os.libelle AS statut
            FROM orders o
            JOIN (
                SELECT order_id, status_id FROM order_history oh1
                WHERE date_modification = (SELECT MAX(date_modification) FROM order_history oh2 WHERE oh2.order_id = oh1.order_id)
            ) last_status ON o.id = last_status.order_id
            JOIN order_statuses os ON last_status.status_id = os.id
            WHERE o.total > 0 AND o.client_id = ?
            ORDER BY o.date_creation DESC
        ", [$client_id]);
    }


    public function getCommandeById($id)
    {
        return $this->db->fetchRow("SELECT * FROM orders WHERE id = ?", [$id]);
    }


    public function changerStatut($order_id, $status_id)
    {
        $this->db->runQuery("INSERT INTO order_history (order_id, status_id) VALUES (?, ?)", [$order_id, $status_id]);
    }
}