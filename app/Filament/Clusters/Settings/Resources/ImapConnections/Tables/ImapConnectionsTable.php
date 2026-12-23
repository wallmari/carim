<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ImapConnectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('hostname')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('port')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('security')
                    ->sortable(),
                TextColumn::make('username')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('last_run_failed')
                    ->boolean()
                    ->label('Status')
                    ->trueIcon('heroicon-o-x-circle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success')
                    ->tooltip(fn ($record): string => $record->last_run_failed ? 'Last run failed - edit to retry' : 'OK'),
                TextColumn::make('last_checked_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('last_checked_status')
                    ->sortable()
                    ->toggleable()
                    ->limit(50)
                    ->tooltip(fn ($record): ?string => $record->last_checked_status),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
