<?php

use Illuminate\Http\Request;
use App\Http\Controllers\Api\V1\Sync\BillitSyncController;
use App\Http\Controllers\Api\V1\Sync\BankTransactionIngestionController;
use App\Http\Controllers\Api\V1\Sync\ProspectImportController;
use App\Http\Controllers\Api\V1\BriefingController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\StockController;
use App\Http\Controllers\Api\V1\ProspectController;
use App\Http\Controllers\Api\V1\TelemarketingController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\MarketingController;
use App\Http\Controllers\Api\V1\ManagementController;
use App\Http\Controllers\Api\V1\ApprovalController;

/*
|--------------------------------------------------------------------------
| API v1 Routes - Hermes Agent Backend
|--------------------------------------------------------------------------
|
| All routes are protected by Sanctum token abilities middleware.
| Hermes profiles authenticate via scoped personal access tokens.
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ========================================================================
    // Sync & Ingestion (Hermes → Laravel)
    // ========================================================================
    Route::post('/sync/billit', [BillitSyncController::class, 'sync'])
        ->middleware(['auth:sanctum', 'abilities:hermes-sync'])
        ->name('sync.billit');

    Route::get('/admin/billit/logs', [BillitSyncController::class, 'logs'])
        ->middleware(['auth:sanctum', 'abilities:hermes-sync'])
        ->name('admin.billit.logs');

    // ========================================================================
    // Bank Transaction Ingestion (Hermes → Laravel)
    // ========================================================================
    Route::post('/sync/bank-transactions', [BankTransactionIngestionController::class, 'ingest'])
        ->middleware(['auth:sanctum', 'abilities:hermes-sync'])
        ->name('sync.bank-transactions');

    // ========================================================================
    // Prospect Import (Remote CSV/JSON ingestion)
    // ========================================================================
    Route::post('/sync/prospects/import', [ProspectImportController::class, 'import'])
        ->middleware(['auth:sanctum', 'abilities:prospects:write'])
        ->name('sync.prospects.import');

    // ========================================================================
    // Briefing (Internal Sales Agent)
    // ========================================================================
    Route::get('/briefing/daily', [BriefingController::class, 'daily'])
        ->middleware(['auth:sanctum', 'abilities:briefing:read'])
        ->name('briefing.daily');

    Route::get('/briefing/sections', [BriefingController::class, 'sections'])
        ->middleware(['auth:sanctum', 'abilities:briefing:read'])
        ->name('briefing.sections');

    // ========================================================================
    // Clients (CRM Organizations)
    // ========================================================================
    Route::get('/clients', [ClientController::class, 'index'])
        ->middleware(['auth:sanctum', 'abilities:clients:read'])
        ->name('clients.index');

    Route::get('/clients/{client}', [ClientController::class, 'show'])
        ->middleware(['auth:sanctum', 'abilities:clients:read'])
        ->name('clients.show');

    Route::get('/clients/{client}/purchase-behavior', [ClientController::class, 'purchaseBehavior'])
        ->middleware(['auth:sanctum', 'abilities:clients:read'])
        ->name('clients.purchase-behavior');

    Route::post('/clients/{client}/visit-reports', [ClientController::class, 'visitReport'])
        ->middleware(['auth:sanctum', 'abilities:sales:write'])
        ->name('clients.visit-reports');

    // ========================================================================
    // Invoices (CRM Financial Records)
    // ========================================================================
    Route::get('/invoices', [InvoiceController::class, 'index'])
        ->middleware(['auth:sanctum', 'abilities:invoices:read'])
        ->name('invoices.index');

    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])
        ->middleware(['auth:sanctum', 'abilities:invoices:read'])
        ->name('invoices.show');

    Route::get('/clients/{client}/invoices', [InvoiceController::class, 'byClient'])
        ->middleware(['auth:sanctum', 'abilities:invoices:read'])
        ->name('invoices.by-client');

    // ========================================================================
    // Stock & Inventory
    // ========================================================================
    Route::get('/stock', [StockController::class, 'dashboard'])
        ->middleware(['auth:sanctum', 'abilities:stock:read'])
        ->name('stock.dashboard');

    Route::get('/stock/alerts', [StockController::class, 'alerts'])
        ->middleware(['auth:sanctum', 'abilities:stock:read'])
        ->name('stock.alerts');

    Route::get('/stock/reorder-proposals', [StockController::class, 'reorderProposals'])
        ->middleware(['auth:sanctum', 'abilities:stock:read'])
        ->name('stock.reorder-proposals');

    Route::post('/stock/movements', [StockController::class, 'movement'])
        ->middleware(['auth:sanctum', 'abilities:stock:write'])
        ->name('stock.movements');

    // ========================================================================
    // Prospects & Telemarketing
    // ========================================================================
    Route::get('/prospects', [ProspectController::class, 'index'])
        ->middleware(['auth:sanctum', 'abilities:prospects:read'])
        ->name('prospects.index');

    Route::get('/prospects/{prospect}', [ProspectController::class, 'show'])
        ->middleware(['auth:sanctum', 'abilities:prospects:read'])
        ->name('prospects.show');

    Route::patch('/prospects/{prospect}', [ProspectController::class, 'update'])
        ->middleware(['auth:sanctum', 'abilities:telemarketing:write'])
        ->name('prospects.update');

    Route::post('/prospects', [ProspectController::class, 'store'])
        ->middleware(['auth:sanctum', 'abilities:prospects:write'])
        ->name('prospects.store');

    Route::get('/telemarketing/bellist', [TelemarketingController::class, 'bellist'])
        ->middleware(['auth:sanctum', 'abilities:telemarketing:read'])
        ->name('telemarketing.bellist');

    Route::post('/telemarketing/calls', [TelemarketingController::class, 'logCall'])
        ->middleware(['auth:sanctum', 'abilities:telemarketing:write'])
        ->name('telemarketing.calls');

    // ========================================================================
    // Appointments (CRM Record Only)
    // ========================================================================
    Route::get('/appointments', [AppointmentController::class, 'index'])
        ->middleware(['auth:sanctum', 'abilities:appointments:read'])
        ->name('appointments.index');

    Route::post('/appointments', [AppointmentController::class, 'store'])
        ->middleware(['auth:sanctum', 'abilities:appointments:write'])
        ->name('appointments.store');

    Route::patch('/appointments/{appointment}', [AppointmentController::class, 'update'])
        ->middleware(['auth:sanctum', 'abilities:appointments:write'])
        ->name('appointments.update');

    // ========================================================================
    // Tasks & Follow-Up
    // ========================================================================
    Route::get('/tasks', [TaskController::class, 'index'])
        ->middleware(['auth:sanctum', 'abilities:tasks:write'])
        ->name('tasks.index');

    Route::post('/tasks', [TaskController::class, 'store'])
        ->middleware(['auth:sanctum', 'abilities:tasks:write'])
        ->name('tasks.store');

    Route::patch('/tasks/{task}', [TaskController::class, 'update'])
        ->middleware(['auth:sanctum', 'abilities:tasks:write'])
        ->name('tasks.update');

    // ========================================================================
    // Marketing
    // ========================================================================
    Route::get('/marketing/lists', [MarketingController::class, 'lists'])
        ->middleware(['auth:sanctum', 'abilities:marketing:read'])
        ->name('marketing.lists');

    Route::get('/marketing/campaigns', [MarketingController::class, 'campaignsIndex'])
        ->middleware(['auth:sanctum', 'abilities:marketing:read'])
        ->name('marketing.campaigns.index');

    Route::post('/marketing/campaigns', [MarketingController::class, 'campaignsStore'])
        ->middleware(['auth:sanctum', 'abilities:marketing:write'])
        ->name('marketing.campaigns.store');

    Route::get('/marketing/signals', [MarketingController::class, 'signals'])
        ->middleware(['auth:sanctum', 'abilities:signals:read'])
        ->name('marketing.signals');

    Route::get('/marketing/calendar', [MarketingController::class, 'calendar'])
        ->middleware(['auth:sanctum', 'abilities:marketing:read'])
        ->name('marketing.calendar');

    // ========================================================================
    // Management, Reporting & Approvals
    // ========================================================================
    Route::get('/management/dashboard', [ManagementController::class, 'dashboard'])
        ->middleware(['auth:sanctum', 'abilities:sales:read'])
        ->name('management.dashboard');

    Route::get('/management/reports/weekly', [ManagementController::class, 'weeklyReport'])
        ->middleware(['auth:sanctum', 'abilities:sales:read'])
        ->name('management.reports.weekly');

    Route::get('/management/reports/monthly', [ManagementController::class, 'monthlyReport'])
        ->middleware(['auth:sanctum', 'abilities:sales:read'])
        ->name('management.reports.monthly');

    Route::get('/management/anomalies', [ManagementController::class, 'anomalies'])
        ->middleware(['auth:sanctum', 'abilities:sales:read'])
        ->name('management.anomalies');

    Route::get('/approvals', [ApprovalController::class, 'index'])
        ->middleware(['auth:sanctum', 'abilities:admin'])
        ->name('approvals.index');

    Route::patch('/approvals/{approval}', [ApprovalController::class, 'update'])
        ->middleware(['auth:sanctum', 'abilities:admin'])
        ->name('approvals.update');
});
