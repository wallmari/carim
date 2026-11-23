<?php

namespace App\Filament\Resources\Messages\RelationManagers;

use App\Filament\Resources\Messages\Pages\ViewMessage;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ChainRelationManager extends RelationManager
{
    protected static string $relationship = 'chain';

    protected static ?string $title = 'Message chain';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === ViewMessage::class && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('subject')
            ->defaultSort('created_at', 'asc')
            ->columns([
                TextColumn::make('subject')
                    ->searchable(),
                TextColumn::make('from_address')
                    ->label('From address')
                    ->placeholder('-'),
                TextColumn::make('identity.name')
                    ->label('Identity')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('parent.subject')
                    ->label('Parent message')
                    ->placeholder('Head of chain'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }
}
