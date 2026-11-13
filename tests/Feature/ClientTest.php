<?php

namespace Tests\Feature;

use App\Filament\Resources\Clients\Pages\EditClient;
use App\Filament\Resources\Clients\RelationManagers\ContactsRelationManager;
use App\Models\Client;
use App\Models\Contact;
use App\Models\User;
use Filament\Actions\AssociateAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DissociateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_can_have_contacts(): void
    {
        $client = Client::factory()->create();
        $contact = Contact::factory()->for($client)->create();

        $this->assertTrue($client->contacts->contains($contact));
        $this->assertTrue($contact->client->is($client));
    }

    public function test_clients_can_be_soft_deleted(): void
    {
        $client = Client::factory()->create();

        $client->delete();

        $this->assertSoftDeleted($client);
    }

    public function test_administrator_can_view_a_clients_contacts(): void
    {
        $this->actingAs($this->createAdministrator());

        $client = Client::factory()->create();
        $contact = Contact::factory()->for($client)->create();

        Livewire::test(ContactsRelationManager::class, [
            'ownerRecord' => $client,
            'pageClass' => EditClient::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$contact]);
    }

    public function test_administrator_can_associate_an_existing_contact_with_a_client(): void
    {
        $this->actingAs($this->createAdministrator());

        $client = Client::factory()->create();
        $contact = Contact::factory()->create();

        Livewire::test(ContactsRelationManager::class, [
            'ownerRecord' => $client,
            'pageClass' => EditClient::class,
        ])
            ->callTableAction(AssociateAction::class, null, [
                'recordId' => $contact->getKey(),
            ]);

        $this->assertTrue($contact->fresh()->client->is($client));
    }

    public function test_administrator_can_create_a_contact_for_a_client(): void
    {
        $this->actingAs($this->createAdministrator());

        $client = Client::factory()->create();

        Livewire::test(ContactsRelationManager::class, [
            'ownerRecord' => $client,
            'pageClass' => EditClient::class,
        ])
            ->callTableAction(CreateAction::class, null, [
                'title' => 'Mr',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'phone' => '555-0100',
                'email' => 'john@example.com',
            ]);

        $this->assertDatabaseHas('contacts', [
            'client_id' => $client->getKey(),
            'email' => 'john@example.com',
        ]);
    }

    public function test_administrator_can_remove_a_contact_from_a_client(): void
    {
        $this->actingAs($this->createAdministrator());

        $client = Client::factory()->create();
        $contact = Contact::factory()->for($client)->create();

        Livewire::test(ContactsRelationManager::class, [
            'ownerRecord' => $client,
            'pageClass' => EditClient::class,
        ])
            ->callTableAction(DissociateAction::class, $contact);

        $this->assertNull($contact->fresh()->client_id);
    }

    private function createAdministrator(): User
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('administrator');

        return $user;
    }
}
