<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\Pages;

use App\Filament\Clusters\Settings\Resources\ImapConnections\ImapConnectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditImapConnection extends EditRecord
{
    protected static string $resource = ImapConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
