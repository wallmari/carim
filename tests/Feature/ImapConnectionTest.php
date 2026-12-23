<?php

namespace Tests\Feature;

use App\Filament\Clusters\Settings\Resources\ImapConnections\Pages\CreateImapConnection;
use App\Filament\Clusters\Settings\Resources\ImapConnections\Pages\EditImapConnection;
use App\Filament\Clusters\Settings\Resources\ImapConnections\Pages\ListImapConnections;
use App\ImapConnectionSecurity;
use App\Models\ImapConnection;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ImapConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_imap_connection_password_is_encrypted_in_the_database(): void
    {
        $connection = ImapConnection::factory()->create(['password' => 'plain-text-secret']);

        $storedPassword = $this->getStoredPassword($connection);

        $this->assertNotSame('plain-text-secret', $storedPassword);
        $this->assertStringNotContainsString('plain-text-secret', $storedPassword);
        $this->assertSame('plain-text-secret', $connection->fresh()->password);
    }

    public function test_imap_connection_password_is_not_exposed_when_the_model_is_serialized(): void
    {
        $connection = ImapConnection::factory()->create(['password' => 'plain-text-secret']);

        $this->assertArrayNotHasKey('password', $connection->toArray());
    }

    public function test_administrator_is_redirected_to_the_imap_connections_when_opening_the_settings_cluster(): void
    {
        $this->actingAs($this->createAdministrator());

        $this->get('/admin/settings')
            ->assertRedirect('/admin/settings/imap-connections');
    }

    public function test_administrator_can_list_imap_connections(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create([
            'hostname' => 'imap.example.com',
            'username' => 'john@example.com',
            'password' => 'plain-text-secret',
            'security' => ImapConnectionSecurity::StartTls,
            'last_checked_at' => '2026-12-04 10:00:00',
            'last_checked_status' => 'Connection successful',
        ]);

        $this->get('/admin/settings/imap-connections')
            ->assertOk()
            ->assertSee('Settings')
            ->assertSeeInOrder(['Messages', 'Settings'])
            ->assertSee('IMAP connections')
            ->assertSee('imap.example.com')
            ->assertSee('STARTTLS')
            ->assertSee('john@example.com')
            ->assertSee('Connection successful')
            ->assertDontSee('plain-text-secret');

        Livewire::test(ListImapConnections::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$connection])
            ->assertTableColumnStateSet('security', ImapConnectionSecurity::StartTls, $connection)
            ->assertTableColumnStateSet('last_checked_status', 'Connection successful', $connection);
    }

    public function test_administrator_can_create_an_imap_connection(): void
    {
        $this->actingAs($this->createAdministrator());

        Livewire::test(CreateImapConnection::class)
            ->fillForm([
                'hostname' => 'imap.example.com',
                'port' => 993,
                'security' => 'starttls',
                'username' => 'john@example.com',
                'password' => 'plain-text-secret',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $connection = ImapConnection::query()->sole();

        $this->assertSame('imap.example.com', $connection->hostname);
        $this->assertSame(993, $connection->port);
        $this->assertSame(ImapConnectionSecurity::StartTls, $connection->security);
        $this->assertDatabaseHas('imap_connections', ['id' => $connection->getKey(), 'security' => 'starttls']);
        $this->assertSame('john@example.com', $connection->username);
        $this->assertSame('plain-text-secret', $connection->password);
        $this->assertStringNotContainsString('plain-text-secret', $this->getStoredPassword($connection));
    }

    public function test_password_is_required_when_creating_an_imap_connection(): void
    {
        $this->actingAs($this->createAdministrator());

        Livewire::test(CreateImapConnection::class)
            ->fillForm([
                'hostname' => 'imap.example.com',
                'port' => 993,
                'username' => 'john@example.com',
            ])
            ->call('create')
            ->assertHasFormErrors(['password' => 'required']);

        $this->assertDatabaseCount('imap_connections', 0);
    }

    public function test_imap_connection_port_must_be_a_valid_tcp_port(): void
    {
        $this->actingAs($this->createAdministrator());

        Livewire::test(CreateImapConnection::class)
            ->fillForm(['port' => 0])
            ->call('create')
            ->assertHasFormErrors(['port' => 'min']);

        Livewire::test(CreateImapConnection::class)
            ->fillForm(['port' => 65536])
            ->call('create')
            ->assertHasFormErrors(['port' => 'max']);

        $this->assertDatabaseCount('imap_connections', 0);
    }

    public function test_imap_connection_security_offers_ssl_and_starttls_and_defaults_to_ssl(): void
    {
        $this->actingAs($this->createAdministrator());

        Livewire::test(CreateImapConnection::class)
            ->assertFormFieldExists('security', fn (Select $field): bool => $field->getOptions() === [
                'ssl' => 'SSL',
                'starttls' => 'STARTTLS',
            ])
            ->assertFormSet(['security' => ImapConnectionSecurity::Ssl]);
    }

    public function test_imap_connection_security_must_be_ssl_or_starttls(): void
    {
        $this->actingAs($this->createAdministrator());

        Livewire::test(CreateImapConnection::class)
            ->fillForm([
                'hostname' => 'imap.example.com',
                'port' => 143,
                'security' => 'invalid',
                'username' => 'john@example.com',
                'password' => 'plain-text-secret',
            ])
            ->call('create')
            ->assertHasFormErrors(['security' => 'The selected security is invalid.']);

        $this->assertDatabaseCount('imap_connections', 0);
    }

    public function test_existing_imap_connections_default_to_ssl_security(): void
    {
        $id = DB::table('imap_connections')->insertGetId([
            'hostname' => 'imap.example.com',
            'port' => 993,
            'username' => 'john@example.com',
            'password' => 'ciphertext',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(ImapConnectionSecurity::Ssl, ImapConnection::query()->findOrFail($id)->security);
    }

    public function test_last_checked_fields_are_stored_on_the_imap_connection(): void
    {
        $connection = ImapConnection::factory()->create([
            'last_checked_at' => '2026-12-04 10:00:00',
            'last_checked_status' => 'Connection successful',
        ]);

        $connection = $connection->fresh();

        $this->assertInstanceOf(Carbon::class, $connection->last_checked_at);
        $this->assertSame('2026-12-04 10:00:00', $connection->last_checked_at->format('Y-m-d H:i:s'));
        $this->assertSame('Connection successful', $connection->last_checked_status);
    }

    public function test_last_checked_fields_are_not_editable_in_the_admin_form(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create([
            'last_checked_at' => '2026-12-04 10:00:00',
            'last_checked_status' => 'Connection successful',
        ]);

        Livewire::test(CreateImapConnection::class)
            ->assertFormFieldDoesNotExist('last_checked_at')
            ->assertFormFieldDoesNotExist('last_checked_status');

        Livewire::test(EditImapConnection::class, ['record' => $connection->getRouteKey()])
            ->assertFormFieldDoesNotExist('last_checked_at')
            ->assertFormFieldDoesNotExist('last_checked_status')
            ->fillForm([
                'hostname' => 'mail.example.org',
                'port' => 143,
                'username' => 'jane@example.org',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $connection->refresh();

        $this->assertSame('2026-12-04 10:00:00', $connection->last_checked_at?->format('Y-m-d H:i:s'));
        $this->assertSame('Connection successful', $connection->last_checked_status);
    }

    public function test_administrator_can_change_the_security_of_an_imap_connection(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create(['security' => ImapConnectionSecurity::Ssl]);

        Livewire::test(EditImapConnection::class, ['record' => $connection->getRouteKey()])
            ->assertFormSet(['security' => ImapConnectionSecurity::Ssl])
            ->fillForm(['security' => 'starttls'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(ImapConnectionSecurity::StartTls, $connection->fresh()->security);
    }

    public function test_administrator_can_edit_an_imap_connection_without_changing_its_password(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create([
            'security' => ImapConnectionSecurity::StartTls,
            'password' => 'plain-text-secret',
        ]);

        Livewire::test(EditImapConnection::class, ['record' => $connection->getRouteKey()])
            ->fillForm([
                'hostname' => 'mail.example.org',
                'port' => 143,
                'username' => 'jane@example.org',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $connection->refresh();

        $this->assertSame('mail.example.org', $connection->hostname);
        $this->assertSame(143, $connection->port);
        $this->assertSame(ImapConnectionSecurity::StartTls, $connection->security);
        $this->assertSame('jane@example.org', $connection->username);
        $this->assertSame('plain-text-secret', $connection->password);
    }

    public function test_administrator_can_change_the_password_of_an_imap_connection(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create(['password' => 'plain-text-secret']);

        Livewire::test(EditImapConnection::class, ['record' => $connection->getRouteKey()])
            ->fillForm(['password' => 'new-secret'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('new-secret', $connection->fresh()->password);
        $this->assertStringNotContainsString('new-secret', $this->getStoredPassword($connection));
    }

    public function test_the_existing_password_is_not_displayed_when_editing_an_imap_connection(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create([
            'hostname' => 'imap.example.com',
            'port' => 993,
            'username' => 'john@example.com',
            'password' => 'plain-text-secret',
            'security' => ImapConnectionSecurity::StartTls,
            'last_checked_at' => '2026-12-04 10:00:00',
            'last_checked_status' => 'Connection successful',
        ]);

        $this->get("/admin/settings/imap-connections/{$connection->getRouteKey()}/edit")
            ->assertOk()
            ->assertSee('Leave blank to keep the current password.')
            ->assertDontSee('plain-text-secret');

        Livewire::test(EditImapConnection::class, ['record' => $connection->getRouteKey()])
            ->assertFormSet([
                'hostname' => 'imap.example.com',
                'port' => 993,
                'security' => ImapConnectionSecurity::StartTls,
                'username' => 'john@example.com',
            ])
            ->assertSet('data.password', null);
    }

    public function test_administrator_can_delete_an_imap_connection(): void
    {
        $this->actingAs($this->createAdministrator());

        $connection = ImapConnection::factory()->create();

        Livewire::test(ListImapConnections::class)
            ->callTableAction(DeleteAction::class, $connection);

        $this->assertModelMissing($connection);
    }

    public function test_non_administrators_cannot_manage_imap_connections(): void
    {
        Role::create(['name' => 'staff', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('staff');

        $connection = ImapConnection::factory()->create();

        $this->actingAs($user)
            ->get('/admin/settings/imap-connections')
            ->assertForbidden();

        $this->actingAs($user)
            ->get("/admin/settings/imap-connections/{$connection->getRouteKey()}/edit")
            ->assertForbidden();
    }

    private function createAdministrator(): User
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('administrator');

        return $user;
    }

    private function getStoredPassword(ImapConnection $connection): ?string
    {
        return DB::table('imap_connections')->where('id', $connection->getKey())->value('password');
    }
}
