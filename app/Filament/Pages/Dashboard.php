<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\FinancialEvolutionWidget;
use App\Filament\Widgets\TotalCostsWidget;
use App\Filament\Widgets\TotalIncomeWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public ?string $period = 'year';

    public function mount(): void
    {
        $this->period = request('period', 'year');
    }

    public function getColumns(): int | array
    {
        return 2;
    }

    /*protected function getHeaderActions(): array
    {
        $periods = [
            'week' => 'Last Week',
            'month' => 'Last Month',
            'year' => 'Last Year',
            'ytd' => 'Year to Date',
            '2026' => '2026',
            'all' => 'All Time',
        ];

        $actions = [];
        foreach ($periods as $key => $label) {
            $actions[] = \Filament\Actions\Action::make('period_' . $key)
                ->label($label)
                ->button()
                ->color($this->period === $key ? 'primary' : 'gray')
                ->url(fn () => request()->url() . '?period=' . $key);
        }

        return $actions;
    }*/

    public function getWidgets(): array
    {
        return [
            TotalIncomeWidget::class,
            TotalCostsWidget::class,
            FinancialEvolutionWidget::class,
        ];
    }
}
