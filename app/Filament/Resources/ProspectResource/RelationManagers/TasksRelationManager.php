<?php

namespace App\Filament\Resources\ProspectResource\RelationManagers;

use App\Models\Task;
use App\Models\User;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;

class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    protected static ?string $title = 'Taken / Tasks';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Task Details')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        Select::make('type')
                            ->options([
                                'auto_followup' => 'Auto Follow-up',
                                'visit_report' => 'Visit Report',
                                'manual' => 'Manual',
                                'prospecting' => 'Prospecting',
                            ])
                            ->default('manual'),
                        Select::make('status')
                            ->options([
                                'open' => 'Open',
                                'overdue' => 'Overdue',
                                'completed' => 'Completed',
                            ])
                            ->default('open'),
                        Select::make('assigned_to')
                            ->label('Assigned To')
                            ->relationship('assignedTo', 'name')
                            ->searchable()
                            ->preload(),
                        DateTimePicker::make('due_at')
                            ->label('Due Date'),
                        DateTimePicker::make('completed_at')
                            ->label('Completed At'),
                        Textarea::make('notes')
                            ->columnSpanFull(),
                    ])->columns(2)->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge(),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                Tables\Columns\TextColumn::make('assignedTo.name')
                    ->label('Assigned To'),
                Tables\Columns\TextColumn::make('due_at')
                    ->date(),
                Tables\Columns\TextColumn::make('completed_at')
                    ->date(),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'open' => 'Open',
                        'overdue' => 'Overdue',
                        'completed' => 'Completed',
                    ]),
            ])
            ->headerActions([
                \Filament\Actions\CreateAction::make(),
            ]);
    }
}
