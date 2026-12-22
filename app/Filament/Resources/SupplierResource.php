<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Filament\Resources\SupplierResource\RelationManagers\BranchesRelationManager;
use App\Filament\Resources\SupplierResource\RelationManagers\ContactsRelationManager;
use App\Filament\Resources\SupplierResource\RelationManagers\InvoicesRelationManager;
use App\Models\Client;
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

class SupplierResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static ?string $navigationLabel = 'Suppliers';

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static UnitEnum|string|null $navigationGroup = 'Business Contacts';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Supplier Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('billit_id')
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('vat_number')
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('client_category_id')
                            ->relationship('clientCategory', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('client_subcategory_id')
                            ->relationship('subcategory', 'name')
                            ->searchable()
                            ->preload()
                            ->options(function (callable $get): array {
                                $categoryId = $get('client_category_id');
                                if (!$categoryId) {
                                    return [];
                                }

                                return \App\Models\ClientSubcategory::where('client_category_id', $categoryId)
                                    ->pluck('name', 'id')
                                    ->toArray();
                            }),
                        Forms\Components\Select::make('responsible_aftersales')
                            ->options([
                                'davy' => 'Davy',
                                'cedric' => 'Cedric',
                            ])
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->default(true),
                        Forms\Components\Toggle::make('is_prospect_converted')
                            ->default(false),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Financial')
                    ->schema([
                        Forms\Components\TextInput::make('total_revenue')
                            ->label('Total Purchases')
                            ->numeric()
                            ->prefix('€')
                            ->disabled(),
                        Forms\Components\DateTimePicker::make('last_purchase_at')
                            ->label('Last Purchase')
                            ->disabled(),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Notes')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Supplier Information')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('billit_id')
                            ->label('Billit ID'),
                        TextEntry::make('vat_number')
                            ->label('VAT Number'),
                        TextEntry::make('clientCategory.name')
                            ->label('Category'),
                        TextEntry::make('clientSubcategory.name')
                            ->label('Subcategory'),
                        TextEntry::make('responsible_aftersales')
                            ->label('Responsible Aftersales'),
                        TextEntry::make('is_active')
                            ->label('Active'),
                        TextEntry::make('is_prospect_converted')
                            ->label('Prospect Converted'),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Financial')
                    ->schema([
                        TextEntry::make('total_revenue')
                            ->label('Total Purchases')
                            ->money('EUR'),
                        TextEntry::make('last_purchase_at')
                            ->label('Last Purchase')
                            ->dateTime(),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Notes')
                    ->schema([
                        TextEntry::make('notes'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('billit_id')
                    ->searchable(),
                Tables\Columns\TextColumn::make('vat_number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('clientCategory.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('responsible_aftersales')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('total_revenue')
                    ->label('Total Purchases')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_purchase_at')
                    ->label('Last Purchase')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('client_category_id')
                    ->relationship('clientCategory', 'name'),
                Tables\Filters\SelectFilter::make('responsible_aftersales')
                    ->options([
                        'davy' => 'Davy',
                        'cedric' => 'Cedric',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active'),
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

    public static function getRelations(): array
    {
        return [
            BranchesRelationManager::class,
            ContactsRelationManager::class,
            InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'edit' => Pages\EditSupplier::route('/{record}/edit'),
            'view' => Pages\ViewSupplier::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->where('category', 'supplier');
    }
}
