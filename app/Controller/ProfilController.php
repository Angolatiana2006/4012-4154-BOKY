<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\Auth;
use App\Services\ProfilService;
use flight\Engine;
use flight\Session;

class ProfilController
{
    private Auth $auth;
    private ProfilService $service;
    private Engine $app;
    private Session $session;

    public function __construct(Auth $auth, ProfilService $service, Engine $app, Session $session)
    {
        $this->auth = $auth;
        $this->service = $service;
        $this->app = $app;
        $this->session = $session;
    }

    public function index()
    {
        $user = $this->auth->getUser();
        $userData = $this->service->getUserData($user['id'], $user['type']);

        $this->app->render('auth/profil.twig', [
            'user_data' => $userData,
            'show_header' => true
        ]);
    }

        public function update()
    {
        $user = $this->auth->getUser();
        $requestData = $this->app->request()->data;

        // On convertit l'objet en tableau associatif
        $data = [
            'nom' => $requestData->nom ?? '',
            'email' => $requestData->email ?? '',
            'old_password' => $requestData->old_password ?? '',
            'new_password' => $requestData->new_password ?? ''
        ];

        $result = $this->service->updateProfile(
            $user['id'],
            $user['type'],
            $data
        );

        if (!$result['success']) {
            // Réafficher le formulaire avec les erreurs et les données saisies
            $this->app->render('auth/profil.twig', [
                'user_data' => (object) [
                    'nom' => $requestData->nom ?? '',
                    'email' => $requestData->email ?? ''
                ],
                'error' => implode("<br>", $result['errors']),
                'show_header' => true
            ]);
            return;
        }

        // Mettre à jour la session
        $sessionUser = $this->auth->getUser();
        $sessionUser['nom'] = $result['data']['nom'];
        $sessionUser['email'] = $result['data']['email'];
        $this->session->set('user', $sessionUser);

        // Si le mot de passe a été changé, on déconnecte et on redirige vers login
        if (!empty($data['new_password'])) {
            $this->auth->logout();
            $this->app->redirect('/login?updated=1');
            return;
        }

        // Sinon, on reste sur le profil avec un message de succès
        $this->app->redirect('/profil?success=1');
    }
}