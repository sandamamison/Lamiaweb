<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use PDO;

/**
 * Tableau de bord : indicateurs d'activité de la glacerie.
 * Réservé aux gestionnaires et administrateurs.
 */
class DashboardController
{
    /** @var Engine<object> */
    private $app;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $period = (string) ($this->app->request()->query->period ?? '7');
        $days = in_array($period, ['7', '30', '90'], true) ? (int) $period : 7;

        // Commandes du jour (hors annulées et supprimées)
        $todayCount = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM orders WHERE date(created_at) = date('now') AND statut != 'annulee' AND deleted_at IS NULL"
        );

        // Chiffre d'affaires sur la période (commandes livrées)
        $revenue = (float) $this->db->fetchField(
            "SELECT COALESCE(SUM(total), 0) FROM orders WHERE statut = 'livree' AND deleted_at IS NULL AND created_at >= datetime('now', ?)",
            ['-' . $days . ' days']
        );

        // Commandes en attente (en_attente + en_preparation)
        $pendingCount = (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM orders WHERE statut IN ('en_attente', 'en_preparation') AND deleted_at IS NULL"
        );

        // Évolution du CA par jour sur la période
        $stmt = $this->db->runQuery(
            "SELECT date(created_at) AS day, COALESCE(SUM(total), 0) AS daily_total
             FROM orders
             WHERE statut = 'livree' AND deleted_at IS NULL AND created_at >= datetime('now', ?)
             GROUP BY date(created_at)
             ORDER BY day ASC",
            ['-' . $days . ' days']
        );
        /** @var array<int,array{day:string,daily_total:mixed}> $revenueByDay */
        $revenueByDay = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Répartition des commandes par statut sur la période
        $stmt = $this->db->runQuery(
            "SELECT statut, COUNT(*) AS nb
             FROM orders
             WHERE deleted_at IS NULL AND created_at >= datetime('now', ?)
             GROUP BY statut",
            ['-' . $days . ' days']
        );
        /** @var array<int,array{statut:string,nb:mixed}> $statusCounts */
        $statusCounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('dashboard/index', [
            'period' => $days,
            'todayCount' => $todayCount,
            'revenue' => $revenue,
            'pendingCount' => $pendingCount,
            'revenueByDay' => $revenueByDay,
            'statusCounts' => $statusCounts,
        ]);
    }
}
