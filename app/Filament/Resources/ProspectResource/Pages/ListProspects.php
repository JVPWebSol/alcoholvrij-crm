<?php

namespace App\Filament\Resources\ProspectResource\Pages;

use App\Filament\Resources\ProspectResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Artisan;

class ListProspects extends ListRecords
{
    protected static string $resource = ProspectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            /*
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
                    Forms\Components\Select::make('responsible_sales')
                        ->label('Responsible Sales')
                        ->relationship('responsibleSales', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $filePath = $data['csvFile'];
                    $responsibleSalesId = $data['responsible_sales'];

                    if (!file_exists($filePath)) {
                        Notification::make()
                            ->title('Uploaded file not found')
                            ->danger()
                            ->send();

                        return;
                    }

                    $exitCode = Artisan::call('prospects:import', [
                        'file' => $filePath,
                        '--responsible-sales' => $responsibleSalesId,
                    ]);

                    // Clean up temp file
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }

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
                }),
*/        
                ];
    }
}
