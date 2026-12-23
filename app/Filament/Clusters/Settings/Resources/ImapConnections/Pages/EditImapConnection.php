<?php

namespace App\Filament\Clusters\Settings\Resources\ImapConnections\Pages;

use App\Filament\Clusters\Settings\Resources\ImapConnections\ImapConnectionResource;
use App\Filament\Clusters\Settings\Resources\ImapConnections\RelationManagers\ErrorLogsRelationManager;
use App\ImapConnectionTester;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditImapConnection extends EditRecord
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

                    $password = filled($data['password'] ?? null)
                        ? $data['password']
                        : $this->getRecord()->password;

                    $result = $tester->test([
                        'hostname' => $data['hostname'],
                        'port' => $data['port'],
                        'security' => $data['security'],
                        'username' => $data['username'],
                        'password' => $password,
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
            DeleteAction::make(),
        ];
    }

    public function getRelationManagers(): array
    {
        return [
            ErrorLogsRelationManager::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->getRecord()->update([
            'last_run_failed' => false,
        ]);

        $this->getRecord()->errorLogs()->update([
            'acknowledged' => true,
        ]);
    }
}
