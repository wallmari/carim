<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ErrorLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'errorLogs';

    protected static ?string $title = 'Error Log';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('error_message')
            ->columns([
                TextColumn::make('occurred_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Date/Time'),
                IconColumn::make('type')
                    ->icon(fn (string $state): string => match ($state) {
                        'permanent' => 'heroicon-o-exclamation-circle',
                        'transient' => 'heroicon-o-exclamation-triangle',
                        default => 'heroicon-o-question-mark-circle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'permanent' => 'danger',
                        'transient' => 'warning',
                        default => 'gray',
                    })
                    ->label('Type'),
                TextColumn::make('error_message')
                    ->label('Error Message')
                    ->limit(50)
                    ->tooltip(fn ($record): ?string => $record->error_message),
                IconColumn::make('acknowledged')
                    ->boolean()
                    ->label('Acknowledged'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->defaultSort('occurred_at', 'desc')
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
