<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\Schemas;

use App\ImapConnectionSecurity;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ImapConnectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('hostname')
                    ->required()
                    ->maxLength(255),
                TextInput::make('port')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(65535)
                    ->default(993),
                Select::make('security')
                    ->options(ImapConnectionSecurity::class)
                    ->default(ImapConnectionSecurity::Ssl->value)
                    ->required(),
                TextInput::make('username')
                    ->required()
                    ->maxLength(255),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->saved(fn (?string $state): bool => filled($state))
                    ->afterStateHydrated(function (TextInput $component): void {
                        $component->state(null);
                    })
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Leave blank to keep the current password.' : null)
                    ->maxLength(255),
            ]);
    }
}
