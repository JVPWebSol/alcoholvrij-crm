<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProspectResource\Pages;
use App\Models\Prospect;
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

class ProspectResource extends Resource
{
    protected static ?string $model = Prospect::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static UnitEnum|string|null $navigationGroup = 'Prospects';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Prospect Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('company')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\Select::make('source')
                            ->options([
                                'website' => 'Website',
                                'cold_call' => 'Cold Call',
                                'referral' => 'Referral',
                                'event' => 'Event',
                                'other' => 'Other',
                            ])
                            ->searchable(),
                        Forms\Components\TextInput::make('score')
                            ->numeric(),
                        Forms\Components\Select::make('pipeline_status')
                            ->options([
                                'new' => 'New',
                                'called' => 'Called',
                                'appointment' => 'Appointment',
                                'proposal' => 'Proposal',
                                'won' => 'Won',
                                'lost' => 'Lost',
                            ])
                            ->searchable(),
                        Forms\Components\TextInput::make('target_group')
                            ->maxLength(100),
                        Forms\Components\Select::make('responsible_sales')
                            ->relationship('responsibleSales', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Toggle::make('is_converted_to_client')
                            ->default(false),
                    ])
                    ->columns(2),

                \Filament\Schemas\Components\Section::make('Enrichment & Call Results')
                    ->schema([
                        Forms\Components\Textarea::make('call_results')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('enrichment')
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
                Tables\Columns\TextColumn::make('company')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->searchable(),
                Tables\Columns\TextColumn::make('source')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('score')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('pipeline_status')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('target_group')
                    ->searchable(),
                Tables\Columns\TextColumn::make('responsibleSales.name')
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_converted_to_client')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'new' => 'New',
                        'called' => 'Called',
                        'appointment' => 'Appointment',
                        'proposal' => 'Proposal',
                        'won' => 'Won',
                        'lost' => 'Lost',
                    ]),
                Tables\Filters\SelectFilter::make('responsible_sales')
                    ->relationship('responsibleSales', 'name'),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProspects::route('/'),
            'create' => Pages\CreateProspect::route('/create'),
            'edit' => Pages\EditProspect::route('/{record}/edit'),
            'view' => Pages\ViewProspect::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([
            SoftDeletingScope::class,
        ]);
    }
}
