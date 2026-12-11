<?php
declare(strict_types=1);

namespace App\Controller;

use Flight;
use App\Services\Auth;
use App\Services\BibliothecaireService;
use flight\Engine;

class BibliothecaireController 
{
    private BibliothecaireService $service;
    private Engine $app;

    public function __construct(BibliothecaireService $service, Engine $app)
    {
        $this->service = $service;
        $this->app = $app;
    }

    public function index() 
    {


        $filters = [
            'search' => trim($this->app->request()->query->search ?? ''),
            'statut_id' => $this->app->request()->query->statut_id ?? '',
            'mode_achat' => $this->app->request()->query->mode_achat ?? '',
            'sort' => $this->app->request()->query->sort ?? 'date_desc'
        ];

        $page = (int) ($this->app->request()->query->page ?? 1);
        if ($page < 1) $page = 1;

        $data = $this->service->getDashboardData($filters, $page);

        $this->app->render('bibliothecaire/accueilBibliothecaire.twig', [
            'commandes' => $data['commandes'],
            'statuses' => $data['statuses'],
            'filters' => $filters,
            'currentPage' => $data['currentPage'],
            'totalPages' => $data['totalPages'],
            'totalCommandes' => $data['totalCommandes']
        ]);
    }

    public function showAddOrder()
    {
        $data = $this->service->getAddOrderData();
        $this->app->render('bibliothecaire/add_order.twig', $data);
    }

     public function addOrder()
    {
        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();
        
        if (!$user) {
            $this->app->redirect('/login');
            return;
        }

        $nom_client = trim($this->app->request()->data->nom_client ?? '');
        $book_ids = $this->app->request()->data->book_id ?? [];
        $quantites = $this->app->request()->data->quantite ?? [];

        // Validation serveur
        $errors = [];
        
        if (empty($nom_client)) {
            $errors[] = "Le nom du client est obligatoire.";
        }

        $validBooks = false;
        foreach ($book_ids as $index => $book_id) {
            if (!empty($book_id) && isset($quantites[$index]) && (int)$quantites[$index] > 0) {
                $validBooks = true;
                break;
            }
        }

        if (!$validBooks) {
            $errors[] = "Veuillez sélectionner au moins un livre avec une quantité valide.";
        }

        if (!empty($errors)) {
            // On renvoie le formulaire avec les erreurs et les données précédentes
            $data = $this->service->getAddOrderData();
            $data['error'] = implode("<br>", $errors);
            $data['old_input'] = [
                'nom_client' => $nom_client,
                'book_ids' => $book_ids,
                'quantites' => $quantites
            ];
            $this->app->render('bibliothecaire/add_order.twig', $data);
            return;
        }

        $success = $this->service->createOrderOnSite(
            $nom_client,
            $book_ids,
            $quantites,
            (int) $user['id']
        );

        if (!$success) {
            $this->app->redirect('/bibliothecaire/add-order?error=stock');
            return;
        }

        $this->app->redirect('/bibliothecaire?success=1');
    }

    public function showFacture($id)
    {
        $data = $this->service->getFactureData((int) $id);
        $this->app->render('bibliothecaire/facture.twig', $data);
    }

        // ... (code existant)

    public function expedier($id)
    {
        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();
        
        if (!$user) {
            $this->app->redirect('/login');
            return;
        }

        $success = $this->service->expedierCommande((int) $id, (int) $user['id']);

        if ($success) {
            $this->app->redirect('/bibliothecaire?success=expedie');
        } else {
            $this->app->redirect('/bibliothecaire?error=not_paid');
        }
    }

    // --- NOUVELLE MÉTHODE : Annuler ---
    public function annuler($id)
    {
        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();
        
        if (!$user) {
            $this->app->redirect('/login');
            return;
        }

        $success = $this->service->annulerCommande((int) $id, (int) $user['id']);

        if ($success) {
            $this->app->redirect('/bibliothecaire?success=annule');
        } else {
            $this->app->redirect('/bibliothecaire?error=not_cancellable');
        }
    }
}