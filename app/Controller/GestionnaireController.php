<?php
declare(strict_types=1);

namespace App\Controller;

use Flight;
use App\Services\Auth;
use App\Services\GestionnaireService;
use flight\Engine;

class GestionnaireController 
{
    private GestionnaireService $service;
    private Engine $app;

    public function __construct(GestionnaireService $service, Engine $app)
    {
        $this->service = $service;
        $this->app = $app;
    }

    public function index() 
    {
        $filters = [
            'search' => trim($this->app->request()->query->search ?? ''),
            'categorie_id' => $this->app->request()->query->categorie_id ?? '',
            'stock' => $this->app->request()->query->stock ?? '',
            'promo' => $this->app->request()->query->promo ?? false,
            'sort' => $this->app->request()->query->sort ?? 'date_desc'
        ];

        $data = $this->service->getCatalogue($filters);

        $this->app->render('gestionnaire/accueilGestionnaire.twig', [
            'books' => $data['books'],
            'categories' => $data['categories'],
            'filters' => $filters
        ]);
    }

    public function showCreateForm()
    {
        $data = $this->service->getBookDataForForm();
        $this->app->render('gestionnaire/book_form.twig', $data);
    }

    public function create()
    {
        // Récupération de l'utilisateur connecté
        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();

        // Appel du service
        $this->service->saveBook(
            (array) $this->app->request()->data,
            $_FILES['image_file'] ?? null,
            (int) $user['id']
        );

        $this->app->redirect('/gestionnaire?success=created');
    }

    public function showEditForm($id)
    {
        try {
            $data = $this->service->getBookDataForForm((int) $id);
            $this->app->render('gestionnaire/book_form.twig', $data);
        } catch (\Exception $e) {
            $this->app->halt(404, $e->getMessage());
        }
    }

    public function update($id)
    {
        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();

        $this->service->saveBook(
            (array) $this->app->request()->data,
            $_FILES['image_file'] ?? null,
            (int) $user['id'],
            (int) $id
        );

        $this->app->redirect('/gestionnaire?success=updated');
    }

    public function delete($id)
    {
        $success = $this->service->deleteBook((int) $id);

        if (!$success) {
            $this->app->redirect('/gestionnaire?error=in_use');
            return;
        }

        $this->app->redirect('/gestionnaire?success=deleted');
    }
}