<?php

namespace App;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MessageStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case WaitingForReply = 'waiting_for_reply';
    case Responded = 'responded';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'New',
            self::WaitingForReply => 'Waiting for reply',
            self::Responded => 'Responded',
            self::Closed => 'Closed',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::WaitingForReply => 'warning',
            self::Responded => 'success',
            self::Closed => 'success',
        };
    }
}
