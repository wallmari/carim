<?php

namespace App\Console\Commands;

use App\ImapMailboxImporter;
use App\Models\ImapConnection;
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

        ImapConnection::query()->each(function (ImapConnection $connection) use ($importer, &$failures): void {
            try {
                $imported = $importer->import($connection);

                $connection->update([
                    'last_checked_at' => now(),
                    'last_checked_status' => $imported === 0
                        ? 'No unread messages.'
                        : "Imported {$imported} unread message(s).",
                ]);

                $this->info("{$connection->username}: {$connection->last_checked_status}");
            } catch (Throwable $exception) {
                $failures++;

                $connection->update([
                    'last_checked_at' => now(),
                    'last_checked_status' => 'Connection failed: '.$exception->getMessage(),
                ]);

                report($exception);

                $this->error("{$connection->username}: {$exception->getMessage()}");
            }
        });

        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
