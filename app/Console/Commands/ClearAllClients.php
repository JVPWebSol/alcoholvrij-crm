<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('clients:clear-all {--force : Skip confirmation prompt}')]
#[Description('Remove all clients and all related data (branches, contacts, invoices, credit notes, invoice lines) from the database')]
class ClearAllClients extends Command
{
    public function handle(): int
    {
        if (!$this->option('force')) {
            $confirm = $this->confirm(
                'This will PERMANENTLY delete ALL clients, branches, contacts, invoices, credit notes, and invoice lines. This cannot be undone. Are you sure?',
                false
            );

            if (!$confirm) {
                $this->info('Operation cancelled.');

                return 0;
            }
        }

        DB::transaction(function () {
            // 1. Invoice lines (depend on invoices)
            $invoiceLinesDeleted = DB::table('invoice_lines')->delete();

            // 2. Invoices (depend on clients)
            $invoicesDeleted = DB::table('invoices')->delete();

            // 3. Credit notes (depend on clients)
            $creditNotesDeleted = DB::table('credit_notes')->delete();

            // 4. Client contacts (depend on clients)
            $contactsDeleted = DB::table('client_contacts')->delete();

            // 5. Client branches (depend on clients)
            $branchesDeleted = DB::table('client_branches')->delete();

            // 6. Clients (main table)
            $clientsDeleted = DB::table('clients')->delete();

            $this->info('Clear complete:');
            $this->info("  - Clients deleted: {$clientsDeleted}");
            $this->info("  - Client branches deleted: {$branchesDeleted}");
            $this->info("  - Client contacts deleted: {$contactsDeleted}");
            $this->info("  - Invoices deleted: {$invoicesDeleted}");
            $this->info("  - Credit notes deleted: {$creditNotesDeleted}");
            $this->info("  - Invoice lines deleted: {$invoiceLinesDeleted}");
        });

        $this->info('All client-related data has been permanently removed from the database.');

        return 0;
    }
}
