<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Prospect;
use App\Models\Appointment;
use App\Models\Task;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ManagementController extends Controller
{
    /**
     * Revenue, clients, stock, telemarketing KPIs, sales meetings, marketing.
     */
    public function dashboard()
    {
        $revenue = Invoice::where('status', 'paid')->sum('total_amount');
        $clientCount = Client::where('is_active', true)->count();
        $prospectCount = Prospect::where('is_converted_to_client', false)->count();
        $taskCount = Task::where('status', 'open')->count();
        $appointmentCount = Appointment::where('status', 'scheduled')->count();
        $campaignCount = Campaign::where('status', 'sent')->count();

        $stockValue = Product::with('stockMovements')->get()->sum(function ($p) {
            $qty = $p->stockMovements()->sum('quantity');
            return max($qty, 0) * $p->purchase_price;
        });

        return response()->json([
            'revenue' => $revenue,
            'active_clients' => $clientCount,
            'active_prospects' => $prospectCount,
            'open_tasks' => $taskCount,
            'scheduled_appointments' => $appointmentCount,
            'sent_campaigns' => $campaignCount,
            'stock_value' => round($stockValue, 2),
            'generated_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Structured weekly report data for Hermes formatting.
     */
    public function weeklyReport()
    {
        $start = now()->subDays(7)->startOfDay();
        $end = now()->endOfDay();

        $revenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$start, $end])
            ->sum('total_amount');

        $newClients = Client::whereBetween('created_at', [$start, $end])->count();
        $newProspects = Prospect::whereBetween('created_at', [$start, $end])->count();
        $tasksCompleted = Task::where('status', 'completed')
            ->whereBetween('completed_at', [$start, $end])
            ->count();
        $appointmentsHeld = Appointment::where('status', 'completed')
            ->whereBetween('starts_at', [$start, $end])
            ->count();

        return response()->json([
            'period' => ['from' => $start->toDateString(), 'to' => $end->toDateString()],
            'revenue' => $revenue,
            'new_clients' => $newClients,
            'new_prospects' => $newProspects,
            'tasks_completed' => $tasksCompleted,
            'appointments_held' => $appointmentsHeld,
        ]);
    }

    /**
     * Deep-dive monthly report with YoY, trends, recommendations.
     */
    public function monthlyReport()
    {
        $currentMonth = now()->startOfMonth();
        $lastMonth = now()->subMonth()->startOfMonth();
        $yearAgo = now()->subYear()->startOfMonth();

        $currentRevenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$currentMonth, now()->endOfMonth()])
            ->sum('total_amount');

        $lastRevenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$lastMonth, $currentMonth->copy()->subDay()])
            ->sum('total_amount');

        $yoyRevenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$yearAgo, $yearAgo->copy()->endOfMonth()])
            ->sum('total_amount');

        $growthVsLastMonth = $lastRevenue > 0
            ? round(($currentRevenue - $lastRevenue) / $lastRevenue * 100, 2)
            : 0;

        $growthYoY = $yoyRevenue > 0
            ? round(($currentRevenue - $yoyRevenue) / $yoyRevenue * 100, 2)
            : 0;

        $topClients = Client::with('invoices')
            ->whereHas('invoices', function ($q) {
                $q->where('status', 'paid')
                    ->whereBetween('invoice_date', [$currentMonth, now()->endOfMonth()]);
            })
            ->get()->sortByDesc(fn ($c) => $c->invoices->sum('total_amount'))
            ->take(10);

        return response()->json([
            'period' => [
                'from' => $currentMonth->toDateString(),
                'to' => now()->endOfMonth()->toDateString(),
            ],
            'revenue_current_month' => $currentRevenue,
            'revenue_last_month' => $lastRevenue,
            'revenue_same_month_last_year' => $yoyRevenue,
            'growth_vs_last_month_pct' => $growthVsLastMonth,
            'growth_yoy_pct' => $growthYoY,
            'top_clients' => $topClients,
            'recommendations' => $this->generateRecommendations($growthVsLastMonth, $growthYoY),
        ]);
    }

    /**
     * Anomaly detection: brand_behind_target, revenue_concentration,
     * slow_moving_stock, revenue_drop, client_churn.
     */
    public function anomalies()
    {
        $anomalies = [];

        // Revenue drop: current month vs last month
        $currentRevenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total_amount');
        $lastRevenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])
            ->sum('total_amount');

        if ($lastRevenue > 0 && $currentRevenue < $lastRevenue * 0.8) {
            $anomalies[] = [
                'type' => 'revenue_drop',
                'severity' => 'high',
                'description' => "Revenue dropped from €{$lastRevenue} to €{$currentRevenue} (" . round((1 - $currentRevenue / $lastRevenue) * 100, 1) . "% decline).",
            ];
        }

        // Client churn: clients with no purchase in 180+ days
        $churnedClients = Client::where('is_active', true)
            ->where(function ($q) {
                $q->where('last_purchase_at', '<', now()->subDays(180))
                    ->orWhereNull('last_purchase_at');
            })
            ->count();

        if ($churnedClients > 0) {
            $anomalies[] = [
                'type' => 'client_churn',
                'severity' => 'medium',
                'description' => "{$churnedClients} active clients have not purchased in 180+ days.",
            ];
        }

        // Slow moving stock
        $slowStock = Product::with('stockMovements')->get()->filter(function ($p) {
            $qty = $p->stockMovements()->sum('quantity');
            return $qty > 0 && $qty < $p->safety_stock;
        })->count();

        if ($slowStock > 0) {
            $anomalies[] = [
                'type' => 'slow_moving_stock',
                'severity' => 'medium',
                'description' => "{$slowStock} products are below safety stock levels.",
            ];
        }

        // Revenue concentration: top 5 clients % of total
        $totalRevenue = Invoice::where('status', 'paid')->sum('total_amount');
        $top5Revenue = Client::with('invoices')
            ->get()->sortByDesc(fn ($c) => $c->invoices->sum('total_amount'))
            ->take(5)
            ->sum(fn ($c) => $c->invoices->sum('total_amount'));

        if ($totalRevenue > 0 && $top5Revenue / $totalRevenue > 0.5) {
            $anomalies[] = [
                'type' => 'revenue_concentration',
                'severity' => 'medium',
                'description' => "Top 5 clients represent " . round($top5Revenue / $totalRevenue * 100, 1) . "% of total revenue.",
            ];
        }

        return response()->json(['anomalies' => $anomalies]);
    }

    /* ------------------------------------------------------------------ */
    /* Private helpers                                                    */
    /* ------------------------------------------------------------------ */

    private function generateRecommendations(float $growthVsLastMonth, float $growthYoY): array
    {
        $recommendations = [];

        if ($growthVsLastMonth < 0) {
            $recommendations[] = 'Review recent client churn and launch win-back campaign.';
        }
        if ($growthYoY < 0) {
            $recommendations[] = 'Year-over-year decline detected; reassess pricing and product mix.';
        }
        if ($growthVsLastMonth > 10) {
            $recommendations[] = 'Strong growth; consider increasing stock for top-selling products.';
        }

        return $recommendations;
    }
}
