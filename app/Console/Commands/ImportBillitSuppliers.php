<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\ClientBranch;
use App\Models\ClientCategory;
use App\Models\ClientContact;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('clients:import-billit-suppliers {file : Path to the Billit supplier export CSV file}')]
#[Description('Import Billit supplier CSV export into clients, contacts, and branches')]
class ImportBillitSuppliers extends Command
{
    // CSV column index map (semicolon-delimited)
    private const COL_ID = 0;
    private const COL_NR = 1;
    private const COL_VAT = 2;
    private const COL_COMPANY_NAME = 5;
    private const COL_COMMERCIAL_NAME = 6;
    private const COL_SALUTATION = 8;
    private const COL_FIRST_NAME = 9;
    private const COL_LAST_NAME = 10;
    private const COL_EMAIL = 11;
    private const COL_PHONE = 14;
    private const COL_MOBILE = 15;
    private const COL_FAX = 16;
    private const COL_IBAN = 17;
    private const COL_BIC = 18;
    private const COL_LANGUAGE = 21;
    private const COL_GROUP_NAME = 22;
    private const COL_COMMENTS = 23;
    private const COL_INV_ADDRESS_TAV = 24;
    private const COL_INV_ADDRESS_NAME = 25;
    private const COL_INV_ADDRESS_STREET = 26;
    private const COL_INV_ADDRESS_NUMBER = 27;
    private const COL_INV_ADDRESS_BOX = 28;
    private const COL_INV_ADDRESS_CITY = 29;
    private const COL_INV_ADDRESS_ZIPCODE = 30;
    private const COL_INV_ADDRESS_COUNTRY = 31;
    private const COL_DEL_ADDRESS_TAV = 32;
    private const COL_DEL_ADDRESS_NAME = 33;
    private const COL_DEL_ADDRESS_STREET = 34;
    private const COL_DEL_ADDRESS_NUMBER = 35;
    private const COL_DEL_ADDRESS_BOX = 36;
    private const COL_DEL_ADDRESS_CITY = 37;
    private const COL_DEL_ADDRESS_ZIPCODE = 38;
    private const COL_DEL_ADDRESS_COUNTRY = 39;
    private const COL_TYPE = 40;
    private const COL_VAT_REGIME = 42;

    // GroupName → ClientCategory mapping (fallback names for on-the-fly creation)
    private const GROUP_NAME_CATEGORY_MAP = [
        'CONSUMENT'      => 'Consument',
        'HORECA'         => 'Horeca',
        'BEDRIJF'        => 'Bedrijf',
        'HORECA IVAN'    => 'Horeca',
        'RESELLERS'      => 'Wholesale',
        'RESELLER IVAN'  => 'Wholesale',
        'VERENIGING'     => 'Vereniging',
        'SCHOOL'         => 'School',
        'AUTOMOTIVE'     => 'Automotive',
        'AV SAMPLES'     => 'Other B2B',
        'ZIEKENHUIS'     => 'Ziekenhuis',
        'STAD/GEMEENTE'  => 'Stad/Gemeente',
    ];

    // CSV Type column → Client category field
    private const TYPE_MAP = [
        'Customer' => 'customer',
        'Supplier' => 'supplier',
    ];

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return 1;
        }

        $this->info("Importing Billit suppliers from: {$filePath}");

        $rows = $this->parseCsv($filePath);
        $this->info("Found " . count($rows) . " rows in the CSV file.");

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $categoriesCreated = 0;

        foreach ($rows as $row) {
            $nr = trim($row[self::COL_NR] ?? '');

            // Skip rows without NR (billit_id) — cannot match
            if ($nr === '') {
                $skipped++;
                continue;
            }

            // Match existing client by billit_id AND category (supplier)
            // This is critical because Billit reuses the same ID for customers and suppliers
            $client = Client::where('billit_id', $nr)
                ->where('category', 'supplier')
                ->first();

            // Resolve or create ClientCategory from GroupName (on the fly)
            $groupName = trim($row[self::COL_GROUP_NAME] ?? '');
            $category = $this->resolveCategory($groupName, $categoriesCreated);
            $categoriesCreated = $category['newCount'];

            // Force category to 'supplier' for this import command
            $type = 'supplier';

            // Build fallback name from contact first/last name if company name is empty
            $companyName = trim($row[self::COL_COMPANY_NAME] ?? $row[self::COL_COMMERCIAL_NAME] ?? '');
            $salutation  = trim($row[self::COL_SALUTATION] ?? '');
            $firstName   = trim($row[self::COL_FIRST_NAME] ?? '');
            $lastName    = trim($row[self::COL_LAST_NAME] ?? '');

            if ($companyName === '' && ($firstName !== '' || $lastName !== '')) {
                $contactName = $salutation !== '' ? $salutation . ' ' . $firstName : $firstName;
                $contactName = trim($contactName . ' ' . $lastName);
                $companyName = $contactName;
            }

            $clientData = [
                'name'                 => $companyName,
                'billit_id'            => $nr,
                'vat_number'           => trim($row[self::COL_VAT] ?? null),
                'bank_iban'            => trim($row[self::COL_IBAN] ?? null),
                'bank_name'            => trim($row[self::COL_BIC] ?? null),
                'category'             => $type,
                'client_category_id'   => $category['category']?->id,
                'notes'                => trim($row[self::COL_COMMENTS] ?? null),
                'is_active'            => true,
            ];

            if ($client) {
                // Preserve manual CRM category and notes on re-import — never overwrite
                $manualNotes = $client->notes;

                $updateData = array_merge($clientData, [
                    'notes' => $manualNotes ?? $clientData['notes'] ?? null,
                ]);

                // Remove category from update data so it's never overwritten on existing clients
                unset($updateData['category']);

                $client->update($updateData);
                $updated++;
            } else {
                Client::create($clientData);
                $client = Client::where('billit_id', $nr)
                    ->where('category', 'supplier')
                    ->first();
                $created++;
            }

            // Create ClientBranch from InvoiceAddress fields
            $this->createBranch($client, $row, 'invoice');

            // Create ClientBranch from DeliveryAddress fields (if different from invoice)
            $this->createBranch($client, $row, 'delivery');

            // Create ClientContact from FirstName, LastName, Email, Phone, Mobile
            $this->createContact($client, $row);
        }

        $this->info("Import complete:");
        $this->info("  - Clients created: {$created}");
        $this->info("  - Clients updated: {$updated}");
        $this->info("  - Clients skipped: {$skipped}");
        $this->info("  - New categories created: {$categoriesCreated}");

        return 0;
    }

    /**
     * Resolve or create a ClientCategory from the GroupName value.
     * Creates the category on the fly if it does not exist.
     */
    private function resolveCategory(string $groupName, int &$newCount): array
    {
        if ($groupName === '') {
            return ['category' => null, 'newCount' => $newCount];
        }

        // Use predefined mapping if available, otherwise use GroupName as-is
        $categoryName = self::GROUP_NAME_CATEGORY_MAP[$groupName] ?? $groupName;
        $slug = strtolower(str_replace([' ', '/'], '_', $categoryName));

        $category = ClientCategory::where('slug', $slug)->first();

        if (!$category) {
            $category = ClientCategory::create([
                'name'        => $categoryName,
                'slug'        => $slug,
                'description' => "Imported from Billit GroupName: {$groupName}",
            ]);
            $newCount++;
        }

        return ['category' => $category, 'newCount' => $newCount];
    }

    /**
     * Create a ClientBranch from address fields in the CSV row.
     */
    private function createBranch(Client $client, array $row, string $type): void
    {
        $streetKey   = $type === 'invoice' ? self::COL_INV_ADDRESS_STREET   : self::COL_DEL_ADDRESS_STREET;
        $numberKey   = $type === 'invoice' ? self::COL_INV_ADDRESS_NUMBER   : self::COL_DEL_ADDRESS_NUMBER;
        $boxKey      = $type === 'invoice' ? self::COL_INV_ADDRESS_BOX      : self::COL_DEL_ADDRESS_BOX;
        $cityKey     = $type === 'invoice' ? self::COL_INV_ADDRESS_CITY     : self::COL_DEL_ADDRESS_CITY;
        $zipKey      = $type === 'invoice' ? self::COL_INV_ADDRESS_ZIPCODE  : self::COL_DEL_ADDRESS_ZIPCODE;
        $countryKey  = $type === 'invoice' ? self::COL_INV_ADDRESS_COUNTRY  : self::COL_DEL_ADDRESS_COUNTRY;
        $nameKey     = $type === 'invoice' ? self::COL_INV_ADDRESS_NAME     : self::COL_DEL_ADDRESS_NAME;
        $tavKey      = $type === 'invoice' ? self::COL_INV_ADDRESS_TAV      : self::COL_DEL_ADDRESS_TAV;

        $street = trim($row[$streetKey] ?? '');
        $number = trim($row[$numberKey] ?? '');
        $box    = trim($row[$boxKey] ?? '');
        $city   = trim($row[$cityKey] ?? '');
        $zip    = trim($row[$zipKey] ?? '');
        $country = trim($row[$countryKey] ?? '');
        $name   = trim($row[$nameKey] ?? '');
        $tav    = trim($row[$tavKey] ?? '');

        // Skip if no address data at all
        if ($street === '' && $city === '' && $zip === '') {
            return;
        }

        $address = trim($street . ' ' . $number . ($box !== '' ? ' ' . $box : ''));
        $branchName = $name !== '' ? $name : ($tav !== '' ? $tav : ucfirst($type) . ' Address');

        ClientBranch::create([
            'client_id'    => $client->id,
            'name'         => $branchName,
            'address'      => $address,
            'postal_code'  => $zip,
            'city'         => $city,
            'country'      => $country,
            'is_primary'   => $type === 'invoice',
        ]);
    }

    /**
     * Create a ClientContact from name, email, and phone fields.
     */
    private function createContact(Client $client, array $row): void
    {
        $salutation = trim($row[self::COL_SALUTATION] ?? '');
        $firstName  = trim($row[self::COL_FIRST_NAME] ?? '');
        $lastName   = trim($row[self::COL_LAST_NAME] ?? '');
        $email      = trim($row[self::COL_EMAIL] ?? null);
        $phone      = trim($row[self::COL_PHONE] ?? $row[self::COL_MOBILE] ?? null);

        // Skip if no contact name at all
        if ($firstName === '' && $lastName === '') {
            return;
        }

        $fullFirstName = $salutation !== '' ? $salutation . ' ' . $firstName : $firstName;

        ClientContact::create([
            'client_id' => $client->id,
            'first_name' => $fullFirstName,
            'last_name'  => $lastName,
            'email'      => $email,
            'phone'      => $phone,
            'is_primary' => true,
        ]);
    }

    /**
     * Parse the semicolon-delimited CSV file into rows.
     */
    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Could not open file: {$filePath}");
        }

        // Read and discard header line
        fgetcsv($handle, 0, ';');

        $rows = [];
        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            if (count($row) === 1 && trim($row[0] === '')) {
                continue;
            }
            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }
}
