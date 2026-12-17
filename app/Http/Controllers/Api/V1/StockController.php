<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    /**
     * Stock dashboard: physical, reserved, available, on_order, safety_stock.
     */
    public function dashboard()
    {
        $products = Product::with('stockMovements')->get();

        $dashboard = $products->map(function ($product) {
            $movements = $product->stockMovements;
            $physical = $movements->sum('quantity');
            $reserved = 0; // placeholder for future reservation logic
            $available = $physical - $reserved;
            $onOrder = 0; // placeholder for future purchase order logic
            $safetyStock = $product->safety_stock;

            return [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'brand' => $product->brand,
                'category' => $product->category,
                'physical' => $physical,
                'reserved' => $reserved,
                'available' => $available,
                'on_order' => $onOrder,
                'safety_stock' => $safetyStock,
                'base_unit' => $product->base_unit,
                'unit_conversion_factor' => $product->unit_conversion_factor,
                'status' => $available <= 0 ? 'out_of_stock' : ($available <= $safetyStock ? 'low_stock' : 'ok'),
            ];
        });

        return response()->json([
            'products' => $dashboard,
            'summary' => [
                'total_products' => $products->count(),
                'low_stock' => $dashboard->where('status', 'low_stock')->count(),
                'out_of_stock' => $dashboard->where('status', 'out_of_stock')->count(),
            ],
        ]);
    }

    /**
     * Low stock, out of stock, reorder needed alerts.
     */
    public function alerts()
    {
        $products = Product::with('stockMovements')->get();

        $alerts = $products->map(function ($product) {
            $movements = $product->stockMovements;
            $physical = $movements->sum('quantity');
            $available = $physical;

            if ($available <= 0) {
                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'type' => 'out_of_stock',
                    'available' => $available,
                    'safety_stock' => $product->safety_stock,
                    'urgency' => 'critical',
                ];
            }

            if ($available <= $product->safety_stock) {
                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'type' => 'low_stock',
                    'available' => $available,
                    'safety_stock' => $product->safety_stock,
                    'urgency' => 'warning',
                ];
            }

            return null;
        })->filter();

        return response()->json(['alerts' => $alerts->values()]);
    }

    /**
     * Auto reorder proposals with rationale (pending approval).
     */
    public function reorderProposals()
    {
        $products = Product::with('stockMovements')->get();

        $proposals = $products->map(function ($product) {
            $movements = $product->stockMovements;
            $physical = $movements->sum('quantity');
            $available = $physical;

            if ($available > $product->safety_stock) {
                return null;
            }

            $suggestedQuantity = max($product->safety_stock * 2 - $available, $product->safety_stock);

            return [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'current_available' => $available,
                'safety_stock' => $product->safety_stock,
                'suggested_quantity' => $suggestedQuantity,
                'estimated_cost' => round($suggestedQuantity * $product->purchase_price, 2),
                'rationale' => "Available ({$available}) is at or below safety stock ({$product->safety_stock}). Reorder suggested to maintain service level.",
                'status' => 'pending_approval',
            ];
        })->filter();

        return response()->json(['proposals' => $proposals->values()]);
    }

    /**
     * Record stock movement: inbound, webshop_sales, tastings, breakage, adjustments.
     * Decrement on shipment_date, not invoice_date.
     */
    public function movement(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'movement_type' => 'required|in:inbound,webshop_sales,tastings,breakage,adjustment',
            'quantity' => 'required|integer',
            'movement_date' => 'nullable|date',
            'reference' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $quantity = (int) $request->input('quantity');

        // Outbound movements are negative
        $outboundTypes = ['webshop_sales', 'tastings', 'breakage'];
        if (in_array($request->input('movement_type'), $outboundTypes) && $quantity > 0) {
            $quantity = -$quantity;
        }

        $movement = StockMovement::create([
            'product_id' => $request->input('product_id'),
            'movement_type' => $request->input('movement_type'),
            'quantity' => $quantity,
            'movement_date' => $request->input('movement_date') ?? now()->toDateString(),
            'reference' => $request->input('reference'),
            'notes' => $request->input('notes'),
        ]);

        return response()->json([
            'message' => 'Stock movement recorded.',
            'movement' => $movement->load('product'),
        ], 201);
    }
}
