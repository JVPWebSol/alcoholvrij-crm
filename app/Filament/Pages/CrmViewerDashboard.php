<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\FinancialEvolutionWidget;
use App\Filament\Widgets\TotalCostsWidget;
use App\Filament\Widgets\TotalIncomeWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class CrmViewerDashboard extends BaseDashboard
{
    public static function getLabel(): string
    {
        return 'Dashboard';
    }

    public static function getNavigationLabel(): string
    {
        return 'Dashboard';
    }

    public function getColumns(): int | array
    {
        return 2;
    }

    public function getWidgets(): array
    {
        return [
            TotalIncomeWidget::class,
            TotalCostsWidget::class,
            FinancialEvolutionWidget::class,
        ];
    }
}
