<?php

namespace App\Http\Controllers\Api\V1\Sync;

use App\Http\Controllers\Controller;
use App\Models\BankTransaction;
use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class BankTransactionIngestionController extends Controller
{
    /**
     * Idempotent daily batch upsert for bank transactions from parsed CSV/XLS data.
     *
     * The external agent parses the bank export files and POSTs the transaction
     * records to this endpoint. Each transaction is deduplicated by import_reference
     * and matched to clients/invoices using the same logic as the ImportBankTransactions
     * console command.
     *
     * Request body:
     * {
     *   "idempotency_key": "optional-unique-key",
     *   "transactions": [
     *     {
     *       "transaction_date": "2026-12-19",
     *       "bank_name": "ALCOHOLVRIJ.BE VOF",
     *       "company_iban": "BE29731057112864",
     *       "counterparty_name": "BODE-VINO BV",
     *       "counterparty_iban": "BE28738049450420",
     *       "note": "6,01395E+11",
     *       "description": "BODE-VINO BV GENTSTRAAT 193 9700 OUDENAARDE",
     *       "internal_info": null,
     *       "transaction_type": "Credit",
     *       "total_amount": 297.14,
     *       "total_amount_assigned": 297.14,
     *       "currency": "EUR",
     *       "is_processed": true,
     *       "is_assigned": true,
     *       "linked_invoices_or_creditnotes": "2026-01395",
     *       "import_reference": "2026-12-19|BE28738049450420|297.14|6,01395E+11"
     *     }
     *   ]
     * }
     */
    public function ingest(Request $request)
    {
        $request->validate([
            'idempotency_key' => 'nullable|string|unique:billit_sync_logs,idempotency_key',
            'transactions' => 'required|array|min:1',
            'transactions.*.transaction_date' => 'required|date',
            'transactions.*.bank_name' => 'nullable|string',
            'transactions.*.company_iban' => 'nullable|string',
            'transactions.*.counterparty_name' => 'nullable|string',
            'transactions.*.counterparty_iban' => 'nullable|string',
            'transactions.*.note' => 'nullable|string',
            'transactions.*.description' => 'nullable|string',
            'transactions.*.internal_info' => 'nullable|string',
            'transactions.*.transaction_type' => 'nullable|in:Credit,Debet',
            'transactions.*.total_amount' => 'nullable|numeric',
            'transactions.*.total_amount_assigned' => 'nullable|numeric',
            'transactions.*.currency' => 'nullable|string|size:3',
            'transactions.*.is_processed' => 'nullable|boolean',
            'transactions.*.is_assigned' => 'nullable|boolean',
            'transactions.*.linked_invoices_or_creditnotes' => 'nullable|string',
            'transactions.*.import_reference' => 'nullable|string|unique:bank_transactions,import_reference',
        ]);

        $idempotencyKey = $request->input('idempotency_key') ?? Str::uuid()->toString();

        $log = \App\Models\BillitSyncLog::create([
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
        $imported = 0;
        $skipped = 0;
        $matchedClients = 0;
        $matchedInvoices = 0;

        try {
            DB::transaction(function () use ($request, $log, &$errors, &$imported, &$skipped, &$matchedClients, &$matchedInvoices) {
                $transactions = $request->input('transactions', []);

                foreach ($transactions as $txData) {
                    try {
                        // Deduplicate by import_reference
                        $importRef = $txData['import_reference'] ?? null;
                        if ($importRef && BankTransaction::where('import_reference', $importRef)->exists()) {
                            $skipped++;
                            continue;
                        }

                        // Try to match a client
                        $client = $this->matchClient($txData);
                        if ($client) {
                            $txData['client_id'] = $client->id;
                            $matchedClients++;

                            // Update client bank info if not already set
                            if (empty($client->bank_iban) && !empty($txData['counterparty_iban'])) {
                                $client->update([
                                    'bank_iban' => $txData['counterparty_iban'],
                                    'bank_name' => $txData['bank_name'] ?? $client->bank_name,
                                ]);
                            }

                            // Try to match an invoice from the note/linked field
                            $invoice = $this->matchInvoice($txData, $client);
                            if ($invoice) {
                                $txData['invoice_id'] = $invoice->id;
                                $matchedInvoices++;
                            }
                        }

                        BankTransaction::create($txData);
                        $imported++;
                    } catch (\Exception $e) {
                        $skipped++;
                        $errors[] = 'Bank transaction import error: ' . $e->getMessage();
                    }
                }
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
            'summary' => [
                'imported' => $imported,
                'skipped' => $skipped,
                'clients_matched' => $matchedClients,
                'invoices_matched' => $matchedInvoices,
            ],
            'log' => $log->fresh(),
        ]);
    }

    /**
     * Match a transaction to a client by IBAN, company name, or invoice reference.
     *
     * Same logic as ImportBankTransactions::matchClient().
     */
    private function matchClient(array $txData): ?Client
    {
        // 1. Match by counterparty IBAN
        if (!empty($txData['counterparty_iban'])) {
            $client = Client::where('bank_iban', $txData['counterparty_iban'])->first();
            if ($client) {
                return $client;
            }
        }

        // 2. Match by counterparty name (exact or contains)
        if (!empty($txData['counterparty_name'])) {
            $client = Client::where('name', 'LIKE', '%' . $txData['counterparty_name'] . '%')->first();
            if ($client) {
                return $client;
            }
        }

        // 3. Match by invoice reference in the note field
        $invoiceRef = $this->extractInvoiceReference($txData['note'] ?? '');
        if ($invoiceRef) {
            $invoice = Invoice::where('invoice_number', 'LIKE', '%' . $invoiceRef . '%')->first();
            if ($invoice && $invoice->client_id) {
                return Client::find($invoice->client_id);
            }
        }

        // 4. Match by linked invoices field
        $linked = $txData['linked_invoices_or_creditnotes'] ?? '';
        if (!empty($linked)) {
            $invoice = Invoice::where('invoice_number', 'LIKE', '%' . $linked . '%')->first();
            if ($invoice && $invoice->client_id) {
                return Client::find($invoice->client_id);
            }
        }

        return null;
    }

    /**
     * Match a transaction to an invoice based on note or linked field.
     *
     * Same logic as ImportBankTransactions::matchInvoice().
     */
    private function matchInvoice(array $txData, Client $client): ?Invoice
    {
        // Try linked invoices field first
        $linked = $txData['linked_invoices_or_creditnotes'] ?? '';
        if (!empty($linked)) {
            $invoice = Invoice::where('client_id', $client->id)
                ->where(function ($q) use ($linked) {
                    $q->where('invoice_number', 'LIKE', '%' . $linked . '%')
                      ->orWhere('invoice_id', 'LIKE', '%' . $linked . '%');
                })
                ->first();
            if ($invoice) {
                return $invoice;
            }
        }

        // Try extracting invoice reference from note
        $invoiceRef = $this->extractInvoiceReference($txData['note'] ?? '');
        if ($invoiceRef) {
            $invoice = Invoice::where('client_id', $client->id)
                ->where(function ($q) use ($invoiceRef) {
                    $q->where('invoice_number', 'LIKE', '%' . $invoiceRef . '%')
                      ->orWhere('invoice_id', 'LIKE', '%' . $invoiceRef . '%');
                })
                ->first();
            if ($invoice) {
                return $invoice;
            }
        }

        return null;
    }

    /**
     * Extract an invoice reference from a note string.
     *
     * Same logic as ImportBankTransactions::extractInvoiceReference().
     * Handles patterns like "2026-01395", "factuur 2026-01344", "/INV/2026-01322", etc.
     */
    private function extractInvoiceReference(string $note): ?string
    {
        if (empty($note)) {
            return null;
        }

        // Pattern: 2026-XXXXX or 2026-XXXXX (invoice number format)
        if (preg_match('/2026-\d{4,5}/', $note, $matches)) {
            return $matches[0];
        }

        // Pattern: factuur 2026-XXXXX
        if (preg_match('/factuur\s+(\S+)/i', $note, $matches)) {
            return $matches[1];
        }

        // Pattern: /INV/2026-XXXXX
        if (preg_match('/\/INV\/(\S+)/i', $note, $matches)) {
            return $matches[1];
        }

        return null;
    }
}
