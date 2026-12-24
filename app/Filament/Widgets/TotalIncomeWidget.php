<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TotalIncomeWidget extends BaseWidget
{
    protected array|string|int $columnSpan = 1;

    protected function getStats(): array
    {
        $total = Invoice::where('type', 'Income')
            ->whereNotIn('status', ['draft', 'topay'])
            ->sum('total_amount');

        return [
            Stat::make('Total Income', '€' . number_format($total, 2))
                ->description('All paid income invoices')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),
        ];
    }

    protected function getColumns(): int | array
    {
        return 1;
    }
}
