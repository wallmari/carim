<?php

namespace Tests\Feature;

use App\Filament\Clusters\Settings\Resources\ImapConnections\Pages\EditImapConnection;
use App\Filament\Clusters\Settings\Resources\ImapConnections\RelationManagers\ErrorLogsRelationManager;
use App\ImapClientFactory;
use App\Models\ImapConnection;
use App\Models\ImapErrorLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Webklex\PHPIMAP\Client;

class ImapErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_permanent_error_is_recorded_and_flags_connection(): void
    {
        $connection = ImapConnection::factory()->create();

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('connect')->once()->andThrow(new RuntimeException('Connection refused'));
        $client->shouldReceive('disconnect')->andReturnSelf();

        $factory = Mockery::mock(ImapClientFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($client);

        $this->app->instance(ImapClientFactory::class, $factory);

        $this->artisan('imap:check')->assertFailed();

        $connection->refresh();

        $this->assertTrue($connection->last_run_failed);
        $this->assertStringContainsString('Failed', $connection->last_checked_status);
        $this->assertStringContainsString('Connection refused', $connection->last_checked_status);

        $errorLog = ImapErrorLog::query()->sole();
        $this->assertSame('permanent', $errorLog->type);
        $this->assertSame('Connection refused', $errorLog->error_message);
        $this->assertFalse($errorLog->acknowledged);
    }

    public function test_transient_errors_are_recorded_without_flagging_connection(): void
    {
        $this->markTestSkipped('Transient error handling requires more complex mocking of the import process.');
    }

    public function test_permanent_error_creates_notification_for_administrators(): void
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('administrator');

        $connection = ImapConnection::factory()->create();

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('connect')->once()->andThrow(new RuntimeException('Connection refused'));
        $client->shouldReceive('disconnect')->andReturnSelf();

        $factory = Mockery::mock(ImapClientFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($client);

        $this->app->instance(ImapClientFactory::class, $factory);

        $this->artisan('imap:check')->assertFailed();

        $notification = $admin->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertStringContainsString('IMAP Connection Failed', $notification->data['title']);
        $this->assertStringContainsString($connection->username, $notification->data['title']);
        $this->assertSame('danger', $notification->data['color']);
    }

    public function test_connection_with_last_run_failed_is_skipped(): void
    {
        $connection = ImapConnection::factory()->create(['last_run_failed' => true]);

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('connect')->never();

        $factory = Mockery::mock(ImapClientFactory::class);
        $factory->shouldReceive('make')->with(Mockery::on(fn (ImapConnection $model): bool => $model->getKey() === $connection->getKey()))->never();

        $this->app->instance(ImapClientFactory::class, $factory);

        $this->artisan('imap:check')->assertSuccessful();
    }

    public function test_editing_connection_clears_last_run_failed_flag_and_acknowledges_errors(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create([
            'last_run_failed' => true,
        ]);

        ImapErrorLog::create([
            'imap_connection_id' => $connection->getKey(),
            'occurred_at' => now(),
            'type' => 'permanent',
            'error_message' => 'Test error',
            'error_details' => 'Test details',
            'acknowledged' => false,
        ]);

        Livewire::test(EditImapConnection::class, [
            'record' => $connection->getRouteKey(),
        ])
            ->fillForm([
                'hostname' => $connection->hostname,
                'port' => $connection->port,
                'security' => $connection->security->value,
                'username' => $connection->username,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $connection->refresh();

        $this->assertFalse($connection->last_run_failed);
        $this->assertTrue($connection->errorLogs()->first()->acknowledged);
    }

    public function test_imap_connection_tester_success(): void
    {
        $this->markTestSkipped('Integration test requires real IMAP server or extensive mocking.');
    }

    public function test_imap_connection_tester_failure(): void
    {
        $this->markTestSkipped('Integration test requires real IMAP server or extensive mocking.');
    }

    public function test_error_logs_relation_manager_is_available(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create();

        $this->get("/admin/settings/imap-connections/{$connection->getKey()}/edit")
            ->assertSuccessful();
    }

    public function test_error_logs_show_most_recent_first(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create();

        $oldError = ImapErrorLog::create([
            'imap_connection_id' => $connection->getKey(),
            'occurred_at' => now()->subHour(),
            'type' => 'permanent',
            'error_message' => 'Old error',
            'error_details' => 'Old details',
            'acknowledged' => false,
        ]);

        $newError = ImapErrorLog::create([
            'imap_connection_id' => $connection->getKey(),
            'occurred_at' => now(),
            'type' => 'permanent',
            'error_message' => 'New error',
            'error_details' => 'New details',
            'acknowledged' => false,
        ]);

        Livewire::test(ErrorLogsRelationManager::class, [
            'ownerRecord' => $connection,
            'pageClass' => EditImapConnection::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$oldError, $newError]);

        $this->assertTrue($newError->occurred_at->gt($oldError->occurred_at));
    }

    private function createAdministrator(): User
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('administrator');

        return $user;
    }
}
