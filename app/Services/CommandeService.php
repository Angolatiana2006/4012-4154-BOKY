<?php
namespace App\Services;

use App\Model\CommandeModel;

class CommandeService
{
    private CommandeModel $commandeModel;

    public function __construct(CommandeModel $commandeModel)
    {
        $this->commandeModel = $commandeModel;
    }


    public function getCommandes($client_id)
    {
        return $this->commandeModel->getCommandesVisiteur($client_id);
    }


    public function annulerCommande($order_id)
    {
        $commande = $this->commandeModel->getCommandeById($order_id);

        if (!$commande) {
            return ['success' => false, 'message' => 'Commande introuvable.'];
        }


        $date_commande = strtotime($commande['date_creation']);
        $maintenant = time();
        $heures_ecoulees = ($maintenant - $date_commande) / 3600;

        if ($heures_ecoulees > 24) {
            return ['success' => false, 'message' => 'Délai dépassé (plus de 24h).'];
        }


        $this->commandeModel->changerStatut($order_id, 4);
        
        return ['success' => true, 'message' => 'Commande annulée avec succès.'];
    }
}