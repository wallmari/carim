<?php

namespace App\Console\Commands;

use App\ImapImportResult;
use App\ImapMailboxImporter;
use App\Models\ImapConnection;
use App\Models\ImapErrorLog;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('imap:check')]
#[Description('Import unread emails from all configured IMAP connections')]
class CheckImapMailboxes extends Command
{
    public function handle(ImapMailboxImporter $importer): int
    {
        $failures = 0;

        ImapConnection::query()
            ->where('last_run_failed', false)
            ->each(function (ImapConnection $connection) use ($importer, &$failures): void {
                $result = $importer->import($connection);

                $connection->update([
                    'last_checked_at' => now(),
                    'last_checked_status' => $this->buildStatusMessage($result),
                    'last_run_failed' => $result->hasPermanentError(),
                ]);

                if ($result->hasPermanentError()) {
                    $failures++;
                    $this->handlePermanentError($connection, $result->permanentError);
                } elseif ($result->hasTransientErrors()) {
                    $this->handleTransientErrors($connection, $result->transientErrors);
                } else {
                    $this->info("{$connection->username}: {$connection->last_checked_status}");
                }
            });

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function buildStatusMessage(ImapImportResult $result): string
    {
        if ($result->hasPermanentError()) {
            return 'Failed: '.$result->permanentError->getMessage();
        }

        $messages = [];

        if ($result->importedCount === 0) {
            $messages[] = 'No unread messages.';
        } else {
            $messages[] = "Imported {$result->importedCount} unread message(s).";
        }

        if ($result->hasTransientErrors()) {
            $messages[] = count($result->transientErrors).' transient error(s) occurred.';
        }

        return implode(' ', $messages);
    }

    private function handlePermanentError(ImapConnection $connection, ?Throwable $error): void
    {
        if ($error === null) {
            return;
        }

        ImapErrorLog::create([
            'imap_connection_id' => $connection->getKey(),
            'occurred_at' => now(),
            'type' => 'permanent',
            'error_message' => $error->getMessage(),
            'error_details' => $error->getTraceAsString(),
        ]);

        $this->error("{$connection->username}: PERMANENT ERROR - {$error->getMessage()}");

        $this->notifyAdministrators($connection, $error, 'permanent');
    }

    private function handleTransientErrors(ImapConnection $connection, array $errors): void
    {
        foreach ($errors as $error) {
            ImapErrorLog::create([
                'imap_connection_id' => $connection->getKey(),
                'occurred_at' => now(),
                'type' => 'transient',
                'error_message' => $error->getMessage(),
                'error_details' => $error->getTraceAsString(),
            ]);
        }

        $this->warn("{$connection->username}: {$connection->last_checked_status}");

        $this->notifyAdministrators($connection, $errors[0] ?? null, 'transient');
    }

    private function notifyAdministrators(ImapConnection $connection, ?Throwable $error, string $type): void
    {
        $title = $type === 'permanent'
            ? "IMAP Connection Failed: {$connection->username}"
            : "IMAP Connection Warnings: {$connection->username}";

        $body = $error?->getMessage() ?? 'An error occurred during IMAP import.';

        Notification::make()
            ->title($title)
            ->body($body)
            ->color($type === 'permanent' ? 'danger' : 'warning')
            ->persistent()
            ->sendToDatabase($this->getAdminUsers());
    }

    private function getAdminUsers(): array
    {
        return User::whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->get()->all();
    }
}
