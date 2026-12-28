<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Prospect;
use App\Models\Task;
use App\Models\Transcript;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('prospects:delete {file? : Path to the prospect CSV file} {--all : Delete all prospects}')]
#[Description('Delete prospects imported from CSV and their related tasks, appointments, and transcripts')]
class DeleteProspects extends Command
{
    public function handle(): int
    {
        $deleteAll = $this->option('all');

        if ($deleteAll) {
            return $this->deleteAllProspects();
        }

        $filePath = $this->argument('file');

        if (!$filePath) {
            $filePath = $this->ask('Enter the path to the prospect CSV file');
        }

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return 1;
        }

        $this->info("Deleting prospects from: {$filePath}");

        $rows = $this->parseCsv($filePath);

        $this->info("Found " . count($rows) . " rows in the CSV file.");

        $deleted = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $company = trim($row['Klant'] ?? '');
            $city = trim($row['Plaats'] ?? '');

            if (empty($company)) {
                $skipped++;
                continue;
            }

            // Find matching prospect by company name AND city
            $prospect = Prospect::where('company', $company)
                ->whereJsonContains('enrichment->csv_city', $city)
                ->first();

            if (!$prospect) {
                $this->warn("Not found: {$company} ({$city})");
                $skipped++;
                continue;
            }

            // Delete related child records first (due to foreign keys)
            Task::where('prospect_id', $prospect->id)->delete();
            Appointment::where('prospect_id', $prospect->id)->delete();
            Transcript::where('prospect_id', $prospect->id)->delete();

            // Delete the prospect
            $prospect->delete();

            $this->info("Deleted: {$company} ({$city})");
            $deleted++;
        }

        $this->info("Delete complete:");
        $this->info("  - Deleted: {$deleted}");
        $this->info("  - Skipped (not found/empty): {$skipped}");

        return 0;
    }

    /**
     * Delete all prospects and their related child records.
     */
    private function deleteAllProspects(): int
    {
        if (!$this->confirm('Are you sure you want to delete ALL prospects and their related records?')) {
            $this->info('Aborted.');

            return 1;
        }

        // Delete related child records first (due to foreign keys)
        $deletedTasks = Task::whereNotNull('prospect_id')->delete();
        $deletedAppointments = Appointment::whereNotNull('prospect_id')->delete();
        $deletedTranscripts = Transcript::whereNotNull('prospect_id')->delete();

        // Delete all prospects
        $deletedProspects = Prospect::whereNotNull('id')->delete();

        $this->info("Delete all complete:");
        $this->info("  - Prospects deleted: {$deletedProspects}");
        $this->info("  - Tasks deleted: {$deletedTasks}");
        $this->info("  - Appointments deleted: {$deletedAppointments}");
        $this->info("  - Transcripts deleted: {$deletedTranscripts}");

        return 0;
    }

    /**
     * Parse the semicolon-delimited CSV file into prospect records.
     */
    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Could not open file: {$filePath}");
        }

        $headers = fgetcsv($handle, 0, ';');
        if ($headers === false) {
            fclose($handle);

            return [];
        }

        // Normalize headers: trim and BOM removal
        $headers = array_map(fn ($h) => trim($h), $headers);
        // Remove BOM from first header if present
        if (!empty($headers[0])) {
            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        }

        $rows = [];
        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            if (count($row) === 1 && trim($row[0]) === '') {
                continue; // Skip empty lines
            }

            $record = [];
            foreach ($headers as $index => $header) {
                $record[$header] = $row[$index] ?? null;
            }
            $rows[] = $record;
        }

        fclose($handle);

        return $rows;
    }
}
