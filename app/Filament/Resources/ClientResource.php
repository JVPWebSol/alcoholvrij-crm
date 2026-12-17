<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClientResource\Pages;
use App\Models\Client;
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

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static UnitEnum|string|null $navigationGroup = 'Clients';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Client Information')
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
                            ->relationship('category', 'name')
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
                Tables\Columns\TextColumn::make('category.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('responsible_aftersales')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('total_revenue')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_purchase_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('client_category_id')
                    ->relationship('category', 'name'),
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
            \App\Filament\Resources\ClientResource\RelationManagers\BranchesRelationManager::class,
            \App\Filament\Resources\ClientResource\RelationManagers\ContactsRelationManager::class,
            \App\Filament\Resources\ClientResource\RelationManagers\InvoicesRelationManager::class,
            \App\Filament\Resources\ClientResource\RelationManagers\TasksRelationManager::class,
            \App\Filament\Resources\ClientResource\RelationManagers\AppointmentsRelationManager::class,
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
        return parent::getEloquentQuery()->withoutGlobalScopes([
            SoftDeletingScope::class,
        ]);
    }
}
