<?php

namespace App\Filament\Resources\ProspectResource\Pages;

use App\Console\Commands\ImportProspects as ImportProspectsCommand;
use App\Services\ProspectEnrichmentService;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Livewire\Attributes\Rule;
use Livewire\WithFileUploads;

class ImportProspects extends Page
{
    use WithFileUploads;

    protected static string $resource = \App\Filament\Resources\ProspectResource::class;

    protected string $view = 'filament.resources.prospect-resource.pages.import-prospects';

    #[Rule('required|file|max:1024')] // 1MB max
    public ?string $csvFile = null;

    public function mount(): void
    {
        //
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('csvFile')
                    ->label('CSV File')
                    ->acceptedFileTypes(['text/csv', 'application/csv', 'text/plain'])
                    ->directory('temp-prospect-imports')
                    ->preserveFilenames()
                    ->maxSize(1024)
                    ->required(),
            ]);
    }

    public function import(): void
    {
        // WithFileUploads stores the uploaded file path in $this->csvFile
        $filePath = $this->csvFile;

        if (!$filePath || !file_exists($filePath)) {
            Notification::make()
                ->title('Uploaded file not found')
                ->danger()
                ->send();

            return;
        }

        try {
            $this->callArtisanCommand($filePath);
        } finally {
            // Clean up the temporary uploaded file
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        Notification::make()
            ->title('Prospects imported successfully')
            ->success()
            ->send();

        $this->redirect(\App\Filament\Resources\ProspectResource::getUrl('index'));
    }

    private function callArtisanCommand(string $filePath): void
    {
        $exitCode = Artisan::call('prospects:import', [
            'file' => $filePath,
        ]);

        $output = Artisan::output();

        if ($exitCode !== 0) {
            Notification::make()
                ->title('Import failed')
                ->body($output)
                ->danger()
                ->send();

            return;
        }

        // Parse summary from output
        preg_match('/Imported:\s*(\d+)/', $output, $importedMatches);
        preg_match('/Skipped.*?:\s*(\d+)/', $output, $skippedMatches);
        preg_match('/Enriched.*?:\s*(\d+)/', $output, $enrichedMatches);

        $imported = $importedMatches[1] ?? 0;
        $skipped = $skippedMatches[1] ?? 0;
        $enriched = $enrichedMatches[1] ?? 0;

        Notification::make()
            ->title("Import complete: {$imported} imported, {$skipped} skipped, {$enriched} enriched")
            ->success()
            ->send();
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('importCsv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->form([
                    Forms\Components\FileUpload::make('csvFile')
                        ->label('CSV File')
                        ->acceptedFileTypes(['text/csv', 'application/csv', 'text/plain'])
                        ->directory('temp-prospect-imports')
                        ->preserveFilenames()
                        ->maxSize(1024)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    // WithFileUploads stores the uploaded file path in $this->csvFile
                    $filePath = $this->csvFile;

                    if (!$filePath || !file_exists($filePath)) {
                        Notification::make()
                            ->title('Uploaded file not found')
                            ->danger()
                            ->send();

                        return;
                    }

                    try {
                        $exitCode = Artisan::call('prospects:import', [
                            'file' => $filePath,
                        ]);

                        $output = Artisan::output();

                        if ($exitCode !== 0) {
                            Notification::make()
                                ->title('Import failed')
                                ->body($output)
                                ->danger()
                                ->send();

                            return;
                        }

                        preg_match('/Imported:\s*(\d+)/', $output, $importedMatches);
                        preg_match('/Skipped.*?:\s*(\d+)/', $output, $skippedMatches);
                        preg_match('/Enriched.*?:\s*(\d+)/', $output, $enrichedMatches);

                        $imported = $importedMatches[1] ?? 0;
                        $skipped = $skippedMatches[1] ?? 0;
                        $enriched = $enrichedMatches[1] ?? 0;

                        Notification::make()
                            ->title("Import complete: {$imported} imported, {$skipped} skipped, {$enriched} enriched")
                            ->success()
                            ->send();
                    } finally {
                        // Clean up the temporary uploaded file
                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    }
                }),
        ];
    }
}
