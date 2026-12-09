<?php
declare(strict_types=1);

namespace App\Services;

use App\Model\BookModel;
use App\Services\Auth;

class GestionnaireService
{
    private BookModel $bookModel;

    public function __construct(BookModel $bookModel)
    {
        $this->bookModel = $bookModel;
    }

    public function getCatalogue(array $filters): array
    {
        return [
            'books' => $this->bookModel->getBooks($filters),
            'categories' => $this->bookModel->getCategories()
        ];
    }

    public function getBookDataForForm(int $id = null): array
    {
        $data = [
            'book' => null,
            'promo' => null,
            'categories' => $this->bookModel->getCategories(),
            'auteurs' => $this->bookModel->getAuteurs()
        ];

        if ($id !== null) {
            $book = $this->bookModel->getBookById($id);
            if (!$book) {
                throw new \Exception("Livre introuvable");
            }
            $data['book'] = $book;
            $data['promo'] = $this->bookModel->getPromoForBook($id);
        }

        return $data;
    }

    public function saveBook(array $data, ?array $file, int $userId, ?int $id = null): void
    {
        // 1. Résoudre l'auteur (existant ou nouveau)
        $auteur_id = $data['auteur_id'] ?? null;
        if (!empty($data['nouvel_auteur'])) {
            $nom = trim($data['nouvel_auteur']);
            $existing = $this->bookModel->findAuteurByName($nom);
            $auteur_id = $existing ? $existing->id : $this->bookModel->createAuteur($nom);
        }

        // 2. Résoudre la catégorie (existante ou nouvelle)
        $categorie_id = $data['categorie_id'] ?? null;
        if (!empty($data['nouvelle_categorie'])) {
            $nom = trim($data['nouvelle_categorie']);
            $existing = $this->bookModel->findCategorieByName($nom);
            $categorie_id = $existing ? $existing->id : $this->bookModel->createCategorie($nom);
        }

        // On injecte les ID résolus dans les données pour le modèle
        $data['auteur_id'] = $auteur_id;
        $data['categorie_id'] = $categorie_id;

        // 3. Gérer l'image
        $imagePath = $data['existing_image'] ?? null;
        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $imagePath = $this->uploadImage($file);
        }

        // 4. Créer ou Mettre à jour le livre
        if ($id === null) {
            $book_id = $this->bookModel->createBook($data, $imagePath);
            $this->bookModel->addHistory($book_id, $userId, 'creation', ['titre' => $data['titre'], 'prix' => $data['prix']]);
        } else {
            $book_id = $id;
            $this->bookModel->updateBook($id, $data, $imagePath);
            $this->bookModel->addHistory($book_id, $userId, 'modification', ['titre' => $data['titre'], 'prix' => $data['prix'], 'stock' => $data['stock_actuel']]);
        }

        // 5. Gérer la promotion
        $this->handlePromotion($book_id, $data);
    }

    public function deleteBook(int $id): bool
    {
        // Vérifier si le livre est lié à des commandes
        if ($this->bookModel->isBookInOrders($id)) {
            return false; // Impossible de supprimer
        }

        // Nettoyer les promos et supprimer le livre
        $this->bookModel->deletePromotionForBook($id);
        $this->bookModel->deleteBook($id);
        return true;
    }

    // --- Méthodes privées (Logique pure) ---

    private function handlePromotion(int $book_id, array $data): void
    {
        $hasPromoData = !empty($data['promo_pourcentage']) && !empty($data['promo_date_debut']) && !empty($data['promo_date_fin']);
        
        if ($hasPromoData) {
            $existingPromo = $this->bookModel->getPromoForBook($book_id);
            if ($existingPromo) {
                $this->bookModel->updatePromotion($existingPromo->id, $data['promo_pourcentage'], $data['promo_date_debut'], $data['promo_date_fin']);
            } else {
                $this->bookModel->addPromotion($book_id, $data['promo_pourcentage'], $data['promo_date_debut'], $data['promo_date_fin']);
            }
        } else {
            // Si les champs sont vides, on supprime la promo
            $this->bookModel->deletePromotionForBook($book_id);
        }
    }

    private function uploadImage(array $file): ?string
    {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize = 5 * 1024 * 1024;

        if (!in_array($file['type'], $allowedTypes) || $file['size'] > $maxSize) {
            return null;
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('book_') . '.' . $extension;
        $destination = __DIR__ . '/../../public/images/' . $filename;
        
        if (!is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0775, true);
        }

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return '/images/' . $filename;
        }

        return null;
    }
}