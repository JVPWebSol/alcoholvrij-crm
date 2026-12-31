<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Task;
use App\Models\Prospect;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class BriefingController extends Controller
{
    /**
     * Parameterized daily briefing sections, filters, date.
     */
    public function daily(Request $request)
    {
        $request->validate([
            'date' => 'nullable|date',
            'sections' => 'nullable|string', // comma-separated section names
            'sales_rep' => 'nullable|string',
            'category' => 'nullable|string',
            'client_category_id' => 'nullable|string', // comma-separated category IDs (include)
            'exclude_client_category_id' => 'nullable|string', // comma-separated category IDs (exclude)
            'category_name' => 'nullable|string',
            'inactive_days' => 'nullable|integer|min:1',
            'inactive_limit' => 'nullable|integer|min:1',
            'min_score' => 'nullable|integer|min:0|max:100',
            'prospect_limit' => 'nullable|integer|min:1',
        ]);

        $date = $request->input('date', now()->toDateString());
        $sections = $request->input('sections', 'overview,clients,stock,tasks,appointments');
        $sectionList = array_map('trim', explode(',', $sections));

        $inactiveDays = $request->input('inactive_days', 30);
        $inactiveLimit = $request->input('inactive_limit', 20);
        $minScore = $request->input('min_score', 70);
        $prospectLimit = $request->input('prospect_limit', 10);

        $briefing = [];

        if (in_array('overview', $sectionList)) {
            $briefing['overview'] = [
                'date' => $date,
                'total_clients' => Client::where('is_active', true)->count(),
                'current_month_income' => Invoice::whereNotIn('status', ['draft', 'topay'])
                    ->where('type', 'Income')
                    ->whereBetween('invoice_date', [now()->startOfMonth(), now()->endOfMonth()])
                    ->sum('total_amount'),
                'previous_month_income' => Invoice::whereNotIn('status', ['draft', 'topay'])
                    ->where('type', 'Income')
                    ->whereBetween('invoice_date', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])
                    ->sum('total_amount'),
                'current_month_costs' => Invoice::whereNotIn('status', ['draft', 'topay'])
                    ->where('type', 'Cost')
                    ->whereBetween('invoice_date', [now()->startOfMonth(), now()->endOfMonth()])
                    ->sum('total_amount'),
                'previous_month_costs' => Invoice::whereNotIn('status', ['draft', 'topay'])
                    ->where('type', 'Cost')
                    ->whereBetween('invoice_date', [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()])
                    ->sum('total_amount'),
                'open_tasks' => Task::where('status', 'open')->count(),
                'overdue_tasks' => Task::where('status', 'overdue')->count(),
                'today_appointments' => Appointment::whereDate('starts_at', $date)->count(),
            ];
        }

        if (in_array('clients', $sectionList)) {
            $query = Client::where('is_active', true);
            if ($request->has('category')) {
                $query->where('category', $request->input('category'));
            }
            if ($request->has('client_category_id')) {
                $categoryIds = array_map('trim', explode(',', $request->input('client_category_id')));
                $query->whereIn('client_category_id', $categoryIds);
            }
            if ($request->has('exclude_client_category_id')) {
                $excludeIds = array_map('trim', explode(',', $request->input('exclude_client_category_id')));
                $query->whereNotIn('client_category_id', $excludeIds);
            }
            if ($request->has('category_name')) {
                $query->whereHas('clientCategory', function ($q) use ($request) {
                    $q->where('name', $request->input('category_name'));
                });
            }
            $briefing['clients'] = $query->withSum('invoices as total_revenue', 'total_amount', function ($query) {
                $query->where('status', 'paid')->where('type', 'Income');
            })->latest()->limit(20)->get();
        }

        if (in_array('clients_inactive', $sectionList)) {
            $cutoffDate = now()->subDays($inactiveDays);
            Log::debug('clients_inactive debug', [
                'inactive_days' => $inactiveDays,
                'cutoff_date' => $cutoffDate->toDateTimeString(),
                'inactive_limit' => $inactiveLimit,
            ]);

            $query = Client::where('is_active', true)
                ->where(function ($q) use ($cutoffDate) {
                    $q->where('last_purchase_at', '<', $cutoffDate)
                        ->orWhereNull('last_purchase_at');
                })
                ->where('category', 'customer');

            $totalMatching = $query->count();
            Log::debug('clients_inactive debug', [
                'total_matching_before_limit' => $totalMatching,
            ]);

            $briefing['clients_inactive'] = $query
                ->orderByRaw('last_purchase_at IS NULL, last_purchase_at ASC')
                ->limit($inactiveLimit)
                ->get()
                ->map(function ($client) {
                    $lastPurchaseAt = $client->last_purchase_at;
                    $isCarbon = $lastPurchaseAt instanceof Carbon;

                    return [
                        'id' => $client->id,
                        'name' => $client->name,
                        'category' => $client->category,
                        'last_purchase_at' => $isCarbon ? $lastPurchaseAt->format('Y-m-d') : ($lastPurchaseAt ? (string) $lastPurchaseAt : null),
                        'days_since_last_order' => $isCarbon ? $lastPurchaseAt->diffInDays(now()) : ($lastPurchaseAt ? Carbon::parse($lastPurchaseAt)->diffInDays(now()) : null),
                        'total_revenue' => $client->total_revenue,
                        'client_category_id' => $client->client_category_id,
                        'vat_number' => $client->vat_number,
                    ];
                });

            Log::debug('clients_inactive debug', [
                'returned_count' => count($briefing['clients_inactive']),
                'clients' => $briefing['clients_inactive'],
            ]);
        }

        if (in_array('stock', $sectionList)) {
            $briefing['stock'] = [
                'low_stock_products' => Product::where('safety_stock', '>', 0)
                    ->get()->filter(fn ($p) => $p->stockMovements()->sum('quantity') < $p->safety_stock)
                    ->count(),
            ];
        }

        if (in_array('tasks', $sectionList)) {
            $query = Task::where('status', 'open');
            if ($request->filled('sales_rep')) {
                $query->where('assigned_to', $request->input('sales_rep'));
            }
            $briefing['tasks'] = $query->orderBy('due_at')->limit(20)->get();
        }

        if (in_array('appointments', $sectionList)) {
            $query = Appointment::whereDate('starts_at', $date);
            if ($request->filled('sales_rep')) {
                $query->where('sales_rep', $request->input('sales_rep'));
            }
            $briefing['appointments'] = $query->orderBy('starts_at')->get();
        }

        if (in_array('prospects', $sectionList)) {
            $briefing['prospects'] = Prospect::where('is_converted_to_client', false)
                ->where('score', '>=', $minScore)
                ->orderBy('score', 'desc')
                ->orderBy('created_at', 'desc')
                ->limit($prospectLimit)
                ->get()
                ->map(function ($prospect) {
                    return [
                        'id' => $prospect->id,
                        'name' => $prospect->name,
                        'company' => $prospect->company,
                        'email' => $prospect->email,
                        'phone' => $prospect->phone,
                        'score' => $prospect->score,
                        'pipeline_status' => $prospect->pipeline_status,
                        'target_group' => $prospect->target_group,
                        'responsible_sales' => $prospect->responsible_sales,
                        'source' => $prospect->source,
                    ];
                });
        }

        return response()->json([
            'data' => $briefing,
            'meta' => [
                'last_sync' => now()->toISOString(),
            ],
        ]);
    }

    /**
     * Available briefing sections.
     */
    public function sections()
    {
        return response()->json([
            'sections' => [
                ['key' => 'overview', 'label' => 'Overview', 'description' => 'High-level KPIs for the day'],
                ['key' => 'clients', 'label' => 'Clients', 'description' => 'Active clients and recent activity'],
                ['key' => 'clients_inactive', 'label' => 'Inactive Clients', 'description' => 'Active clients without recent orders'],
                ['key' => 'stock', 'label' => 'Stock', 'description' => 'Inventory alerts and reorder needs'],
                ['key' => 'tasks', 'label' => 'Tasks', 'description' => 'Open and overdue tasks'],
                ['key' => 'appointments', 'label' => 'Appointments', 'description' => 'Today\'s scheduled appointments'],
                ['key' => 'prospects', 'label' => 'Prospects', 'description' => 'High-score, non-converted prospects'],
            ],
        ]);
    }
}
