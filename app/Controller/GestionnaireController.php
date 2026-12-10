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
        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();

        $requestData = $this->app->request()->data;
        
        // Construction manuelle d'un tableau propre
        $data = [
            'titre' => $requestData->titre ?? '',
            'description' => $requestData->description ?? '',
            'prix' => $requestData->prix ?? 0,
            'stock_actuel' => $requestData->stock_actuel ?? 0,
            'categorie_id' => $requestData->categorie_id ?? null,
            'auteur_id' => $requestData->auteur_id ?? null,
            'nouvel_auteur' => $requestData->nouvel_auteur ?? '',
            'nouvelle_categorie' => $requestData->nouvelle_categorie ?? '',
            'promo_pourcentage' => $requestData->promo_pourcentage ?? null,
            'promo_date_debut' => $requestData->promo_date_debut ?? null,
            'promo_date_fin' => $requestData->promo_date_fin ?? null,
        ];

        $this->service->saveBook(
            $data,
            $_FILES['image_file'] ?? null,
            (int) $user['id']
        );

        $this->app->redirect('/gestionnaire?success=created');
    }

        public function update($id)
    {
       

        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();

        $requestData = $this->app->request()->data;
        
        $data = [
            'titre' => $requestData->titre ?? '',
            'description' => $requestData->description ?? '',
            'prix' => $requestData->prix ?? 0,
            'stock_actuel' => $requestData->stock_actuel ?? 0,
            'categorie_id' => $requestData->categorie_id ?? null,
            'auteur_id' => $requestData->auteur_id ?? null,
            'nouvel_auteur' => $requestData->nouvel_auteur ?? '',
            'nouvelle_categorie' => $requestData->nouvelle_categorie ?? '',
            'promo_pourcentage' => $requestData->promo_pourcentage ?? null,
            'promo_date_debut' => $requestData->promo_date_debut ?? null,
            'promo_date_fin' => $requestData->promo_date_fin ?? null,
            'existing_image' => $requestData->existing_image ?? null,
        ];

        $this->service->saveBook(
            $data,
            $_FILES['image_file'] ?? null,
            (int) $user['id'],
            (int) $id
        );

        $this->app->redirect('/gestionnaire?success=updated');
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