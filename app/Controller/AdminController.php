<?php
namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use App\Model\AdminModel;
use App\Services\AdminService;

class AdminController
{
    private SimplePdo $db;
    private Engine $app;
    private AdminModel $adminModel;
    private AdminService $adminService;

    public function __construct(SimplePdo $db, Engine $app)
    {
        $this->db = $db;
        $this->app = $app;
        $this->adminModel = new AdminModel($db);
        $this->adminService = new AdminService (
            $this->adminModel
        );
    }

    public function dashboard()
    {

        $periode = $_GET['periode'] ?? 'mois';

        $debut = null;
        $fin = null;

        $aujourdHui = date('Y-m-d');

        switch ($periode) {

            case 'jour':
                $debut = $aujourdHui;
                $fin = $aujourdHui;
                $format = '%H:00';
                break;

            case 'mois':
                $debut = date('Y-m-01');
                $fin = date('Y-m-t');
                $format = '%d/%m';
                break;

            case 'annee':
                $debut = date('Y-01-01');
                $fin = date('Y-12-31');
                $format = '%m';
                break;

            case 'personnalisee':
                $debut = $_GET['debut'] ?? '';
                $fin = $_GET['fin'] ?? '';


                $dateDebut = \DateTime::createFromFormat('Y-m-d', $debut);
                $dateFin = \DateTime::createFromFormat('Y-m-d', $fin);

                if (
                    !$dateDebut ||
                    !$dateFin ||
                    $dateDebut->format('Y-m-d') !== $debut ||
                    $dateFin->format('Y-m-d') !== $fin ||
                    $debut > $fin
                ) {
                    $periode = 'mois';
                    $debut = date('Y-m-01');
                    $fin = date('Y-m-t');
                }

                $difference = (strtotime($fin) - strtotime($debut)) / 86400;

                $format = $difference <= 31 ? '%d/%m' : '%Y-%m';
                break;

            case 'tout':
                $debut = null;
                $fin = null;
                $format = '%Y-%m';
                break;

            default:
                $periode = 'mois';
                $debut = date('Y-m-01');
                $fin = date('Y-m-t');
                $format = '%d/%m';
                break;
        }


        $ca_total = $this->adminModel->getChiffreAffaireTotal(
            $debut,
            $fin
        );

        $commandes_jour = $this->adminModel->getCommandesDuJour();

        $commandes_attente = $this->adminModel->getCommandesEnAttente(
            $debut,
            $fin
        );

        $total_stock = $this->adminModel->getTotalLivresEnStock();

        $ruptures = $this->adminModel->getLivresEnRupture();
        $commandes_retard = $this->adminModel->getCommandesEnRetard();


        $evolution = $this->adminModel->getEvolutionCA(
            $debut,
            $fin,
            $format
        );


        $dernieres_commandes = $this->adminModel->getDernieresCommandes(
            $debut,
            $fin
        );

        $this->app->render('admin/dashboard.twig', [

            'ca_total' => $ca_total,
            'commandes_jour' => $commandes_jour,
            'commandes_attente' => $commandes_attente,
            'total_stock' => $total_stock,
            'ruptures' => $ruptures,
            'commandes_retard' => $commandes_retard,
            'evolution' => json_encode(
                $evolution,
                JSON_UNESCAPED_UNICODE
            ),

            'dernieres_commandes' => $dernieres_commandes,

            'periode' => $periode,
            'debut' => $debut,
            'fin' => $fin
        ]);
    }


    public function commandes()
    {

        $recherche = trim($_GET['recherche'] ?? '');
        $statut = trim($_GET['statut'] ?? '');


        $commandes = $this->adminService->getToutesCommandes(
            $recherche,
            $statut
        );


        $this->app->render('admin/commandes.twig', [
            'commandes' => $commandes,
            'recherche' => $recherche,
            'statut_selectionne' => $statut
        ]);
    }

        public function journal()
    {
        $userId = $_GET['utilisateur'] ?? null;
        $action = $_GET['action'] ?? null;
        $debut  = $_GET['debut'] ?? null;
        $fin    = $_GET['fin'] ?? null;

        $logs = $this->adminService->getJournal(
            $userId,
            $action,
            $debut,
            $fin
        );

       
        $this->app->render('admin/journal.twig', [
            'logs'        => $logs,        
            'utilisateur' => $userId,      
            'action'  => $action,      
            'debut'       => $debut,
            'fin'         => $fin
        ]);
    }

}
