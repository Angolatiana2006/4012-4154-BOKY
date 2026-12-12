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

                // --- VALIDATION SERVEUR ---
        $errors = [];
        if ($data['titre'] === '') $errors[] = "Le titre est obligatoire.";
        if (empty($data['auteur_id']) && $data['nouvel_auteur'] === '') $errors[] = "L'auteur est obligatoire.";
        if (empty($data['categorie_id']) && $data['nouvelle_categorie'] === '') $errors[] = "La catégorie est obligatoire.";
        if (!is_numeric($data['prix']) || $data['prix'] <= 0) $errors[] = "Le prix doit être un nombre supérieur à 0.";
        if (!is_numeric($data['stock_actuel']) || $data['stock_actuel'] < 0) $errors[] = "Le stock doit être un nombre positif.";

        // Validation promo
        $hasPromo = !empty($data['promo_pourcentage']) || !empty($data['promo_date_debut']) || !empty($data['promo_date_fin']);
        if ($hasPromo) {
            if (empty($data['promo_pourcentage'])) $errors[] = "Le pourcentage de réduction est requis.";
            if (empty($data['promo_date_debut'])) $errors[] = "La date de début est requise.";
            if (empty($data['promo_date_fin'])) $errors[] = "La date de fin est requise.";
            if (!empty($data['promo_date_debut']) && !empty($data['promo_date_fin']) && $data['promo_date_debut'] >= $data['promo_date_fin']) {
                $errors[] = "La date de fin doit être après la date de début.";
            }
        }

        if (!empty($errors)) {
            // On réaffiche le formulaire avec les erreurs et les données saisies
            $formData = $this->service->getBookDataForForm();
            $formData['error'] = implode("<br>", $errors);
            $formData['old_input'] = $data;
            $this->app->render('gestionnaire/book_form.twig', $formData);
            return;
        }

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

                // --- VALIDATION SERVEUR ---
        $errors = [];
        if ($data['titre'] === '') $errors[] = "Le titre est obligatoire.";
        if (empty($data['auteur_id']) && $data['nouvel_auteur'] === '') $errors[] = "L'auteur est obligatoire.";
        if (empty($data['categorie_id']) && $data['nouvelle_categorie'] === '') $errors[] = "La catégorie est obligatoire.";
        if (!is_numeric($data['prix']) || $data['prix'] <= 0) $errors[] = "Le prix doit être un nombre supérieur à 0.";
        if (!is_numeric($data['stock_actuel']) || $data['stock_actuel'] < 0) $errors[] = "Le stock doit être un nombre positif.";

        // Validation promo
        $hasPromo = !empty($data['promo_pourcentage']) || !empty($data['promo_date_debut']) || !empty($data['promo_date_fin']);
        if ($hasPromo) {
            if (empty($data['promo_pourcentage'])) $errors[] = "Le pourcentage de réduction est requis.";
            if (empty($data['promo_date_debut'])) $errors[] = "La date de début est requise.";
            if (empty($data['promo_date_fin'])) $errors[] = "La date de fin est requise.";
            if (!empty($data['promo_date_debut']) && !empty($data['promo_date_fin']) && $data['promo_date_debut'] >= $data['promo_date_fin']) {
                $errors[] = "La date de fin doit être après la date de début.";
            }
        }

        if (!empty($errors)) {
            // On réaffiche le formulaire avec les erreurs et les données saisies
            $formData = $this->service->getBookDataForForm();
            $formData['error'] = implode("<br>", $errors);
            $formData['old_input'] = $data;
            $this->app->render('gestionnaire/book_form.twig', $formData);
            return;
        }
        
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

        $auth = Flight::make(Auth::class);
        $user = $auth->getUser();
        
        if ($user) {
            $adminModel = new \App\Model\AdminModel($this->app->db());
            
            $adminModel->enregistrerLog(
                (int) $user['id'],
                'DELETE_BOOK',
                'book#' . $id,
                'Livre supprimé définitivement par ' . $user['nom']
            );
        }

        $this->app->redirect('/gestionnaire?success=deleted');
    }
}