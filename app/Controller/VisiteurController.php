<?php
namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\LivreModel;
use App\Model\CommandeModel;
use App\Services\CommandeService;
use App\Services\Auth;

class VisiteurController
{
    private SimplePdo $db;
    private Engine $app;
    private Session $session;
    private LivreModel $livreModel;
    private CommandeModel $commandeModel;
    private CommandeService $commandeService;
    private Auth $auth;

    public function __construct(
        SimplePdo $db,
        Engine $app,
        Session $session,
        Auth $auth
    ) {
        $this->db = $db;
        $this->app = $app;
        $this->session = $session;
        $this->auth = $auth;

        $this->livreModel = new LivreModel($db);
        $this->commandeModel = new CommandeModel($db);
        $this->commandeService = new CommandeService($this->commandeModel);
    }

    private function getClientId()
    {
        $user = $this->auth->getUser();

        if ($user && isset($user['id'])) {
            return $user['id'];
        }

        return $this->session->get('client_id');
    }

    public function index()
    {
        try {
            $auteur_id = $_GET['auteur'] ?? null;
            $prix_filtre = $_GET['prix'] ?? null;
            $search = trim($_GET['search'] ?? '');

            $auteurs = $this->livreModel->getAuteurs();
            $categories = $this->livreModel->getCategories();

            $livres = $this->livreModel->getLivres(
                $auteur_id,
                $prix_filtre,
                $search
            );

            $livresParCategorie = [];

            foreach ($livres as $livre) {
                $nomCategorie = $livre['categorie_nom'] ?? 'Autres';
                $livresParCategorie[$nomCategorie][] = $livre;
            }

            $paramsRetour = [];

            if ($auteur_id) {
                $paramsRetour['auteur'] = $auteur_id;
            }

            if ($prix_filtre) {
                $paramsRetour['prix'] = $prix_filtre;
            }

            if ($search !== '') {
                $paramsRetour['search'] = $search;
            }

            $queryRetour = http_build_query($paramsRetour);

            $this->app->render('visiteur/accueil.twig', [
                'livresParCategorie' => $livresParCategorie,
                'auteurs' => $auteurs,
                'categories' => $categories,
                'auteur_actif' => $auteur_id,
                'prix_actif' => $prix_filtre,
                'search_actif' => $search,
                'query_retour' => $queryRetour
            ]);

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->halt(500, 'Une erreur technique est survenue.');
        }
    }

    public function details($id)
    {
        try {
            $livre = $this->livreModel->getLivreParId($id);

            if (!$livre) {
                $this->app->halt(404, 'Livre non trouvé.');
                return;
            }

            $paramsRetour = [];

            foreach (['auteur', 'prix', 'search'] as $param) {
                if (!empty($_GET[$param])) {
                    $paramsRetour[$param] = $_GET[$param];
                }
            }

            $this->app->render('visiteur/detailsLivre.twig', [
                'livre' => $livre,
                'query_retour' => http_build_query($paramsRetour)
            ]);

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->halt(500, 'Une erreur technique est survenue.');
        }
    }

    public function commande($id)
    {
        try {
            $livre = $this->livreModel->getLivreParId($id);

            if (!$livre) {
                $this->app->redirect('/visiteur?error=livre_introuvable');
                return;
            }

            $client_id = $this->getClientId();

            if (!$client_id) {
                $email_unique = 'visiteur_' . bin2hex(random_bytes(8)) . '@temp.com';

                $this->db->runQuery(
                    "INSERT INTO clients (nom, email) VALUES (?, ?)",
                    ['Visiteur Anonyme', $email_unique]
                );

                $client_id = $this->db->lastInsertId();
                $this->session->set('client_id', $client_id);
            }

            $order_id = $this->commandeModel->getCommandeEnCours($client_id);

            $this->commandeModel->ajouterLivre(
                $order_id,
                $id,
                $livre['prix']
            );

            $this->app->redirect('/panier?success=ajout');

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->redirect('/panier?error=technique');
        }
    }

    public function panier()
    {
        $client_id = $this->getClientId();

        if (!$client_id) {
            $this->app->redirect('/visiteur');
            return;
        }

        try {
            $order_id = $this->commandeModel->getCommandeEnCours($client_id);

            $panier = $this->commandeModel->getPanier($order_id);
            $total = $this->commandeModel->getTotal($order_id);

            $this->app->render('visiteur/commande.twig', [
                'panier' => $panier,
                'total' => $total
            ]);

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->halt(500, 'Impossible de charger votre panier.');
        }
    }

    public function supprimerDuPanier($id)
    {
        $client_id = $this->getClientId();

        if (!$client_id) {
            $this->app->redirect('/login');
            return;
        }

        try {
            $order_id = $this->commandeModel->getCommandeEnCours($client_id);

            $this->commandeModel->supprimerArticle($id, $order_id);

            $this->app->redirect('/panier?success=suppression');

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->redirect('/panier?error=technique');
        }
    }

    public function validerCommande()
    {
        $client_id = $this->getClientId();

        if (!$client_id) {
            $this->app->redirect('/login');
            return;
        }

        try {
            $order_id = $this->commandeModel->getCommandeEnCours($client_id);

            if ($this->commandeModel->getTotal($order_id) <= 0) {
                $this->app->redirect('/panier?error=panier_vide');
                return;
            }

            $this->commandeModel->validerCommande($order_id, $client_id);

            $this->app->redirect('/mes-commandes?success=validation');

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->redirect('/panier?error=technique');
        }
    }

    public function mesCommandes()
    {
        $client_id = $this->getClientId();

        if (!$client_id) {
            $this->app->redirect('/login');
            return;
        }

        try {
            $commandes = $this->commandeService->getCommandes($client_id);

            $this->app->render('visiteur/mesCommandes.twig', [
                'commandes' => $commandes
            ]);

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->halt(500, 'Impossible de charger vos commandes.');
        }
    }

    public function detailCommande($id)
    {
        $client_id = $this->getClientId();

        if (!$client_id) {
            $this->app->redirect('/login');
            return;
        }

        try {
            $commande = $this->commandeModel->getCommandeAvecClient($id);

            if (!$commande) {
                $this->app->halt(404, 'Commande introuvable.');
                return;
            }

            if ((int)$commande['client_id'] !== (int)$client_id) {
                $this->app->halt(403, 'Vous ne pouvez pas consulter cette commande.');
                return;
            }

            $details = $this->commandeModel->getDetailsCommande($id);
            $historique = $this->commandeModel->getHistoriqueStatuts($id);

            $this->app->render('visiteur/detailCommande.twig', [
                'commande' => $commande,
                'details' => $details,
                'historique' => $historique
            ]);

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->halt(500, 'Impossible de charger le détail de la commande.');
        }
    }

    public function annulerCommande($id)
    {
        $client_id = $this->getClientId();

        if (!$client_id) {
            $this->app->redirect('/login');
            return;
        }

        try {
            $commande = $this->commandeModel->getCommandeById($id);

            if (!$commande || (int)$commande['client_id'] !== (int)$client_id) {
                $this->app->redirect('/mes-commandes?error=not_found');
                return;
            }

            $resultat = $this->commandeService->annulerCommande($id);

            if ($resultat['success']) {
                $this->app->redirect('/mes-commandes?success=annulation');
                return;
            }

            $this->app->redirect(
                '/mes-commandes?error=' . urlencode($resultat['code'])
            );

        } catch (\Throwable $e) {
            error_log($e->getMessage());
            $this->app->redirect('/mes-commandes?error=technique');
        }
    }
}