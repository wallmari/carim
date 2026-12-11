<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\Pages;

use App\Filament\Clusters\Settings\Resources\ImapConnections\ImapConnectionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateImapConnection extends CreateRecord
{
    protected static string $resource = ImapConnectionResource::class;
}
