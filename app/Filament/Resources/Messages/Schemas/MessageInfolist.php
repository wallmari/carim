<?php

namespace App\Filament\Resources\Messages\Schemas;

use App\Models\Message;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class MessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('subject'),
                TextEntry::make('from_address')
                    ->label('From address')
                    ->placeholder('-'),
                TextEntry::make('identity.name')
                    ->label('Identity')
                    ->placeholder('-'),
                TextEntry::make('body')
                    ->columnSpanFull(),
                TextEntry::make('status')
                    ->badge(),
                TextEntry::make('parent.subject')
                    ->label('Parent message')
                    ->placeholder('Head of chain'),
                TextEntry::make('contact.last_name')
                    ->label('Contact')
                    ->formatStateUsing(fn (Message $record): ?string => $record->contact
                        ? trim("{$record->contact->first_name} {$record->contact->last_name}")
                        : null)
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
