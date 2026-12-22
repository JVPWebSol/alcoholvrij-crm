<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BankTransactionResource\Pages;
use App\Models\BankTransaction;
use BackedEnum;
use Filament\Forms;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class BankTransactionResource extends Resource
{
    protected static ?string $model = BankTransaction::class;

    protected static ?string $navigationLabel = 'Bank Transactions';

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static UnitEnum|string|null $navigationGroup = 'Finance';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Transaction Information')
                    ->schema([
                        Forms\Components\DatePicker::make('transaction_date')
                            ->required(),
                        Forms\Components\TextInput::make('bank_name')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('company_iban')
                            ->maxLength(34),
                        Forms\Components\Select::make('client_id')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('invoice_id')
                            ->relationship('invoice', 'invoice_number')
                            ->searchable()
                            ->preload(),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Counterparty Details')
                    ->schema([
                        Forms\Components\TextInput::make('counterparty_name')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('counterparty_iban')
                            ->maxLength(34),
                        Forms\Components\Textarea::make('note')
                            ->maxLength(65535),
                        Forms\Components\Textarea::make('description')
                            ->maxLength(65535),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Financial')
                    ->schema([
                        Forms\Components\Select::make('transaction_type')
                            ->options([
                                'Credit' => 'Credit (Incoming)',
                                'Debet' => 'Debet (Outgoing)',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('total_amount')
                            ->numeric()
                            ->prefix('€')
                            ->required(),
                        Forms\Components\TextInput::make('total_amount_assigned')
                            ->numeric()
                            ->prefix('€'),
                        Forms\Components\TextInput::make('currency')
                            ->maxLength(3)
                            ->default('EUR'),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Status')
                    ->schema([
                        Forms\Components\Toggle::make('is_processed')
                            ->label('Processed'),
                        Forms\Components\Toggle::make('is_assigned')
                            ->label('Assigned'),
                        Forms\Components\TextInput::make('linked_invoices_or_creditnotes')
                            ->maxLength(255),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('transaction_date')
                    ->date()
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('counterparty_name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('client.name')
                    ->label('Client')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('transaction_type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Credit' ? 'success' : 'danger'),
                Tables\Columns\TextColumn::make('total_amount')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('is_assigned')
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('transaction_type')
                    ->options([
                        'Credit' => 'Credit',
                        'Debet' => 'Debet',
                    ]),
                Tables\Filters\SelectFilter::make('is_assigned')
                    ->options([
                        'true' => 'Assigned',
                        'false' => 'Unassigned',
                    ]),
                Tables\Filters\SelectFilter::make('is_processed')
                    ->options([
                        'true' => 'Processed',
                        'false' => 'Not Processed',
                    ]),
            ])
            ->headerActions([
                \Filament\Actions\CreateAction::make(),
            ])
            ->actions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Transaction Information')
                    ->schema([
                        TextEntry::make('transaction_date')
                            ->label('Date')
                            ->date(),
                        TextEntry::make('bank_name'),
                        TextEntry::make('company_iban')
                            ->label('Our IBAN'),
                        TextEntry::make('client.name')
                            ->label('Client'),
                        TextEntry::make('invoice.invoice_number')
                            ->label('Invoice'),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Counterparty Details')
                    ->schema([
                        TextEntry::make('counterparty_name'),
                        TextEntry::make('counterparty_iban')
                            ->label('Counterparty IBAN'),
                        TextEntry::make('note'),
                        TextEntry::make('description'),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Financial')
                    ->schema([
                        TextEntry::make('transaction_type')
                            ->badge(),
                        TextEntry::make('total_amount')
                            ->money('EUR'),
                        TextEntry::make('total_amount_assigned')
                            ->money('EUR'),
                        TextEntry::make('currency'),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Status')
                    ->schema([
                        TextEntry::make('is_processed')
                            ->badge(),
                        TextEntry::make('is_assigned')
                            ->badge(),
                        TextEntry::make('linked_invoices_or_creditnotes'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBankTransactions::route('/'),
            'create' => Pages\CreateBankTransaction::route('/create'),
            'edit' => Pages\EditBankTransaction::route('/{record}/edit'),
            'view' => Pages\ViewBankTransaction::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([
            SoftDeletingScope::class,
        ]);
    }
}
