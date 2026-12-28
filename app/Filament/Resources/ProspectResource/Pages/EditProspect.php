<?php

namespace App\Filament\Resources\ProspectResource\Pages;

use App\Filament\Resources\ProspectResource;
use Filament\Forms\Components\RelatedRecords;
use Filament\Forms\Form;
use Filament\Resources\Pages\EditRecord;

class EditProspect extends EditRecord
{
    protected static string $resource = ProspectResource::class;

    public function getForm(Form $form): Form
    {
        parent::getForm($form);

        $form->schema(array_merge(
            $form->getSchema(),
            [
                RelatedRecords::make('tasks')
                    ->label('Taken / Tasks')
                    ->relationship('tasks'),
                RelatedRecords::make('appointments')
                    ->label('Afspraken / Appointments')
                    ->relationship('appointments'),
                RelatedRecords::make('transcripts')
                    ->label('Transcripties / Transcripts')
                    ->relationship('transcripts'),
            ]
        ));

        return $form;
    }
}
