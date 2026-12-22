<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    /**
     * Paginated, filterable invoice list.
     *
     * Supports filtering by client, status, type, date range, and invoice number.
     */
    public function index(Request $request)
    {
        $query = Invoice::with(['client', 'lines.product', 'creditNotes']);

        if ($request->has('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->has('invoice_number')) {
            $query->where('invoice_number', 'like', '%' . $request->input('invoice_number') . '%');
        }
        if ($request->has('from')) {
            $query->whereDate('invoice_date', '>=', $request->input('from'));
        }
        if ($request->has('to')) {
            $query->whereDate('invoice_date', '<=', $request->input('to'));
        }

        $invoices = $query->orderByDesc('invoice_date')->paginate(25);

        return response()->json($invoices);
    }

    /**
     * Full invoice detail with client, lines, products, and credit notes.
     */
    public function show(Invoice $invoice)
    {
        $invoice->load(['client', 'lines.product', 'creditNotes']);

        return response()->json([
            'invoice' => $invoice,
        ]);
    }

    /**
     * All invoices for a specific client.
     */
    public function byClient(Request $request, Client $client)
    {
        $query = $client->invoices()->with(['lines.product', 'creditNotes']);

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('type')) {
            $query->where('type', $request->input('type'));
        }
        if ($request->has('from')) {
            $query->whereDate('invoice_date', '>=', $request->input('from'));
        }
        if ($request->has('to')) {
            $query->whereDate('invoice_date', '<=', $request->input('to'));
        }

        $invoices = $query->orderByDesc('invoice_date')->paginate(25);

        return response()->json($invoices);
    }
}
