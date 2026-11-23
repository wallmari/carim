<?php

namespace App\Filament\Resources\Messages\Schemas;

use App\MessageStatus;
use App\Models\Contact;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('subject')
                    ->required()
                    ->disabled(fn (string $operation): bool => $operation === 'edit'),
                TextInput::make('from_address')
                    ->label('From address')
                    ->email()
                    ->maxLength(255),
                Select::make('identity_id')
                    ->label('Identity')
                    ->relationship('identity', 'name')
                    ->searchable()
                    ->preload(),
                Textarea::make('body')
                    ->required()
                    ->rows(8)
                    ->columnSpanFull()
                    ->disabled(fn (string $operation): bool => $operation === 'edit'),
                Select::make('parent_message_id')
                    ->label('Parent message')
                    ->relationship('parent', 'subject', ignoreRecord: true)
                    ->searchable()
                    ->preload()
                    ->placeholder('None (head of chain)'),
                Select::make('status')
                    ->options(MessageStatus::class)
                    ->default(MessageStatus::New->value)
                    ->required()
                    ->disabled(fn (string $operation): bool => $operation === 'create'),
                Select::make('contact_id')
                    ->label('Contact')
                    ->relationship('contact', 'last_name')
                    ->getOptionLabelFromRecordUsing(fn (Contact $record): string => trim("{$record->first_name} {$record->last_name}"))
                    ->searchable()
                    ->preload(),
                MessageSourceSection::make()
                    ->visibleOn('edit'),
            ]);
    }
}
