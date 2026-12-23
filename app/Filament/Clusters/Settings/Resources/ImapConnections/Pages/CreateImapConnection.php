<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\Pages;

use App\Filament\Clusters\Settings\Resources\ImapConnections\ImapConnectionResource;
use App\ImapConnectionTester;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateImapConnection extends CreateRecord
{
    protected static string $resource = ImapConnectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testConnection')
                ->label('Test Connection')
                ->icon('heroicon-o-wifi')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('Test IMAP Connection')
                ->modalDescription('This will test the connection using the current form values. The results will not be saved.')
                ->modalSubmitActionLabel('Test Now')
                ->action(function (ImapConnectionTester $tester): void {
                    $data = $this->form->getState();

                    $result = $tester->test([
                        'hostname' => $data['hostname'],
                        'port' => $data['port'],
                        'security' => $data['security'],
                        'username' => $data['username'],
                        'password' => $data['password'],
                    ]);

                    if ($result['connection'] && $result['inbox_listable']) {
                        Notification::make()
                            ->title('Connection test successful')
                            ->body($result['message'])
                            ->success()
                            ->send();
                    } elseif ($result['connection']) {
                        Notification::make()
                            ->title('Connection test partially successful')
                            ->body($result['message'])
                            ->warning()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Connection test failed')
                            ->body($result['message'])
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
