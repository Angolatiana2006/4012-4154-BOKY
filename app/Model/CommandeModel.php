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


    public function getCommandeEnCours($client_id)
    {
       
        $order = $this->db->fetchRow(
            "SELECT o.id
             FROM orders o
             LEFT JOIN (
                 SELECT oh.order_id, oh.status_id
                 FROM order_history oh
                 WHERE oh.id = (
                     SELECT h.id 
                     FROM order_history h 
                     WHERE h.order_id = oh.order_id 
                     ORDER BY h.date_modification DESC, h.id DESC 
                     LIMIT 1
                 )
             ) dernier ON dernier.order_id = o.id
             WHERE o.client_id = ?
             AND (dernier.status_id IS NULL OR dernier.status_id = 1) /* 1 = En attente */
             AND o.total >= 0
             ORDER BY o.id DESC
             LIMIT 1",
            [$client_id]
        );

        if ($order) {
            return $order['id'];
        }


        $this->db->runQuery(
            "INSERT INTO orders (client_id, total, mode_achat)
             VALUES (?, 0, 'en_ligne')",
            [$client_id]
        );

        return $this->db->lastInsertId();
    }

    // Ajouter un livre dans la commande
    public function ajouterLivre($order_id, $book_id, $prix)
    {
        $item = $this->db->fetchRow(
            "SELECT *
             FROM order_items
             WHERE order_id = ? AND book_id = ?",
            [$order_id, $book_id]
        );

        if ($item) {
            $this->db->runQuery(
                "UPDATE order_items
                 SET quantite = quantite + 1
                 WHERE id = ? AND order_id = ?",
                [$item['id'], $order_id]
            );
        } else {
            $this->db->runQuery(
                "INSERT INTO order_items
                 (order_id, book_id, quantite, prix_unitaire_achat)
                 VALUES (?, ?, 1, ?)",
                [$order_id, $book_id, $prix]
            );
        }

        $this->mettreAJourTotal($order_id);
    }

    // Recalculer le total de la commande
    public function mettreAJourTotal($order_id)
    {
        $total = $this->db->fetchRow(
            "SELECT SUM(quantite * prix_unitaire_achat) AS total
             FROM order_items
             WHERE order_id = ?",
            [$order_id]
        );

        $this->db->runQuery(
            "UPDATE orders SET total = ? WHERE id = ?",
            [$total['total'] ?? 0, $order_id]
        );
    }

    // Récupérer les articles du panier
    public function getPanier($order_id)
    {
        $sql = "SELECT
                    oi.id AS item_id,
                    oi.quantite,
                    oi.prix_unitaire_achat,
                    b.*,
                    a.nom AS auteur_nom
                FROM order_items oi
                JOIN books b ON oi.book_id = b.id
                JOIN auteurs a ON b.auteur_id = a.id
                WHERE oi.order_id = ?";

        return $this->db->fetchAll($sql, [$order_id]);
    }

    // Supprimer un article en vérifiant son appartenance
    public function supprimerArticle($item_id, $order_id)
    {
        $this->db->runQuery(
            "DELETE FROM order_items
             WHERE id = ? AND order_id = ?",
            [$item_id, $order_id]
        );

        $this->mettreAJourTotal($order_id);
    }

    // Récupérer le total
    public function getTotal($order_id)
    {
        $order = $this->db->fetchRow(
            "SELECT total FROM orders WHERE id = ?",
            [$order_id]
        );

        return $order['total'] ?? 0;
    }

    // Valider la commande : statut 1 = En attente
    public function validerCommande($order_id, $client_id)
    {
        $this->changerStatut($order_id, 1);
    }

    // Liste des commandes du client
    public function getCommandesVisiteur($client_id)
    {
        $sql = "
            SELECT
                o.*,
                os.libelle AS statut
            FROM orders o

            LEFT JOIN order_statuses os
                ON os.id = (
                    SELECT oh.status_id
                    FROM order_history oh
                    WHERE oh.order_id = o.id
                    ORDER BY oh.date_modification DESC, oh.rowid DESC
                    LIMIT 1
                )

            WHERE o.total > 0
            AND o.client_id = ?

            ORDER BY o.date_creation DESC
        ";

        return $this->db->fetchAll($sql, [$client_id]);
    }

    // Récupérer une commande par son ID
    public function getCommandeById($id)
    {
        return $this->db->fetchRow(
            "SELECT * FROM orders WHERE id = ?",
            [$id]
        );
    }

    // NOUVEAU : récupérer la commande et les informations du client
    public function getCommandeAvecClient($id)
    {
        $sql = "
            SELECT
                o.*,
                c.nom AS client_nom,
                c.email AS client_email,
                os.libelle AS statut

            FROM orders o

            JOIN clients c ON c.id = o.client_id

            LEFT JOIN order_statuses os
                ON os.id = (
                    SELECT oh.status_id
                    FROM order_history oh
                    WHERE oh.order_id = o.id
                    ORDER BY oh.date_modification DESC, oh.rowid DESC
                    LIMIT 1
                )

            WHERE o.id = ?
        ";

        return $this->db->fetchRow($sql, [$id]);
    }

    // NOUVEAU : récupérer toutes les lignes d'une commande
    public function getDetailsCommande($order_id)
    {
        $sql = "
            SELECT
                oi.id AS item_id,
                oi.quantite,
                oi.prix_unitaire_achat,

                b.id AS book_id,
                b.titre,
                b.image_couverture,

                a.nom AS auteur_nom

            FROM order_items oi

            JOIN books b ON b.id = oi.book_id

            LEFT JOIN auteurs a ON a.id = b.auteur_id

            WHERE oi.order_id = ?

            ORDER BY oi.id ASC
        ";

        return $this->db->fetchAll($sql, [$order_id]);
    }

   
    public function changerStatut($order_id, $status_id)
    {
        $this->db->runQuery(
            "INSERT INTO order_history (order_id, status_id)
             VALUES (?, ?)",
            [$order_id, $status_id]
        );
    }

     public function getHistoriqueStatuts($order_id)
    {
        $sql = "
            SELECT 
                oh.id,
                oh.date_modification,
                os.libelle AS statut,
                COALESCE(u.nom, 'Client / Système') AS auteur_changement
            FROM order_history oh
            JOIN order_statuses os ON os.id = oh.status_id
            LEFT JOIN users u ON u.id = oh.changed_by_user_id
            WHERE oh.order_id = ?
            ORDER BY oh.date_modification ASC, oh.id ASC
        ";

        return $this->db->fetchAll($sql, [$order_id]);
    }
}
