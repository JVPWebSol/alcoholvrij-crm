<?php

namespace App\Providers\Filament;

use App\Filament\Pages\CrmViewerDashboard;
use App\Filament\Resources\ClientBranchResource;
use App\Filament\Resources\ClientResource;
use App\Filament\Resources\CreditNoteResource;
use App\Filament\Resources\SupplierResource;
use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProspectResource;
use App\Filament\Resources\StockMovementResource;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class CrmViewerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('crm-viewer')
            ->path('crm-viewer')
            ->login()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->resources([
                ClientResource::class,
                ClientBranchResource::class,
                SupplierResource::class,
                InvoiceResource::class,
                CreditNoteResource::class,
                ProductResource::class,
                StockMovementResource::class,
                ProspectResource::class,
            ])
            ->pages([
                CrmViewerDashboard::class,
            ])
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
