<?php
declare(strict_types=1);

namespace App\Controller;

use Flight;
use App\Services\Auth; // <-- Ajout de l'import
use flight\database\SimplePdo;
use flight\Engine;

class BibliothecaireController 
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
            ORDER BY o.date_creation DESC
        ";
        
        $commandes = $this->db->fetchAll($query);

        $this->app->render('bibliothecaire/accueilBibliothecaire.twig', [
            'commandes' => $commandes
        ]);
    }

    public function showAddOrder()
    {
        $books = $this->db->fetchAll("SELECT id, titre, prix, stock_actuel FROM books WHERE stock_actuel > 0");
        $this->app->render('bibliothecaire/add_order.twig', [
            'books' => $books
        ]);
    }

    // Le traitement du panier
    public function addOrder()
    {
        // Récupérer les données du formulaire (qui sont maintenant des tableaux)
        $book_ids = $this->app->request()->data->book_id;
        $quantites = $this->app->request()->data->quantite;
        $nom_client = $this->app->request()->data->nom_client;
        
        // Récupérer l'utilisateur connecté (Le bibliothécaire)
        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();
        
        if (!$user) {
            $this->app->redirect('/login');
            return;
        }

        // Créer le client sur place
        $this->db->runQuery("INSERT INTO clients (nom) VALUES (?)", [$nom_client]);
        $client_id = $this->db->lastInsertId();

        // Calculer le total général pour l'instant à 0
        $total_commande = 0;
        $items = [];

        // Parcourir les livres sélectionnés
        foreach ($book_ids as $index => $book_id) {
            $quantite = (int) $quantites[$index];
            if ($quantite <= 0) continue;

            $book = $this->db->fetchRow("SELECT prix, stock_actuel FROM books WHERE id = ?", [$book_id]);
            
            if ($book && $book->stock_actuel >= $quantite) {
                $total_commande += ($book->prix * $quantite);
                $items[] = [
                    'book_id' => $book_id,
                    'quantite' => $quantite,
                    'prix_unitaire' => $book->prix
                ];
            }
        }

        // Si aucun livre valide n'a été trouvé
        if (empty($items)) {
            $this->app->redirect('/bibliothecaire/add-order?error=stock');
            return;
        }

        // Créer la commande principale
        $this->db->runQuery(
            "INSERT INTO orders (client_id, user_id, total, mode_achat) VALUES (?, ?, ?, 'sur_place')",
            [$client_id, $user['id'], $total_commande]
        );
        $order_id = $this->db->lastInsertId();

        // Insérer les détails et mettre à jour le stock
        foreach ($items as $item) {
            $this->db->runQuery(
                "INSERT INTO order_items (order_id, book_id, quantite, prix_unitaire_achat) VALUES (?, ?, ?, ?)",
                [$order_id, $item['book_id'], $item['quantite'], $item['prix_unitaire']]
            );

            // Mise à jour du stock
            $this->db->runQuery(
                "UPDATE books SET stock_actuel = stock_actuel - ? WHERE id = ?",
                [$item['quantite'], $item['book_id']]
            );

            // Historique des mouvements de stock
            $this->db->runQuery(
                "INSERT INTO stock_movements (book_id, user_id, type_mouvement, quantite) VALUES (?, ?, 'sortie', ?)",
                [$item['book_id'], $user['id'], $item['quantite']]
            );
        }

        // Historique de la commande (Status 2 = Payée)
        $this->db->runQuery(
            "INSERT INTO order_history (order_id, status_id, changed_by_user_id) VALUES (?, 2, ?)",
            [$order_id, $user['id']]
        );

        // Rediriger avec succès
        $this->app->redirect('/bibliothecaire?success=1');
    }

        public function showFacture($id)
    {
        // Récupérer la commande
        $commande = $this->db->fetchRow("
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

        // Récupérer les livres de la commande
        $items = $this->db->fetchAll("
            SELECT oi.*, b.titre 
            FROM order_items oi
            JOIN books b ON oi.book_id = b.id
            WHERE oi.order_id = ?
        ", [$id]);

        $this->app->render('bibliothecaire/facture.twig', [
            'commande' => $commande,
            'items' => $items
        ]);
    }
}