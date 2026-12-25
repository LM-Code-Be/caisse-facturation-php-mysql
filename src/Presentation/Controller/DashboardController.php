<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Domain\User\User;
use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;

final class DashboardController extends Controller
{
    /** Tableau de bord : chiffres clés, graphique des 14 derniers jours, alertes de stock. */
    public function index(Request $request, array $params, ?User $user): Response
    {
        $now = $this->c->clock()->now();
        $threshold = $this->c->settings()->lowStockThreshold();

        $lowStock = array_values(array_filter(
            $this->c->products()->search('', true),
            fn ($p) => $p->isLowStock($threshold),
        ));
        usort($lowStock, fn ($a, $b) => $a->stock <=> $b->stock);

        return $this->render('dashboard/index', [
            'title' => 'Tableau de bord',
            'overview' => $this->c->dashboardOverview()->execute($now),
            'latest' => $this->c->sales()->between($now->setTime(0, 0), $now->setTime(23, 59, 59), 6),
            'lowStock' => array_slice($lowStock, 0, 6),
            'lowStockCount' => count($lowStock),
            'now' => $now,
        ]);
    }

    /** Page « À propos » : version, auteur et licence. */
    public function about(Request $request, array $params, ?User $user): Response
    {
        return $this->render('dashboard/about', [
            'title' => 'À propos',
            'app' => $this->c->config['app'],
            'database' => $this->c->config['database']['driver'],
        ]);
    }
}
