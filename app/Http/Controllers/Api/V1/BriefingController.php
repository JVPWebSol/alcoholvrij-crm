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
        ]);

        $date = $request->input('date', now()->toDateString());
        $sections = $request->input('sections', 'overview,clients,stock,tasks,appointments');
        $sectionList = array_map('trim', explode(',', $sections));

        $briefing = [];

        if (in_array('overview', $sectionList)) {
            $briefing['overview'] = [
                'date' => $date,
                'total_clients' => Client::where('is_active', true)->count(),
                'total_revenue' => Invoice::where('status', 'paid')->sum('total_amount'),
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
            if ($request->filled('sales_rep')) {
                $query->where('responsible_aftersales', $request->input('sales_rep'));
            }
            $briefing['clients'] = $query->with('invoices')->latest()->limit(20)->get();
        }

        if (in_array('stock', $sectionList)) {
            $briefing['stock'] = [
                'low_stock_products' => Product::whereColumn('safety_stock', '>', 0)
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

        return response()->json($briefing);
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
                ['key' => 'stock', 'label' => 'Stock', 'description' => 'Inventory alerts and reorder needs'],
                ['key' => 'tasks', 'label' => 'Tasks', 'description' => 'Open and overdue tasks'],
                ['key' => 'appointments', 'label' => 'Appointments', 'description' => 'Today\'s scheduled appointments'],
            ],
        ]);
    }
}
