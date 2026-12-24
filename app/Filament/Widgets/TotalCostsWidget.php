<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TotalCostsWidget extends BaseWidget
{
    protected array|string|int $columnSpan = 1;

    protected function getStats(): array
    {
        $total = Invoice::where('type', 'Cost')
            ->whereNotIn('status', ['draft', 'topay'])
            ->sum('total_amount');

        return [
            Stat::make('Total Costs', '€' . number_format($total, 2))
                ->description('All paid cost invoices')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('danger'),
        ];
    }

    protected function getColumns(): int | array
    {
        return 1;
    }
}
