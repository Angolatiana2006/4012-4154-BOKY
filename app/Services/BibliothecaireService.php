<?php
declare(strict_types=1);

namespace App\Services;

use App\Model\OrderModel;

class BibliothecaireService
{
    private OrderModel $orderModel;

    public function __construct(OrderModel $orderModel)
    {
        $this->orderModel = $orderModel;
    }

    public function getDashboardData(array $filters, int $page = 1): array
    {
        $limit = 5;
        $offset = ($page - 1) * $limit;

        $commandes = $this->orderModel->getOrders($filters, $limit, $offset);
        $totalCommandes = $this->orderModel->countOrders($filters);
        $totalPages = ceil($totalCommandes / $limit);

        return [
            'commandes' => $commandes,
            'statuses' => $this->orderModel->getStatuses(),
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalCommandes' => $totalCommandes
        ];
    }

    public function getAddOrderData(): array
    {
        return [
            'books' => $this->orderModel->getAvailableBooks()
        ];
    }

    public function createOrderOnSite(string $nom_client, array $book_ids, array $quantites, int $user_id): bool
    {
        $total_commande = 0;
        $items = [];

        foreach ($book_ids as $index => $book_id) {
            $quantite = (int) $quantites[$index];
            if ($quantite <= 0) continue;

            $book = $this->orderModel->getBookByIdForSale((int) $book_id);
            
            if ($book && $book->stock_actuel >= $quantite) {
                $total_commande += ($book->prix * $quantite);
                $items[] = [
                    'book_id' => (int) $book_id,
                    'quantite' => $quantite,
                    'prix_unitaire' => $book->prix
                ];
            }
        }

        if (empty($items)) return false;

        $client_id = $this->orderModel->createClient($nom_client);
        $order_id = $this->orderModel->createOrder($client_id, $user_id, $total_commande, 'sur_place');

        foreach ($items as $item) {
            $this->orderModel->addOrderItem($order_id, $item['book_id'], $item['quantite'], $item['prix_unitaire']);
            $this->orderModel->updateStock($item['book_id'], $item['quantite']);
            $this->orderModel->addStockMovement($item['book_id'], $user_id, 'sortie', $item['quantite']);
        }

        // Statut 2 = Payée (pour les ventes sur place, on considère que c'est payé immédiatement)
        $this->orderModel->addOrderHistory($order_id, 2, $user_id);

        return true;
    }

    public function getFactureData(int $order_id): array
    {
        return [
            'commande' => $this->orderModel->getOrderById($order_id),
            'items' => $this->orderModel->getOrderItems($order_id),
            'historique' => $this->orderModel->getOrderHistory($order_id) // <-- Ajout
        ];
    }



    // ... (code existant)

    public function expedierCommande(int $order_id, int $user_id): bool
    {
        $commande = $this->orderModel->getOrderById($order_id);
        if (!$commande || $commande->statut !== 'Payée') {
            return false;
        }

        $status_expedie_id = $this->orderModel->getStatusIdByName('Expédiée');
        if (!$status_expedie_id) return false;

        $this->orderModel->updateOrderStatus($order_id, $status_expedie_id, $user_id);
        return true;
    }

    // --- NOUVELLE MÉTHODE : Annuler une commande ---
    public function annulerCommande(int $order_id, int $user_id): bool
    {
        $commande = $this->orderModel->getOrderById($order_id);
        
        // On ne peut annuler qu'une commande "En attente" ou "Payée"
        if (!$commande || !in_array($commande->statut, ['En attente', 'Payée'])) {
            return false;
        }

        $status_annulee_id = $this->orderModel->getStatusIdByName('Annulée');
        if (!$status_annulee_id) return false;

        $this->orderModel->updateOrderStatus($order_id, $status_annulee_id, $user_id);
        return true;
    }
}