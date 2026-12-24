<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class FinancialEvolutionWidget extends ChartWidget
{
    protected array|string|int $columnSpan = 1;

    public function getHeading(): string
    {
        return 'Financial Evolution';
    }

    protected function getData(): array
    {
        $income = Invoice::where('type', 'Income')
            ->whereNotIn('status', ['draft', 'topay'])
            ->orderBy('invoice_date')
            ->get()
            ->groupBy(fn ($i) => Carbon::parse($i->invoice_date)->format('Y-m'));

        $costs = Invoice::where('type', 'Cost')
            ->whereNotIn('status', ['draft', 'topay'])
            ->orderBy('invoice_date')
            ->get()
            ->groupBy(fn ($i) => Carbon::parse($i->invoice_date)->format('Y-m'));

        $allDates = $income->keys()->merge($costs->keys())->unique()->sort()->all();

        $incomeData = [];
        $costsData = [];
        $labels = [];

        foreach ($allDates as $date) {
            $labels[] = Carbon::parse($date)->format('M Y');

            $invSum = $income->get($date);
            $incomeData[] = $invSum ? (float) $invSum->sum('total_amount') : 0.0;

            $costSum = $costs->get($date);
            $costsData[] = $costSum ? (float) $costSum->sum('total_amount') : 0.0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Income',
                    'data' => $incomeData,
                    'borderColor' => 'rgba(34, 197, 94, 1)',
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                ],
                [
                    'label' => 'Costs',
                    'data' => $costsData,
                    'borderColor' => 'rgba(239, 68, 68, 1)',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'plugins' => [
                'legend' => ['display' => true],
                'title' => ['display' => true, 'text' => 'Income vs Costs Over Time'],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => ['display' => true, 'text' => 'Amount (€)'],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
