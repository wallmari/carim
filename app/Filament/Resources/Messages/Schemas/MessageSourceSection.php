<?php

namespace App\Filament\Resources\Messages\Schemas;

use App\Models\Message;
use App\Models\User;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Str;

class MessageSourceSection
{
    public static function make(): Section
    {
        return Section::make('Message source')
            ->collapsed()
            ->compact()
            ->secondary()
            ->columnSpanFull()
            ->schema([
                KeyValueEntry::make('source')
                    ->hiddenLabel()
                    ->keyLabel('Field')
                    ->valueLabel('Value')
                    ->getStateUsing(fn (?Message $record): array => static::sourceState($record))
                    ->placeholder('No source information.'),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function sourceState(?Message $record): array
    {
        $source = $record?->source ?? [];

        if (filled($source['created_by'] ?? null)) {
            $user = User::find($source['created_by']);

            $source['created_by'] = $user
                ? "{$user->name} ({$source['created_by']})"
                : $source['created_by'];
        }

        $formattedSource = [];

        foreach ($source as $key => $value) {
            $formattedSource[Str::headline((string) $key)] = $value;
        }

        return $formattedSource;
    }
}
