<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Task;
use App\Models\Prospect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    /**
     * Paginated, filterable client list.
     */
    public function index(Request $request)
    {
        $request->validate([
            'category' => 'nullable|string',
            'subcategory' => 'nullable|string',
            'client_category_id' => 'nullable|string', // comma-separated category IDs (include)
            'exclude_client_category_id' => 'nullable|string', // comma-separated category IDs (exclude)
            'category_name' => 'nullable|string',
            'inactive_days' => 'nullable|integer|min:1',
            'responsible_sales' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $query = Client::with(['category', 'subcategory', 'branches', 'contacts']);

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
            $query->whereHas('clientCategory', function ($q) {
                $q->where('name', $request->input('category_name'));
            });
        }
        if ($request->has('subcategory')) {
            $query->where('client_subcategory_id', $request->input('subcategory'));
        }
        if ($request->has('inactive_days')) {
            $days = (int) $request->input('inactive_days');
            $query->where(function ($q) use ($days) {
                $q->where('last_purchase_at', '<', now()->subDays($days))
                    ->orWhereNull('last_purchase_at');
            });
        }
        if ($request->filled('responsible_sales')) {
            $query->where('responsible_aftersales', $request->input('responsible_sales'));
        }
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $clients = $query->orderBy('name')->paginate(25);

        return response()->json($clients);
    }

    /**
     * Full client fiche with addresses, contacts, branches, financials,
     * purchase behavior, activities, AI summary.
     */
    public function show(Client $client)
    {
        $client->load(['category', 'subcategory', 'branches.contacts', 'contacts', 'invoices.lines.product', 'creditNotes', 'tasks', 'appointments']);

        $purchaseBehavior = $this->computePurchaseBehavior($client);

        return response()->json([
            'client' => $client,
            'purchase_behavior' => $purchaseBehavior,
            'ai_summary' => $this->generateAiSummary($client, $purchaseBehavior),
        ]);
    }

    /**
     * Purchase behavior: frequency analysis, churn risk.
     */
    public function purchaseBehavior(Client $client)
    {
        return response()->json($this->computePurchaseBehavior($client));
    }

    /**
     * Create visit report from Hermes voice/text notes → creates tasks.
     */
    public function visitReport(Request $request, Client $client)
    {
        $request->validate([
            'notes' => 'required|string',
            'type' => 'nullable|string', // visit_report, manual, auto_followup, prospecting
            'assigned_to' => 'nullable|exists:users,id',
            'due_at' => 'nullable|date',
        ]);

        $task = Task::create([
            'title' => 'Visit Report: ' . $client->name,
            'description' => $request->input('notes'),
            'type' => $request->input('type', 'visit_report'),
            'status' => 'open',
            'assigned_to' => $request->input('assigned_to') ?? $client->responsible_aftersales,
            'client_id' => $client->id,
            'due_at' => $request->input('due_at'),
        ]);

        return response()->json([
            'message' => 'Visit report created and task generated.',
            'task' => $task,
        ], 201);
    }

    /* ------------------------------------------------------------------ */
    /* Private helpers                                                    */
    /* ------------------------------------------------------------------ */

    private function computePurchaseBehavior(Client $client): array
    {
        $invoices = $client->invoices()->where('status', 'paid')->orderBy('invoice_date')->get();

        $totalOrders = $invoices->count();
        $totalRevenue = $invoices->sum('total_amount');
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $lastOrder = $invoices->last()?->invoice_date;
        $firstOrder = $invoices->first()?->invoice_date;

        $churnRisk = 'low';
        if ($lastOrder) {
            $daysSinceLastOrder = now()->diffInDays($lastOrder);
            if ($daysSinceLastOrder > 180) {
                $churnRisk = 'high';
            } elseif ($daysSinceLastOrder > 90) {
                $churnRisk = 'medium';
            }
        }

        $frequency = 'irregular';
        if ($totalOrders >= 10 && $firstOrder && $lastOrder) {
            $spanDays = $firstOrder->diffInDays($lastOrder);
            if ($spanDays > 0) {
                $ordersPerMonth = ($totalOrders / $spanDays) * 30;
                if ($ordersPerMonth >= 2) {
                    $frequency = 'frequent';
                } elseif ($ordersPerMonth >= 0.5) {
                    $frequency = 'regular';
                }
            }
        }

        return [
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
            'average_order_value' => round($avgOrderValue, 2),
            'first_order_date' => $firstOrder?->toDateString(),
            'last_order_date' => $lastOrder?->toDateString(),
            'churn_risk' => $churnRisk,
            'purchase_frequency' => $frequency,
        ];
    }

    private function generateAiSummary(Client $client, array $purchaseBehavior): string
    {
        $risk = $purchaseBehavior['churn_risk'];
        $freq = $purchaseBehavior['purchase_frequency'];
        $revenue = $purchaseBehavior['total_revenue'];

        $summary = "{$client->name} is a {$freq} customer with €{$revenue} total revenue. ";
        $summary .= "Churn risk is {$risk}. ";
        $responsible = $client->responsible_aftersales ?? 'unassigned';
        $summary .= "Responsible sales: {$responsible}.";
        $summary .= " " . ($client->notes ? "CRM notes: {$client->notes}" : 'No manual notes.');

        return $summary;
    }
}
