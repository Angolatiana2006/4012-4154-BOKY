<?php

namespace App\Model;

use flight\database\SimplePdo;

class AdminModel
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    private function getDernierStatutSQL()
    {
        return "
            SELECT oh.order_id, oh.status_id
            FROM order_history oh
            WHERE oh.id = (
                SELECT h.id
                FROM order_history h
                WHERE h.order_id = oh.order_id
                ORDER BY h.date_modification DESC, h.id DESC
                LIMIT 1
            )
        ";
    }

    private function ajouterFiltreDate(&$sql, &$params, $debut, $fin)
    {
        if ($debut) {
            $sql .= " AND date(o.date_creation) >= date(?)";
            $params[] = $debut;
        }

        if ($fin) {
            $sql .= " AND date(o.date_creation) <= date(?)";
            $params[] = $fin;
        }
    }

    public function getChiffreAffaireTotal($debut = null, $fin = null)
    {
        $sql = "
            SELECT COALESCE(SUM(o.total), 0) AS total
            FROM orders o
            JOIN (" . $this->getDernierStatutSQL() . ") dernier
                ON dernier.order_id = o.id
            WHERE dernier.status_id IN (2, 3)
        ";

        $params = [];

        $this->ajouterFiltreDate($sql, $params, $debut, $fin);

        $result = $this->db->fetchRow($sql, $params);

        return (float) ($result['total'] ?? 0);
    }

    public function getCommandesDuJour()
    {
        $result = $this->db->fetchRow("
            SELECT COUNT(*) AS total
            FROM orders
            WHERE date(date_creation) = date('now', 'localtime')
        ");

        return (int) ($result['total'] ?? 0);
    }

    public function getCommandesEnAttente($debut = null, $fin = null)
    {
        $sql = "
            SELECT COUNT(*) AS total
            FROM orders o
            JOIN (" . $this->getDernierStatutSQL() . ") dernier
                ON dernier.order_id = o.id
            JOIN order_statuses s
                ON s.id = dernier.status_id
            WHERE LOWER(s.libelle) LIKE '%attente%'
        ";

        $params = [];

        $this->ajouterFiltreDate($sql, $params, $debut, $fin);

        $result = $this->db->fetchRow($sql, $params);

        return (int) ($result['total'] ?? 0);
    }

    public function getTotalLivresEnStock()
    {
        $result = $this->db->fetchRow("
            SELECT COALESCE(SUM(stock_actuel), 0) AS total
            FROM books
        ");

        return (int) ($result['total'] ?? 0);
    }

    public function getLivresEnRupture()
    {
        return $this->db->fetchAll("
            SELECT id, titre, stock_actuel
            FROM books
            WHERE stock_actuel < 5
            ORDER BY stock_actuel ASC
        ");
    }

    public function getEvolutionCA($debut, $fin, $format)
    {
        $sql = "
            SELECT
                strftime(?, o.date_creation) AS periode,
                SUM(o.total) AS total
            FROM orders o
            JOIN (" . $this->getDernierStatutSQL() . ") dernier
                ON dernier.order_id = o.id
            WHERE dernier.status_id IN (2, 3)
        ";

        $params = [$format];

        $this->ajouterFiltreDate($sql, $params, $debut, $fin);

        $sql .= "
            GROUP BY periode
            ORDER BY periode ASC
        ";

        return $this->db->fetchAll($sql, $params);
    }

    public function getDernieresCommandes($debut = null, $fin = null)
    {
        $sql = "
            SELECT
                o.id,
                o.total,
                o.date_creation,
                COALESCE(c.nom, u.nom, 'Client inconnu') AS client,
                s.libelle AS statut
            FROM orders o

            LEFT JOIN clients c ON c.id = o.client_id
            LEFT JOIN users u ON u.id = o.user_id

            LEFT JOIN (
                " . $this->getDernierStatutSQL() . "
            ) dernier ON dernier.order_id = o.id

            LEFT JOIN order_statuses s ON s.id = dernier.status_id

            WHERE 1 = 1
        ";

        $params = [];

        $this->ajouterFiltreDate($sql, $params, $debut, $fin);

        $sql .= "
            ORDER BY o.date_creation DESC
            LIMIT 8
        ";

        return $this->db->fetchAll($sql, $params);
    }

    public function getToutesCommandes($recherche = '', $statut = '')
    {
        $sql = "
            SELECT
                o.id,
                o.total,
                o.date_creation,
                COALESCE(c.nom, u.nom, 'Client inconnu') AS client,
                s.libelle AS statut

            FROM orders o

            LEFT JOIN clients c ON c.id = o.client_id
            LEFT JOIN users u ON u.id = o.user_id

            LEFT JOIN (
                " . $this->getDernierStatutSQL() . "
            ) dernier ON dernier.order_id = o.id

            LEFT JOIN order_statuses s
                ON s.id = dernier.status_id

            WHERE 1 = 1
        ";

        $params = [];

        if ($recherche !== '') {
            $sql .= "
                AND (
                    CAST(o.id AS TEXT) LIKE ?
                    OR COALESCE(c.nom, u.nom, '') LIKE ?
                )
            ";

            $params[] = '%' . $recherche . '%';
            $params[] = '%' . $recherche . '%';
        }

        if ($statut !== '') {
            $sql .= " AND s.libelle = ?";
            $params[] = $statut;
        }

        $sql .= " ORDER BY o.date_creation DESC";

        return $this->db->fetchAll($sql, $params);
    }

    public function getJournal($userId = null, $action = null, $debut = null, $fin = null)
    {
        $sql = "
            SELECT
                a.id,
                a.action,
                a.cible,
                a.detail,
                a.ip,
                a.date_action,
                COALESCE(u.nom, 'Anonyme / système') AS utilisateur,
                u.email AS email_utilisateur
            FROM audit_logs a
            LEFT JOIN users u ON u.id = a.user_id
            WHERE 1 = 1
        ";

        $params = [];

        if ($userId !== null && $userId !== '') {
           $sql .= " AND u.nom LIKE ?";
            $params[] = '%' . $userId . '%';
        }

        if ($action !== null && $action !== '') {
            $sql .= " AND a.action = ?";
            $params[] = $action;
        }

        if ($debut) {
            $sql .= " AND date(a.date_action) >= date(?)";
            $params[] = $debut;
        }

        if ($fin) {
            $sql .= " AND date(a.date_action) <= date(?)";
            $params[] = $fin;
        }

        $sql .= " ORDER BY a.date_action DESC, a.id DESC";

        return $this->db->fetchAll($sql, $params);
    }


    public function enregistrerLog($userId, $action, $cible = null, $detail = null)
    {
        $sql = "INSERT INTO audit_logs (user_id, action, cible, detail, ip, date_action) VALUES (?, ?, ?, ?, ?, datetime('now', 'localtime'))";

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return $this->db->runQuery($sql, [$userId, $action, $cible, $detail, $ip]);
    }


    public function getCommandesEnRetard()
    {
        $sql = "
            SELECT o.id, o.total, o.date_creation, c.nom AS client
            FROM orders o
            LEFT JOIN clients c ON c.id = o.client_id
            JOIN (
                SELECT oh.order_id, oh.status_id
                FROM order_history oh
                WHERE oh.id = (
                    SELECT h.id FROM order_history h 
                    WHERE h.order_id = oh.order_id 
                    ORDER BY h.date_modification DESC, h.id DESC LIMIT 1
                )
            ) dernier ON dernier.order_id = o.id
            JOIN order_statuses s ON s.id = dernier.status_id
            WHERE LOWER(s.libelle) LIKE '%attente%'
            AND o.date_creation <= datetime('now', '-2 days')
            ORDER BY o.date_creation ASC
        ";
        return $this->db->fetchAll($sql);
    }
}