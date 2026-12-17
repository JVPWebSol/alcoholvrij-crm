<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MailingList;
use App\Models\Consent;
use App\Models\Campaign;
use App\Models\MarketingCalendarItem;
use App\Models\Product;
use App\Models\Invoice;
use Illuminate\Http\Request;

class MarketingController extends Controller
{
    /**
     * Mailing lists with consent stats.
     */
    public function lists()
    {
        $lists = MailingList::withCount('consents')->get();

        return response()->json(['lists' => $lists]);
    }

    /**
     * Campaign drafts with approval gate.
     */
    public function campaignsIndex(Request $request)
    {
        $query = Campaign::with('approvedBy');

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $campaigns = $query->orderBy('created_at', 'desc')->paginate(25);

        return response()->json($campaigns);
    }

    /**
     * Create campaign draft (requires approval before sending).
     */
    public function campaignsStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'slug' => 'required|string|unique:campaigns',
            'description' => 'nullable|string',
            'status' => 'sometimes|in:draft,pending_approval,approved,rejected,sent',
        ]);

        $campaign = Campaign::create($request->all());

        return response()->json($campaign, 201);
    }

    /**
     * Marketing signals: high_stock/low_sales, new_arrivals.
     */
    public function signals()
    {
        $highStock = Product::whereColumn('safety_stock', '>', 0)
            ->get()->filter(fn ($p) => $p->stockMovements()->sum('quantity') > $p->safety_stock * 2)
            ->take(10);

        $newArrivals = Product::orderBy('created_at', 'desc')->take(10)->get();

        $lowSales = Invoice::where('invoice_date', '>=', now()->subDays(30))
            ->where('status', 'paid')
            ->get();

        return response()->json([
            'high_stock_overstocked' => $highStock,
            'new_arrivals' => $newArrivals,
            'low_sales_products' => $lowSales,
        ]);
    }

    /**
     * Marketing calendar: activities, tasks, deadlines, approval status.
     */
    public function calendar(Request $request)
    {
        $query = MarketingCalendarItem::query();

        if ($request->has('from')) {
            $query->where('date', '>=', $request->input('from'));
        }
        if ($request->has('to')) {
            $query->where('date', '<=', $request->input('to'));
        }
        if ($request->has('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->has('approval_status')) {
            $query->where('approval_status', $request->input('approval_status'));
        }

        $items = $query->orderBy('date')->get();

        return response()->json(['calendar' => $items]);
    }
}
