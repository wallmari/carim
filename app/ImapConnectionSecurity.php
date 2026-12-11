<?php

namespace App;

use Filament\Support\Contracts\HasLabel;

enum ImapConnectionSecurity: string implements HasLabel
{
    case Ssl = 'ssl';
    case StartTls = 'starttls';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ssl => 'SSL',
            self::StartTls => 'STARTTLS',
        };
    }
}
