<?php

namespace App\Filament\Resources\ProspectResource\Pages;

use App\Filament\Resources\ProspectResource;
use Filament\Infolists\Components\RelatedRecords;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewProspect extends ViewRecord
{
    protected static string $resource = ProspectResource::class;

    public function getInfolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                RelatedRecords::make('tasks')
                    ->label('Taken / Tasks')
                    ->relationship('tasks')
                    ->columns([
                        RelatedRecords\ColumnLayout\Grid::make(2)
                            ->schema([
                                RelatedRecords\ColumnLayout\TextColumn::make('title'),
                                RelatedRecords\ColumnLayout\TextColumn::make('type')->badge(),
                                RelatedRecords\ColumnLayout\TextColumn::make('status')->badge(),
                                RelatedRecords\ColumnLayout\TextColumn::make('due_at')->date(),
                            ]),
                    ]),
                RelatedRecords::make('appointments')
                    ->label('Afspraken / Appointments')
                    ->relationship('appointments')
                    ->columns([
                        RelatedRecords\ColumnLayout\Grid::make(2)
                            ->schema([
                                RelatedRecords\ColumnLayout\TextColumn::make('title'),
                                RelatedRecords\ColumnLayout\TextColumn::make('starts_at')->dateTime(),
                                RelatedRecords\ColumnLayout\TextColumn::make('ends_at')->dateTime(),
                                RelatedRecords\ColumnLayout\TextColumn::make('status')->badge(),
                            ]),
                    ]),
                RelatedRecords::make('transcripts')
                    ->label('Transcripties / Transcripts')
                    ->relationship('transcripts')
                    ->columns([
                        RelatedRecords\ColumnLayout\Grid::make(2)
                            ->schema([
                                RelatedRecords\ColumnLayout\TextColumn::make('source')->badge(),
                                RelatedRecords\ColumnLayout\TextColumn::make('transcript_text')->limit(50),
                                RelatedRecords\ColumnLayout\TextColumn::make('created_at')->dateTime(),
                            ]),
                    ]),
            ]);
    }
}
