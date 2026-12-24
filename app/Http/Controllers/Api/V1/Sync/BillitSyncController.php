<?php

namespace App\Http\Controllers\Api\V1\Sync;

use App\Http\Controllers\Controller;
use App\Models\BillitSyncLog;
use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientSubcategory;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Product;
use App\Models\Prospect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

class BillitSyncController extends Controller
{
    /**
     * Idempotent daily batch upsert for clients, invoices, credit_notes,
     * invoice_lines, and products from Billit CSV exports via Hermes.
     */
    public function sync(Request $request)
    {
        $request->validate([
            'idempotency_key' => 'nullable|string|unique:billit_sync_logs,idempotency_key',
            'clients' => 'nullable|array',
            'invoices' => 'nullable|array',
            'credit_notes' => 'nullable|array',
            'invoice_lines' => 'nullable|array',
            'products' => 'nullable|array',
        ]);

        $idempotencyKey = $request->input('idempotency_key') ?? Str::uuid()->toString();

        $log = BillitSyncLog::create([
            'idempotency_key' => $idempotencyKey,
            'started_at' => now(),
            'clients_created' => 0,
            'clients_updated' => 0,
            'clients_skipped' => 0,
            'invoices_created' => 0,
            'invoices_updated' => 0,
            'invoices_skipped' => 0,
            'credit_notes_created' => 0,
            'credit_notes_updated' => 0,
            'credit_notes_skipped' => 0,
            'invoice_lines_created' => 0,
            'invoice_lines_updated' => 0,
            'invoice_lines_skipped' => 0,
            'products_created' => 0,
            'products_updated' => 0,
            'products_skipped' => 0,
            'errors_count' => 0,
            'error_details' => [],
        ]);

        $errors = [];

        try {
            DB::transaction(function () use ($request, $log, &$errors) {
                // Sync products first (invoice_lines reference them)
                if ($request->has('products')) {
                    $this->syncProducts($request->input('products'), $log, $errors);
                }

                // Sync clients
                if ($request->has('clients')) {
                    $this->syncClients($request->input('clients'), $log, $errors);
                }

                // Sync invoices
                if ($request->has('invoices')) {
                    $this->syncInvoices($request->input('invoices'), $log, $errors);
                }

                // Sync credit notes
                if ($request->has('credit_notes')) {
                    $this->syncCreditNotes($request->input('credit_notes'), $log, $errors);
                }

                // Sync invoice lines
                if ($request->has('invoice_lines')) {
                    $this->syncInvoiceLines($request->input('invoice_lines'), $log, $errors);
                }

                // Refresh last_purchase_at on all clients based on their latest invoice
                $this->refreshClientLastPurchaseAt($log, $errors);
            });
        } catch (\Exception $e) {
            $errors[] = $e->getMessage();
        }

        $log->update([
            'completed_at' => now(),
            'errors_count' => count($errors),
            'error_details' => $errors,
        ]);

        return response()->json([
            'idempotency_key' => $idempotencyKey,
            'status' => 'completed',
            'log' => $log->fresh(),
        ]);
    }

    /**
     * Get sync history with error details.
     */
    public function logs(Request $request)
    {
        $query = BillitSyncLog::orderBy('started_at', 'desc');

        if ($request->has('from')) {
            $query->where('started_at', '>=', $request->input('from'));
        }

        if ($request->has('to')) {
            $query->where('started_at', '<=', $request->input('to'));
        }

        $logs = $query->paginate(20);

        return response()->json($logs);
    }

    /* ------------------------------------------------------------------ */
    /* Private sync helpers                                               */
    /* ------------------------------------------------------------------ */

    private function syncProducts(array $products, BillitSyncLog $log, array &$errors): void
    {
        foreach ($products as $data) {
            try {
                $sku = $data['sku'] ?? null;
                if (!$sku) {
                    $log->increment('products_skipped');
                    $errors[] = 'Product missing SKU, skipped.';
                    continue;
                }

                $existing = Product::where('sku', $sku)->first();

                if ($existing) {
                    // Preserve manual CRM notes and categories on re-import
                    $manualNotes = $existing->notes;
                    $manualCategory = $existing->category;

                    $existing->update(array_merge($data, [
                        'notes' => $manualNotes ?? $data['notes'] ?? null,
                        'category' => $manualCategory ?? $data['category'] ?? null,
                    ]));

                    $log->increment('products_updated');
                } else {
                    Product::create($data);
                    $log->increment('products_created');
                }
            } catch (\Exception $e) {
                $log->increment('products_skipped');
                $errors[] = 'Product sync error: ' . $e->getMessage();
            }
        }
    }

    private function syncClients(array $clients, BillitSyncLog $log, array &$errors): void
    {
        foreach ($clients as $data) {
            try {
                $billitId = $data['billit_id'] ?? null;
                $vatNumber = $data['vat_number'] ?? null;

                if (!$billitId && !$vatNumber) {
                    $log->increment('clients_skipped');
                    $errors[] = 'Client missing both billit_id and vat_number, skipped.';
                    continue;
                }

                // Match by billit_id first, then vat_number fallback
                $existing = null;
                if ($billitId) {
                    $existing = Client::where('billit_id', $billitId)->first();
                }
                if (!$existing && $vatNumber) {
                    $existing = Client::where('vat_number', $vatNumber)->first();
                }

                if ($existing) {
                    // Preserve manual CRM notes, categories, and tasks on re-import
                    $manualNotes = $existing->notes;
                    $manualCategory = $existing->category;

                    $existing->update(array_merge($data, [
                        'notes' => $manualNotes ?? $data['notes'] ?? null,
                        'category' => $manualCategory ?? $data['category'] ?? null,
                    ]));

                    $log->increment('clients_updated');
                } else {
                    // Auto-convert matching prospects to clients on first Billit invoice
                    $prospect = null;
                    if ($vatNumber) {
                        $prospect = Prospect::where('company', 'like', '%' . $data['name'] . '%')
                            ->where('is_converted_to_client', false)
                            ->first();
                    }

                    $client = Client::create(array_merge($data, [
                        'is_prospect_converted' => (bool) $prospect,
                    ]));

                    if ($prospect) {
                        $prospect->update(['is_converted_to_client' => true]);
                    }

                    $log->increment('clients_created');
                }
            } catch (\Exception $e) {
                $log->increment('clients_skipped');
                $errors[] = 'Client sync error: ' . $e->getMessage();
            }
        }
    }

    private function syncInvoices(array $invoices, BillitSyncLog $log, array &$errors): void
    {
        foreach ($invoices as $data) {
            try {
                $invoiceId = $data['invoice_id'] ?? null;
                if (!$invoiceId) {
                    $log->increment('invoices_skipped');
                    $errors[] = 'Invoice missing invoice_id, skipped.';
                    continue;
                }

                $existing = Invoice::where('invoice_id', $invoiceId)->first();

                $clientId = null;
                if (isset($data['client_id'])) {
                    // Trim to handle whitespace/type mismatches
                    $billitId = trim((string) $data['client_id']);
                    $client = Client::where('billit_id', $billitId)->first();

                    // Fallback: match by VAT number
                    if (!$client && isset($data['client_vat_number'])) {
                        $client = Client::where('vat_number', trim($data['client_vat_number']))->first();
                    }

                    // Fallback: match by client name
                    if (!$client && isset($data['client_name'])) {
                        $client = Client::where('name', trim($data['client_name']))->first();
                    }

                    // Last resort: create a dummy client so the invoice can be associated
                    if (!$client) {
                        $client = Client::create([
                            'name'         => $data['client_name'] ?? 'Unknown Client (' . $billitId . ')',
                            'billit_id'    => $billitId,
                            'vat_number'   => $data['client_vat_number'] ?? null,
                            'category'     => 'customer',
                            'is_active'    => true,
                            'notes'        => 'Auto-created during Billit sync — original client record not found in CRM.',
                        ]);
                        $log->increment('clients_created');
                        $errors[] = 'Created dummy client for billit_id ' . $billitId . ' (invoice ' . $invoiceId . ')';
                    }

                    $clientId = $client->id;
                }

                $invoiceData = array_merge($data, ['client_id' => $clientId]);

                if ($existing) {
                    $existing->update($invoiceData);
                    $log->increment('invoices_updated');
                } else {
                    Invoice::create($invoiceData);
                    $log->increment('invoices_created');
                }
            } catch (\Exception $e) {
                $log->increment('invoices_skipped');
                $errors[] = 'Invoice sync error: ' . $e->getMessage();
            }
        }
    }

    private function syncCreditNotes(array $creditNotes, BillitSyncLog $log, array &$errors): void
    {
        foreach ($creditNotes as $data) {
            try {
                $creditNoteId = $data['credit_note_id'] ?? null;
                if (!$creditNoteId) {
                    $log->increment('credit_notes_skipped');
                    $errors[] = 'Credit note missing credit_note_id, skipped.';
                    continue;
                }

                $existing = CreditNote::where('credit_note_id', $creditNoteId)->first();

                $clientId = null;
                if (isset($data['client_id'])) {
                    // Trim to handle whitespace/type mismatches
                    $billitId = trim((string) $data['client_id']);
                    $client = Client::where('billit_id', $billitId)->first();

                    // Fallback: match by VAT number
                    if (!$client && isset($data['client_vat_number'])) {
                        $client = Client::where('vat_number', trim($data['client_vat_number']))->first();
                    }

                    // Fallback: match by client name
                    if (!$client && isset($data['client_name'])) {
                        $client = Client::where('name', trim($data['client_name']))->first();
                    }

                    // Last resort: create a dummy client so the credit note can be associated
                    if (!$client) {
                        $client = Client::create([
                            'name'         => $data['client_name'] ?? 'Unknown Client (' . $billitId . ')',
                            'billit_id'    => $billitId,
                            'vat_number'   => $data['client_vat_number'] ?? null,
                            'category'     => 'customer',
                            'is_active'    => true,
                            'notes'        => 'Auto-created during Billit sync — original client record not found in CRM.',
                        ]);
                        $log->increment('clients_created');
                        $errors[] = 'Created dummy client for billit_id ' . $billitId . ' (credit note ' . $creditNoteId . ')';
                    }

                    $clientId = $client->id;
                }

                $invoiceId = null;
                if (isset($data['invoice_id'])) {
                    $invoice = Invoice::where('invoice_id', $data['invoice_id'])->first();
                    $invoiceId = $invoice?->id;
                }

                $data['client_id'] = $clientId;
                $data['invoice_id'] = $invoiceId;

                if ($existing) {
                    $existing->update($data);
                    $log->increment('credit_notes_updated');
                } else {
                    CreditNote::create($data);
                    $log->increment('credit_notes_created');
                }
            } catch (\Exception $e) {
                $log->increment('credit_notes_skipped');
                $errors[] = 'Credit note sync error: ' . $e->getMessage();
            }
        }
    }

    private function syncInvoiceLines(array $lines, BillitSyncLog $log, array &$errors): void
    {
        foreach ($lines as $data) {
            try {
                $invoiceId = $data['invoice_id'] ?? null;
                if (!$invoiceId) {
                    $log->increment('invoice_lines_skipped');
                    $errors[] = 'Invoice line missing invoice_id, skipped.';
                    continue;
                }

                $invoice = Invoice::where('invoice_id', $invoiceId)->first();
                if (!$invoice) {
                    $log->increment('invoice_lines_skipped');
                    $errors[] = 'Invoice line references non-existent invoice ' . $invoiceId . ', skipped.';
                    continue;
                }

                $productId = null;
                if (isset($data['product_sku'])) {
                    $product = Product::where('sku', $data['product_sku'])->first();
                    $productId = $product?->id;
                }

                // Idempotency: skip if an identical line already exists for this invoice
                $existingLine = InvoiceLine::where('invoice_id', $invoice->id)
                    ->where('product_sku', $data['product_sku'] ?? null)
                    ->where('description', $data['description'] ?? null)
                    ->where('quantity', $data['quantity'] ?? 0)
                    ->where('unit_price', $data['unit_price'] ?? 0)
                    ->first();

                if ($existingLine) {
                    $log->increment('invoice_lines_skipped');
                    continue;
                }

                $lineData = array_merge($data, [
                    'invoice_id' => $invoice->id,
                    'product_id' => $productId,
                ]);

                InvoiceLine::create($lineData);
                $log->increment('invoice_lines_created');
            } catch (\Exception $e) {
                $log->increment('invoice_lines_skipped');
                $errors[] = 'Invoice line sync error: ' . $e->getMessage();
            }
        }
    }

    /**
     * Refresh last_purchase_at on all active clients based on their latest
     * non-draft, non-topay invoice date. This ensures the clients_inactive
     * briefing section can correctly filter by inactive_days.
     */
    private function refreshClientLastPurchaseAt(BillitSyncLog $log, array &$errors): void
    {
        try {
            $clients = Client::where('is_active', true)->get();
            $updated = 0;
            $skipped = 0;

            foreach ($clients as $client) {
                try {
                    $lastPurchaseDate = $client->invoices()
                        ->where('type', $client->category === 'supplier' ? 'Cost' : 'Income')
                        ->whereNotIn('status', ['draft', 'topay'])
                        ->latest('invoice_date')
                        ->value('invoice_date');

                    if ($lastPurchaseDate) {
                        $client->update(['last_purchase_at' => $lastPurchaseDate]);
                        $updated++;
                        Log::debug('refreshClientLastPurchaseAt', [
                            'client_id' => $client->id,
                            'client_name' => $client->name,
                            'last_purchase_at' => $lastPurchaseDate,
                        ]);
                    } else {
                        $skipped++;
                    }
                } catch (\Exception $e) {
                    $errors[] = 'Failed to refresh last_purchase_at for client ' . $client->id . ': ' . $e->getMessage();
                }
            }

            Log::debug('refreshClientLastPurchaseAt summary', [
                'total_clients' => count($clients),
                'updated' => $updated,
                'skipped_no_invoices' => $skipped,
            ]);
        } catch (\Exception $e) {
            $errors[] = 'refreshClientLastPurchaseAt error: ' . $e->getMessage();
        }
    }
}
