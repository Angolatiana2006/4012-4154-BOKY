<?php

namespace App\Services;

use App\Model\AdminModel;

class AdminService
{
    private AdminModel $adminModel;

    public function __construct(AdminModel $adminModel)
    {
        $this->adminModel = $adminModel;
    }

    public function getToutesCommandes($recherche = '', $statut = '')
    {
        return $this->adminModel->getToutesCommandes(
            $recherche,
            $statut
        );
    }

    public function getJournal($userId = '', $action = '', $debut ='', $fin = ''){
        return$this->adminModel->getJournal(
            $userId,
            $action,
            $debut,
            $fin
        );
    }
}