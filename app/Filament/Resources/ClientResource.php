<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClientResource\Pages;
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

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static ?string $navigationLabel = 'Clients';

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static UnitEnum|string|null $navigationGroup = 'Business Contacts';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Business Contact Information')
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
                        Forms\Components\TextInput::make('bank_name')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('bank_iban')
                            ->maxLength(34),
                        Forms\Components\Select::make('category')
                            ->options([
                                'customer' => 'Customer',
                                'supplier' => 'Supplier',
                            ])
                            ->required(),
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
                            ->numeric()
                            ->prefix('€')
                            ->disabled(),
                        Forms\Components\DateTimePicker::make('last_purchase_at')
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
                \Filament\Schemas\Components\Section::make('Business Contact Information')
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('billit_id')
                            ->label('Billit ID'),
                        TextEntry::make('vat_number')
                            ->label('VAT Number'),
                        TextEntry::make('bank_name')
                            ->label('Bank Name'),
                        TextEntry::make('bank_iban')
                            ->label('Bank IBAN'),
                        TextEntry::make('category')
                            ->label('Type'),
                        TextEntry::make('clientCategory.name')
                            ->label('Category'),
                        TextEntry::make('subcategory.name')
                            ->label('Subcategory'),
                        TextEntry::make('responsible_aftersales'),
                        TextEntry::make('is_active')
                            ->badge(),
                        TextEntry::make('is_prospect_converted')
                            ->badge(),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Financial')
                    ->schema([
                        TextEntry::make('total_revenue')
                            ->money('EUR'),
                        TextEntry::make('last_purchase_at')
                            ->date(),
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
                Tables\Columns\TextColumn::make('vat_number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('bank_iban')
                    ->label('IBAN')
                    ->searchable(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'supplier' ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('clientCategory.name')
                    ->label('Category')
                    ->searchable(),
                Tables\Columns\TextColumn::make('responsible_aftersales'),
                Tables\Columns\TextColumn::make('total_revenue')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('is_active')
                    ->badge(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'customer' => 'Customer',
                        'supplier' => 'Supplier',
                    ]),
                Tables\Filters\SelectFilter::make('client_category_id')
                    ->relationship('clientCategory', 'name'),
                Tables\Filters\SelectFilter::make('is_active')
                    ->options([
                        '1' => 'Active',
                        '0' => 'Inactive',
                    ]),
            ])
            ->actions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\ClientResource\RelationManagers\BranchesRelationManager::class,
            \App\Filament\Resources\ClientResource\RelationManagers\ContactsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
            'view' => Pages\ViewClient::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->where('category', 'customer');
    }
}
