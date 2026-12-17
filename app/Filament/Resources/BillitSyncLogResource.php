<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BillitSyncLogResource\Pages;
use App\Models\BillitSyncLog;
use BackedEnum;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class BillitSyncLogResource extends Resource
{
    protected static ?string $model = BillitSyncLog::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static UnitEnum|string|null $navigationGroup = 'Management';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Billit Sync Log Information')
                    ->schema([
                        Forms\Components\TextInput::make('idempotency_key')
                            ->maxLength(255),
                        Forms\Components\DateTimePicker::make('started_at'),
                        Forms\Components\DateTimePicker::make('completed_at'),
                        Forms\Components\TextInput::make('clients_created')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('clients_updated')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('clients_skipped')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('invoices_created')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('invoices_updated')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('invoices_skipped')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('credit_notes_created')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('credit_notes_updated')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('credit_notes_skipped')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('invoice_lines_created')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('invoice_lines_updated')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('invoice_lines_skipped')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('products_created')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('products_updated')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('products_skipped')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\TextInput::make('errors_count')
                            ->numeric()
                            ->disabled(),
                        Forms\Components\Textarea::make('error_details')
                            ->columnSpanFull()
                            ->disabled(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('idempotency_key')
                    ->searchable(),
                Tables\Columns\TextColumn::make('started_at')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('completed_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('clients_created')
                    ->numeric(),
                Tables\Columns\TextColumn::make('clients_updated')
                    ->numeric(),
                Tables\Columns\TextColumn::make('invoices_created')
                    ->numeric(),
                Tables\Columns\TextColumn::make('invoices_updated')
                    ->numeric(),
                Tables\Columns\TextColumn::make('products_created')
                    ->numeric(),
                Tables\Columns\TextColumn::make('products_updated')
                    ->numeric(),
                Tables\Columns\TextColumn::make('errors_count')
                    ->numeric(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->actions([
                \Filament\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBillitSyncLogs::route('/'),
            'create' => Pages\CreateBillitSyncLog::route('/create'),
            'edit' => Pages\EditBillitSyncLog::route('/{record}/edit'),
            'view' => Pages\ViewBillitSyncLog::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([
            SoftDeletingScope::class,
        ]);
    }
}
