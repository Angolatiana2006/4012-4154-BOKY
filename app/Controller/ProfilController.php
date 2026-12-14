<?php
declare(strict_types=1);

namespace App\Controller;

use App\Services\Auth;
use App\Services\ProfilService;
use App\Services\PreferenceService;
use App\Model\PreferenceModel;
use flight\database\SimplePdo; // <-- Ajout
use flight\Engine;
use flight\Session;

class ProfilController
{
    private Auth $auth;
    private ProfilService $service;
    private Engine $app;
    private Session $session;
    private SimplePdo $db; // <-- Ajout

    public function __construct(Auth $auth, ProfilService $service, Engine $app, Session $session, SimplePdo $db)
    {
        $this->auth = $auth;
        $this->service = $service;
        $this->app = $app;
        $this->session = $session;
        $this->db = $db; // <-- Ajout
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

        $sessionUser = $this->auth->getUser();
        $sessionUser['nom'] = $result['data']['nom'];
        $sessionUser['email'] = $result['data']['email'];
        $this->session->set('user', $sessionUser);

        if (!empty($data['new_password'])) {
            $this->auth->logout();
            $this->app->redirect('/login?updated=1');
            return;
        }

        $this->app->redirect('/profil?success=1');
    }

    // Affiche la page des préférences
    public function showPreferences()
    {
        $user = $this->auth->getUser();
        
        $prefService = new PreferenceService(new PreferenceModel($this->db));
        $preferences = $prefService->getUserPreferences($user['id']);

        $this->app->render('auth/preferences.twig', [
            'preferences' => $preferences,
            'show_header' => true
        ]);
    }

    // Enregistre les préférences
    public function savePreferences()
    {
        $user = $this->auth->getUser();
        $requestData = $this->app->request()->data;

        $prefService = new PreferenceService(new PreferenceModel($this->db));
        $result = $prefService->updatePreferences($user['id'], (array) $requestData);

        if (!$result['success']) {
            $preferences = $prefService->getUserPreferences($user['id']);
            $this->app->render('auth/preferences.twig', [
                'preferences' => $preferences,
                'error' => implode("<br>", $result['errors']),
                'show_header' => true
            ]);
            return;
        }

        $this->app->redirect('/profil/preferences?success=1');
    }
}