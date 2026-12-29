<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProspectResource\Pages;
use App\Filament\Resources\ProspectResource\RelationManagers\AppointmentsRelationManager;
use App\Filament\Resources\ProspectResource\RelationManagers\TasksRelationManager;
use App\Filament\Resources\ProspectResource\RelationManagers\TranscriptsRelationManager;
use App\Models\Prospect;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProspectResource extends Resource
{
    protected static ?string $model = Prospect::class;

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static UnitEnum|string|null $navigationGroup = 'Leads';

    public static function getLabel(): string
    {
        return 'Lead';
    }

    public static function getPluralLabel(): string
    {
        return 'Leads';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                \Filament\Schemas\Components\Section::make('Lead Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Contacpersoon')                            
                            ->maxLength(255),
                        Forms\Components\TextInput::make('company')
                            ->maxLength(255)
                            ->required(),
                        Forms\Components\Select::make('type')
                            ->label('Type / Category')
                            ->options([
                                'bar_cafe' => 'Bar/Café',
                                'restaurant_brasserie' => 'Restaurant/Brasserie',
                                'hotel' => 'Hotel(s)',
                                'event_location' => 'Event locatie/feestzaal',
                                'drinks_trade' => 'Drankenhandel',
                                'wholesale' => 'Groothandel',
                                'webshop' => 'Webshop',
                                'government' => 'Overheid',
                                'caterer_traiteur' => 'Cateraar/traiteur',
                                'other' => 'Overige',
                            ])
                            ->searchable(),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\Select::make('source')
                            ->label('Soort / Bron')
                            ->options([
                                'cold_calling' => 'Cold calling',
                                'via_via_contact' => 'Via via contact',
                                'gekende_interesse' => 'Gekende interesse',
                                'ons_gecontacteerd' => 'Ons gecontacteerd',
                                'bestaande_klant' => 'Bestaande klant',
                                'verloren_klant' => 'Verloren klant',
                                'beurs_contact' => 'Beurs contact',
                                'prospectie_gedaan' => 'Prospectie gedaan',
                            ])
                            ->searchable(),
                        Forms\Components\Select::make('pipeline_status')
                            ->label('Status')
                            ->options([
                                'te_contacteren' => 'Te contacteren',
                                'geen_feedback' => 'Geen feedback',
                                'geen_interesse' => 'Geen interesse',
                                'geen_afspraak' => 'Geen afspraak',
                                'mail_gestuurd' => 'Mail gestuurd',
                                'afspraak' => 'Afspraak',
                                'opnieuw_contacteren' => 'Opnieuw contacteren',
                                'follow_up_plannen' => 'Follow up plannen',
                                'reeds_klant' => 'Reeds klant',
                                'nieuw' => 'Nieuw',
                            ])
                            ->searchable(),
                        Forms\Components\Select::make('responsible_sales')
                            ->relationship('responsibleSales', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Toggle::make('is_converted_to_client')
                            ->default(false),
                        Forms\Components\TextInput::make('supplier')
                            ->label('Leverancier / Supplier')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('city')
                            ->label('Stad / Gemeente')
                            ->maxLength(255),
                        Forms\Components\Select::make('responsible_follow_up')
                            ->label('Verantwoordelijke Follow-up')
                            ->relationship('responsibleFollowUp', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('follow_up_status')
                            ->label('Follow-up Status')
                            ->options([
                                'te_bellen' => 'Te bellen',
                                'later_terug_bellen' => 'Later terug bellen',
                                'mail_versturen' => 'Mail versturen',
                                'niet_meer_contacteren' => 'Niet meer contacteren',
                                'opgepakt' => 'Opgepakt',
                            ])
                            ->searchable(),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('company')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->searchable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Stad / Gemeente')
                    ->searchable(),
                Tables\Columns\TextColumn::make('source')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('pipeline_status')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('supplier')
                    ->label('Leverancier / Supplier')
                    ->searchable(),
                Tables\Columns\TextColumn::make('responsibleSales.name')
                    ->label('Verantwoordelijke Sales')
                    ->searchable(),
                Tables\Columns\TextColumn::make('responsibleFollowUp.name')
                    ->label('Verantwoordelijke Follow-up')
                    ->searchable(),
                Tables\Columns\TextColumn::make('follow_up_status')
                    ->label('Follow-up Status')
                    ->badge()
                    ->searchable(),
                Tables\Columns\IconColumn::make('is_converted_to_client')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_contact_date')
                    ->label('Datum laatste contact')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('source')
                    ->options([
                        'cold_calling' => 'Cold calling',
                        'via_via_contact' => 'Via via contact',
                        'gekende_interesse' => 'Gekende interesse',
                        'ons_gecontacteerd' => 'Ons gecontacteerd',
                        'bestaande_klant' => 'Bestaande klant',
                        'verloren_klant' => 'Verloren klant',
                        'beurs_contact' => 'Beurs contact',
                        'prospectie_gedaan' => 'Prospectie gedaan',
                    ]),
                Tables\Filters\SelectFilter::make('pipeline_status')
                    ->options([
                        'te_contacteren' => 'Te contacteren',
                        'geen_feedback' => 'Geen feedback',
                        'geen_interesse' => 'Geen interesse',
                        'geen_afspraak' => 'Geen afspraak',
                        'mail_gestuurd' => 'Mail gestuurd',
                        'afspraak' => 'Afspraak',
                        'opnieuw_contacteren' => 'Opnieuw contacteren',
                        'follow_up_plannen' => 'Follow up plannen',
                        'reeds_klant' => 'Reeds klant',
                    ]),
                Tables\Filters\SelectFilter::make('responsible_sales')
                    ->relationship('responsibleSales', 'name'),
                \Filament\Tables\Filters\Filter::make('postal_code')
                    ->form([
                        \Filament\Forms\Components\TextInput::make('postal_code')
                            ->label('Postcode'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['postal_code'] ?? null,
                            fn (Builder $query, string $search): Builder => $query->whereRaw(
                                "JSON_UNQUOTE(JSON_EXTRACT(enrichment, '$.google_places.google_formatted_address')) LIKE ?",
                                ["%{$search}%"]
                            )
                        );
                    }),
            ])
            ->headerActions([
                \Filament\Actions\CreateAction::make(),
            ])
            ->actions([
                \Filament\Actions\ViewAction::make(),
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->recordUrl(fn ($record): string => static::getUrl('edit', ['record' => $record]))
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            TasksRelationManager::class,
            AppointmentsRelationManager::class,
            TranscriptsRelationManager::class,
        ];
    }

    public static function getRecordUrl($record): string
    {
        return static::getUrl('edit', ['record' => $record]);
    }

    public static function extractPostalCode($record): ?string
    {
        $enrichment = $record->enrichment;
        if (!is_array($enrichment)) {
            return null;
        }
        $googlePlaces = $enrichment['google_places'] ?? null;
        if (!is_array($googlePlaces)) {
            return null;
        }
        $address = $googlePlaces['google_formatted_address'] ?? null;
        if (!$address) {
            return null;
        }
        preg_match('/\b(\d{4})\b/', $address, $matches);
        return $matches[1] ?? null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProspects::route('/'),
            'create' => Pages\CreateProspect::route('/create'),
            'edit' => Pages\EditProspect::route('/{record}/edit'),
            'view' => Pages\ViewProspect::route('/{record}'),
            'import' => \App\Filament\Resources\ProspectResource\Pages\ImportProspects::route('/import'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['tasks', 'appointments']);
    }
}
