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
        try {
            $commande = $this->commandeModel->getCommandeById($order_id);

            if (!$commande) {
                return [
                    'success' => false,
                    'code' => 'not_found',
                    'message' => 'Commande introuvable.'
                ];
            }

            $commandes = $this->commandeModel->getCommandesVisiteur(
                $commande['client_id']
            );

            $statut = null;

            foreach ($commandes as $item) {
                if ((int)$item['id'] === (int)$order_id) {
                    $statut = $item['statut'];
                    break;
                }
            }

            if (!in_array($statut, ['En attente', 'Payée'], true)) {
                return [
                    'success' => false,
                    'code' => 'statut_invalide',
                    'message' => 'Cette commande ne peut plus être annulée.'
                ];
            }

            $date_commande = strtotime($commande['date_creation']);

            if ($date_commande === false) {
                return [
                    'success' => false,
                    'code' => 'technique',
                    'message' => 'Date de commande invalide.'
                ];
            }

            $heures_ecoulees = (time() - $date_commande) / 3600;

            if ($heures_ecoulees > 24) {
                return [
                    'success' => false,
                    'code' => 'delai_depasse',
                    'message' => 'Le délai de 24 heures est dépassé.'
                ];
            }

            $this->commandeModel->changerStatut($order_id, 4);

            return [
                'success' => true,
                'code' => 'annulation',
                'message' => 'Commande annulée avec succès.'
            ];

        } catch (\Throwable $e) {
            error_log($e->getMessage());

            return [
                'success' => false,
                'code' => 'technique',
                'message' => 'Une erreur technique est survenue.'
            ];
        }
    }
}
