<?php

namespace App\Console\Commands;

use App\Models\BankTransaction;
use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('bank:import-transactions {file? : Path to the bank CSV file}')]
#[Description('Import bank transactions from CSV and match them to clients/invoices')]
class ImportBankTransactions extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!$filePath) {
            $filePath = $this->ask('Enter the path to the bank CSV file');
        }

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return 1;
        }

        $this->info("Importing bank transactions from: {$filePath}");

        $transactions = $this->parseCsv($filePath);

        $this->info("Found " . count($transactions) . " transactions in the CSV file.");

        $imported = 0;
        $skipped = 0;
        $matchedClients = 0;
        $matchedInvoices = 0;

        foreach ($transactions as $txData) {
            // Check for duplicate by import_reference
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
        }

        $this->info("Import complete:");
        $this->info("  - Imported: {$imported}");
        $this->info("  - Skipped (duplicates): {$skipped}");
        $this->info("  - Clients matched: {$matchedClients}");
        $this->info("  - Invoices matched: {$matchedInvoices}");

        return 0;
    }

    /**
     * Parse the bank CSV file into transaction records.
     *
     * Each transaction record spans multiple physical lines because the
     * description field is quoted and contains newlines. fgetcsv handles
     * this automatically - each call returns one complete record.
     */
    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Could not open file: {$filePath}");
        }

        // Read and skip header
        $header = fgetcsv($handle, 0, ';');
        $this->line('CSV Header: ' . implode(', ', $header));

        $transactions = [];

        while (($record = fgetcsv($handle, 0, ';')) !== false) {
            // Skip empty records
            if (empty(array_filter($record))) {
                continue;
            }

            $tx = $this->parseTransactionRecord($record);
            if ($tx) {
                $transactions[] = $tx;
            }
        }

        fclose($handle);

        return $transactions;
    }

    /**
     * Parse a single transaction record (from fgetcsv) into an associative array.
     *
     * Record structure (15 fields, semicolon-delimited):
     *   [0] Transactiedatum (date)
     *   [1] BankName
     *   [2] CompanyIban (our IBAN)
     *   [3] CompanyNameCounterParty
     *   [4] IBAN tegenpartij (counterparty IBAN)
     *   [5] Notitie (note - often contains invoice reference)
     *   [6] Omschrijving (description - may contain address, multi-line)
     *   [7] Interne informatie
     *   [8] TransactionTypeTC (Credit/Debet)
     *   [9] Totaal bedrag (amount)
     *   [10] TotalAmountAssigned
     *   [11] Munteenheid (currency)
     *   [12] Verwerkt (processed boolean)
     *   [13] IsAssigned (assigned boolean)
     *   [14] LinkedInvoicesOrCreditnotes
     */
    private function parseTransactionRecord(array $record): ?array
    {
        // Line 1 fields
        $date = trim($record[0] ?? '');
        $bankName = trim($record[1] ?? '');
        $companyIban = trim($record[2] ?? '');
        $counterpartyName = trim($record[3] ?? '');
        $counterpartyIban = trim($record[4] ?? '');
        $note = trim($record[5] ?? '');
        $description = trim($record[6] ?? '', '" ');
        $internalInfo = trim($record[7] ?? '');
        $transactionType = trim($record[8] ?? '');
        $totalAmount = $this->parseAmount($record[9] ?? '0');
        $totalAmountAssigned = $this->parseAmount($record[10] ?? '0');
        $currency = trim($record[11] ?? 'EUR');
        $isProcessed = filter_var(trim($record[12] ?? ''), FILTER_VALIDATE_BOOLEAN);
        $isAssigned = filter_var(trim($record[13] ?? ''), FILTER_VALIDATE_BOOLEAN);
        $linkedInvoices = trim($record[14] ?? '');

        // Build import reference from date + counterparty_iban + amount + note
        $importReference = $date . '|' . $counterpartyIban . '|' . $totalAmount . '|' . substr($note, 0, 50);

        return [
            'transaction_date' => $date,
            'bank_name' => $bankName,
            'company_iban' => $companyIban,
            'counterparty_name' => $counterpartyName,
            'counterparty_iban' => $counterpartyIban,
            'note' => $note,
            'description' => $description,
            'internal_info' => null,
            'transaction_type' => $transactionType,
            'total_amount' => $totalAmount,
            'total_amount_assigned' => $totalAmountAssigned,
            'currency' => $currency,
            'is_processed' => $isProcessed,
            'is_assigned' => $isAssigned,
            'linked_invoices_or_creditnotes' => $linkedInvoices,
            'import_reference' => $importReference,
        ];
    }

    /**
     * Parse a European-formatted amount (e.g., "297,14" or "1.234,56").
     */
    private function parseAmount(string $value): float
    {
        $value = trim($value);
        if ($value === '' || $value === '0') {
            return 0.0;
        }

        // Handle scientific notation like "6,01395E+11"
        if (stripos($value, 'E') !== false) {
            return (float) $value;
        }

        // Remove thousand separators (dots) and replace decimal comma with dot
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return (float) $value;
    }

    /**
     * Match a transaction to a client by IBAN, company name, or invoice reference.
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
