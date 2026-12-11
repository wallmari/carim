<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\Pages;

use App\Filament\Clusters\Settings\Resources\ImapConnections\ImapConnectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListImapConnections extends ListRecords
{
    protected static string $resource = ImapConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
