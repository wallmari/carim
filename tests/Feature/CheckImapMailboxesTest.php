<?php

namespace Tests\Feature;

use App\ImapClientFactory;
use App\ImapConnectionSecurity;
use App\MessageStatus;
use App\Models\Contact;
use App\Models\ImapConnection;
use App\Models\Message;
use App\WebklexImapClientFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;
use Webklex\PHPIMAP\Address;
use Webklex\PHPIMAP\Attribute;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\Folder;
use Webklex\PHPIMAP\Message as ImapMessage;
use Webklex\PHPIMAP\Query\WhereQuery;
use Webklex\PHPIMAP\Support\MessageCollection;

class CheckImapMailboxesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_unread_messages_and_marks_them_as_read(): void
    {
        $contact = Contact::factory()->create(['email' => 'jane@example.com']);
        $connection = ImapConnection::factory()->create();

        $imapMessage = $this->fakeImapMessage([
            'uid' => 42,
            'from' => 'jane@example.com',
            'subject' => 'Hello there',
            'body' => 'This is the body.',
            'message_id' => 'abc@example.com',
        ]);

        $this->fakeClient($connection, [$imapMessage]);

        $this->artisan('imap:check')->assertSuccessful();

        $message = Message::query()->sole();

        $this->assertSame('Hello there', $message->subject);
        $this->assertSame('This is the body.', $message->body);
        $this->assertSame('jane@example.com', $message->from_address);
        $this->assertSame($contact->getKey(), $message->contact_id);
        $this->assertSame(MessageStatus::New, $message->status);
        $this->assertSame([
            'source' => 'imap',
            'imap_connection_id' => $connection->getKey(),
            'imap_uid' => 42,
            'message_id' => 'abc@example.com',
            'from' => 'jane@example.com',
            'mailbox' => 'INBOX',
        ], $message->source);

        $connection->refresh();

        $this->assertNotNull($connection->last_checked_at);
        $this->assertSame('Imported 1 unread message(s).', $connection->last_checked_status);
    }

    public function test_it_imports_messages_without_a_matching_contact(): void
    {
        $connection = ImapConnection::factory()->create();

        $imapMessage = $this->fakeImapMessage([
            'uid' => 7,
            'from' => 'unknown@example.com',
            'subject' => 'Hello there',
            'body' => 'This is the body.',
            'message_id' => 'unknown@example.com',
        ]);

        $this->fakeClient($connection, [$imapMessage]);

        $this->artisan('imap:check')->assertSuccessful();

        $message = Message::query()->sole();

        $this->assertSame('unknown@example.com', $message->from_address);
        $this->assertNull($message->contact_id);
    }

    public function test_it_uses_the_html_body_when_no_text_body_is_available(): void
    {
        $connection = ImapConnection::factory()->create();

        $imapMessage = $this->fakeImapMessage([
            'uid' => 9,
            'from' => 'jane@example.com',
            'subject' => 'Hello there',
            'body' => '<p>This is the body.</p>',
            'message_id' => 'html@example.com',
            'has_text_body' => false,
        ]);

        $this->fakeClient($connection, [$imapMessage]);

        $this->artisan('imap:check')->assertSuccessful();

        $this->assertSame('<p>This is the body.</p>', Message::query()->sole()->body);
    }

    public function test_it_does_not_import_the_same_message_twice(): void
    {
        $connection = ImapConnection::factory()->create();

        Message::factory()->create([
            'subject' => 'Already imported',
            'source' => [
                'source' => 'imap',
                'imap_connection_id' => $connection->getKey(),
                'imap_uid' => 42,
            ],
        ]);

        $imapMessage = $this->fakeImapMessage([
            'uid' => 42,
            'from' => 'jane@example.com',
            'subject' => 'Hello there',
            'body' => 'This is the body.',
            'message_id' => 'abc@example.com',
        ]);

        $this->fakeClient($connection, [$imapMessage]);

        $this->artisan('imap:check')->assertSuccessful();

        $this->assertDatabaseCount('messages', 1);
        $this->assertSame('No unread messages.', $connection->fresh()->last_checked_status);
    }

    public function test_a_failing_connection_is_recorded_and_does_not_stop_other_connections(): void
    {
        $failingConnection = ImapConnection::factory()->create();

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('connect')->once()->andThrow(new RuntimeException('Connection refused'));
        $client->shouldReceive('disconnect')->andReturnSelf();

        $factory = Mockery::mock(ImapClientFactory::class);
        $factory->shouldReceive('make')->once()->with(Mockery::on(fn (ImapConnection $model): bool => $model->getKey() === $failingConnection->getKey()))->andReturn($client);

        $this->app->instance(ImapClientFactory::class, $factory);

        $this->artisan('imap:check')->assertFailed();

        $failingConnection->refresh();

        $this->assertNotNull($failingConnection->last_checked_at);
        $this->assertSame('Connection failed: Connection refused', $failingConnection->last_checked_status);
    }

    public function test_it_builds_a_client_from_the_stored_credentials(): void
    {
        $connection = ImapConnection::factory()->create([
            'hostname' => 'imap.example.com',
            'port' => 143,
            'security' => ImapConnectionSecurity::StartTls,
            'username' => 'user@example.com',
            'password' => 'secret',
        ]);

        $client = (new WebklexImapClientFactory)->make($connection);

        $this->assertSame('imap.example.com', $client->host);
        $this->assertSame(143, $client->port);
        $this->assertSame('starttls', $client->encryption);
        $this->assertSame('user@example.com', $client->username);
        $this->assertSame('secret', $client->password);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fakeImapMessage(array $data): MockInterface
    {
        $hasTextBody = $data['has_text_body'] ?? true;

        $message = Mockery::mock(ImapMessage::class);
        $message->shouldReceive('getUid')->andReturn($data['uid']);
        $message->shouldReceive('getFrom')->andReturn(new Attribute('from', [
            new Address((object) ['mail' => $data['from']]),
        ]));
        $message->shouldReceive('getSubject')->andReturn(new Attribute('subject', $data['subject']));
        $message->shouldReceive('getMessageId')->andReturn(new Attribute('message_id', $data['message_id']));
        $message->shouldReceive('hasTextBody')->andReturn($hasTextBody);

        if ($hasTextBody) {
            $message->shouldReceive('getTextBody')->andReturn($data['body']);
        } else {
            $message->shouldReceive('getHTMLBody')->andReturn($data['body']);
        }

        $message->shouldReceive('setFlag')->once()->with('Seen')->andReturnTrue();

        return $message;
    }

    /**
     * @param  array<int, MockInterface>  $messages
     */
    private function fakeClient(ImapConnection $connection, array $messages): void
    {
        $query = Mockery::mock(WhereQuery::class);
        $query->shouldReceive('whereUnseen')->once()->andReturnSelf();
        $query->shouldReceive('leaveUnread')->once()->andReturnSelf();
        $query->shouldReceive('get')->once()->andReturn(new MessageCollection($messages));

        $folder = Mockery::mock(Folder::class);
        $folder->shouldReceive('query')->once()->andReturn($query);

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('connect')->once()->andReturnSelf();
        $client->shouldReceive('getFolder')->once()->with('INBOX')->andReturn($folder);
        $client->shouldReceive('disconnect')->andReturnSelf();

        $factory = Mockery::mock(ImapClientFactory::class);
        $factory->shouldReceive('make')->once()->with(Mockery::on(fn (ImapConnection $model): bool => $model->getKey() === $connection->getKey()))->andReturn($client);

        $this->app->instance(ImapClientFactory::class, $factory);
    }
}
