<?php

namespace App;

use App\Models\Contact;
use App\Models\ImapConnection;
use App\Models\Message;
use RuntimeException;
use Webklex\PHPIMAP\Address;
use Webklex\PHPIMAP\Message as ImapMessage;

class ImapMailboxImporter
{
    public function __construct(private readonly ImapClientFactory $clientFactory) {}

    /**
     * Import all unread messages from the connection's inbox.
     *
     * @return int The number of messages that were imported.
     */
    public function import(ImapConnection $connection): int
    {
        $client = $this->clientFactory->make($connection);
        $client->connect();

        try {
            $folder = $client->getFolder('INBOX');

            if ($folder === null) {
                throw new RuntimeException('The INBOX folder could not be found.');
            }

            $messages = $folder->query()->whereUnseen()->leaveUnread()->get();

            $imported = 0;

            foreach ($messages as $message) {
                if ($this->importMessage($connection, $message)) {
                    $imported++;
                }

                $message->setFlag('Seen');
            }

            return $imported;
        } finally {
            $client->disconnect();
        }
    }

    private function importMessage(ImapConnection $connection, ImapMessage $message): bool
    {
        $uid = (int) $message->getUid();

        if ($this->alreadyImported($connection, $uid)) {
            return false;
        }

        $fromAddress = $this->fromAddress($message);

        $contact = $fromAddress === null
            ? null
            : Contact::query()->where('email', $fromAddress)->first();

        Message::create([
            'subject' => (string) $message->getSubject(),
            'from_address' => $fromAddress,
            'body' => $message->hasTextBody() ? $message->getTextBody() : $message->getHTMLBody(),
            'status' => MessageStatus::New,
            'contact_id' => $contact?->getKey(),
            'source' => [
                'source' => 'imap',
                'imap_connection_id' => $connection->getKey(),
                'imap_uid' => $uid,
                'message_id' => (string) $message->getMessageId(),
                'from' => $fromAddress,
                'mailbox' => 'INBOX',
            ],
        ]);

        return true;
    }

    private function fromAddress(ImapMessage $message): ?string
    {
        $from = $message->getFrom()->first();

        if ($from instanceof Address && filled($from->mail)) {
            return $from->mail;
        }

        return null;
    }

    private function alreadyImported(ImapConnection $connection, int $uid): bool
    {
        return Message::query()
            ->where('source->imap_connection_id', $connection->getKey())
            ->where('source->imap_uid', $uid)
            ->exists();
    }
}
