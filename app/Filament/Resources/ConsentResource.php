<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConsentResource\Pages;
use App\Models\Consent;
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

class ConsentResource extends Resource
{
    protected static ?string $model = Consent::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected static UnitEnum|string|null $navigationGroup = 'Marketing';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Consent Information')
                    ->schema([
                        Forms\Components\Select::make('mailing_list_id')
                            ->relationship('mailingList', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('consent_type')
                            ->options([
                                'legitimate_interest' => 'Legitimate Interest',
                                'explicit_consent' => 'Explicit Consent',
                            ])
                            ->required()
                            ->searchable(),
                        Forms\Components\Toggle::make('is_unsubscribed')
                            ->default(false),
                        Forms\Components\DateTimePicker::make('consented_at'),
                        Forms\Components\DateTimePicker::make('unsubscribed_at'),
                        Forms\Components\TextInput::make('source')
                            ->maxLength(100),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('mailingList.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('consent_type')
                    ->badge()
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_unsubscribed')
                    ->boolean(),
                Tables\Columns\TextColumn::make('consented_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('unsubscribed_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('consent_type')
                    ->options([
                        'legitimate_interest' => 'Legitimate Interest',
                        'explicit_consent' => 'Explicit Consent',
                    ]),
                Tables\Filters\TernaryFilter::make('is_unsubscribed'),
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
            'index' => Pages\ListConsents::route('/'),
            'create' => Pages\CreateConsent::route('/create'),
            'edit' => Pages\EditConsent::route('/{record}/edit'),
            'view' => Pages\ViewConsent::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([
            SoftDeletingScope::class,
        ]);
    }
}
