<?php
namespace App\Model;

use flight\database\SimplePdo;

class LivreModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }


    public function getAuteurs()
    {
        return $this->db->fetchAll("SELECT id, nom, prenom FROM auteurs");
    }


    public function getCategories()
    {
        return $this->db->fetchAll("SELECT id, nom FROM categories ORDER BY nom ASC");
    }


    public function getLivres($auteur_id = null, $prix_filtre = null, $search = null)
    {
        $sql = "SELECT b.*, a.nom AS auteur_nom, c.nom AS categorie_nom
                FROM books b
                JOIN auteurs a ON b.auteur_id = a.id
                JOIN categories c ON b.categorie_id = c.id
                WHERE 1=1";

        $params = [];

        if ($auteur_id) {
            $sql .= " AND a.id = ?";
            $params[] = $auteur_id;
        }

        if ($search !== null && trim($search) !== '') {
            $sql .= " AND b.titre LIKE ?";
            $params[] = '%' . trim($search) . '%';
        }

        if ($prix_filtre === 'moins_cher') {
            $sql .= " ORDER BY b.prix ASC";
        } elseif ($prix_filtre === 'plus_cher') {
            $sql .= " ORDER BY b.prix DESC";
        } else {
            $sql .= " ORDER BY c.nom ASC, b.titre ASC";
        }

        return $this->db->fetchAll($sql, $params);
    }


    public function getLivreParId($id)
    {
        $sql = "SELECT b.*, a.nom AS auteur_nom, c.nom AS categorie_nom 
                FROM books b 
                JOIN auteurs a ON b.auteur_id = a.id 
                JOIN categories c ON b.categorie_id = c.id
                WHERE b.id = ?";
        return $this->db->fetchRow($sql, [$id]);
    }
}