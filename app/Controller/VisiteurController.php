<?php
namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\LivreModel;
use App\Model\CommandeModel;
use App\Services\CommandeService;

class VisiteurController {
    
    private SimplePdo $db;
    private Engine $app;
    private Session $session;
    private LivreModel $livreModel;
    private CommandeModel $commandeModel;
    private CommandeService $commandeService;

    public function __construct(SimplePdo $db, Engine $app, Session $session)
    {
        $this->db = $db;
        $this->app = $app;
        $this->session = $session;
        $this->livreModel = new LivreModel($db);
        $this->commandeModel = new CommandeModel($db);
        $this->commandeService = new CommandeService($this->commandeModel);
    }

    
    public function index() {
        $auteur_id = $_GET['auteur'] ?? null;
        $prix_filtre = $_GET['prix'] ?? null;
        $search = $_GET['search'] ?? null;

      
        $auteurs = $this->livreModel->getAuteurs();
        $categories = $this->livreModel->getCategories();

     
        $livres = $this->livreModel->getLivres($auteur_id, $prix_filtre, $search);

 
        $livresParCategorie = [];
        foreach ($livres as $livre) {
            $nomCategorie = $livre['categorie_nom'] ?? 'Autres';
            $livresParCategorie[$nomCategorie][] = $livre;
        }

        $this->app->render('visiteur/accueil.twig', [
            'livresParCategorie' => $livresParCategorie,
            'auteurs' => $auteurs,
            'categories' => $categories,
            'auteur_actif' => $auteur_id,
            'prix_actif' => $prix_filtre,
            'search_actif' => $search
        ]);
    }


    public function details($id) {
        $livre = $this->livreModel->getLivreParId($id);
        if (!$livre) $this->app->halt(404, "Livre non trouvé");
        $this->app->render('visiteur/detailsLivre.twig', ['livre' => $livre]);
    }


    public function commande($id) {
        $client_id = $this->session->get('client_id') ?? 1;
        $order_id = $this->commandeModel->getCommandeEnCours($client_id);
        
        $livre = $this->livreModel->getLivreParId($id);
        if ($livre) {
            $this->commandeModel->ajouterLivre($order_id, $id, $livre['prix']);
        }
        $this->app->redirect('/panier');
    }


    public function panier() {
        $client_id = $this->session->get('client_id') ?? 1;
        $order_id = $this->commandeModel->getCommandeEnCours($client_id);
        
        $panier = $this->commandeModel->getPanier($order_id);
        $total = $this->commandeModel->getTotal($order_id);

        $this->app->render('visiteur/commande.twig', [
            'panier' => $panier,
            'total' => $total
        ]);
    }


    public function supprimerDuPanier($id) {
        $client_id = $this->session->get('client_id') ?? 1;
        $order_id = $this->commandeModel->getCommandeEnCours($client_id);
        
        $this->commandeModel->supprimerArticle($id, $order_id);
        $this->app->redirect('/panier');
    }


    public function validerCommande() {
        $client_id = $this->session->get('client_id');

        if (!$client_id) {
            $email_unique = 'visiteur_' . time() . '@temp.com';
            $this->db->runQuery(
                "INSERT INTO clients (nom, email) VALUES (?, ?)", 
                ['Visiteur Anonyme', $email_unique]
            );
            $client_id = $this->db->lastInsertId();
            $this->session->set('client_id', $client_id);
        }

        $order_id = $this->commandeModel->getCommandeEnCours($client_id);
        $this->commandeModel->validerCommande($order_id, $client_id);
        
        $this->app->redirect('/mes-commandes');
    }


    public function mesCommandes() {
        $client_id = $this->session->get('client_id');
        $commandes = $client_id ? $this->commandeService->getCommandes($client_id) : [];
        $this->app->render('visiteur/mesCommandes.twig', ['commandes' => $commandes]);
    }


    public function annulerCommande($id) {
        $client_id = $this->session->get('client_id');
        
        if (!$client_id) {
            $this->app->redirect('/login');
            return;
        }

        $commande = $this->commandeModel->getCommandeById($id);
        
        if ($commande && $commande->client_id == $client_id) {
            $resultat = $this->commandeService->annulerCommande($id);
            
            if ($resultat['success']) {
                $this->app->redirect('/mes-commandes?success=1');
            } else {
                $this->app->redirect('/mes-commandes?error=delai_depasse');
            }
        } else {
            $this->app->redirect('/mes-commandes?error=not_found');
        }
    }
}