<?php

namespace App\Filament\Resources\ProspectResource\RelationManagers;

use App\Models\Transcript;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class TranscriptsRelationManager extends RelationManager
{
    protected static string $relationship = 'transcripts';

    protected static ?string $title = 'Transcripties / Transcripts';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Transcript Details')
                    ->schema([
                        Textarea::make('transcript_text')
                            ->required()
                            ->columnSpanFull()
                            ->label('Transcript Text'),
                        Select::make('source')
                            ->options([
                                'voice' => 'Voice',
                                'visit_report' => 'Visit Report',
                                'call' => 'Call',
                            ])
                            ->default('call'),
                        TextInput::make('audio_file_path')
                            ->label('Audio File Path'),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('source')
                    ->badge(),
                Tables\Columns\TextColumn::make('transcript_text')
                    ->limit(50),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime(),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->headerActions([
                \Filament\Actions\CreateAction::make(),
            ]);
    }
}
