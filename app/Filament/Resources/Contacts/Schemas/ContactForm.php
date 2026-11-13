<?php

namespace App\Filament\Resources\Contacts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ContactForm
{
    public static function configure(Schema $schema, bool $includeClient = true): Schema
    {
        $components = [
            TextInput::make('title')
                ->required(),
            TextInput::make('first_name')
                ->required(),
            TextInput::make('last_name')
                ->required(),
            TextInput::make('phone')
                ->tel()
                ->required(),
            TextInput::make('email')
                ->label('Email address')
                ->email()
                ->required(),
        ];

        if ($includeClient) {
            $components[] = Select::make('client_id')
                ->relationship('client', 'name')
                ->searchable()
                ->preload()
                ->visibleOn('edit');
        }

        return $schema->components($components);
    }
}
