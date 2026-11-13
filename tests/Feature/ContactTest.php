<?php

namespace Tests\Feature;

use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Models\Client;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_list_displays_the_associated_client(): void
    {
        $this->actingAs($this->createAdministrator());

        $client = Client::factory()->create(['name' => 'Acme Corp']);
        $contact = Contact::factory()->for($client)->create();

        Livewire::test(ListContacts::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$contact])
            ->assertTableColumnStateSet('client.name', 'Acme Corp', $contact);
    }

    public function test_administrator_can_filter_contacts_by_client_association(): void
    {
        $this->actingAs($this->createAdministrator());

        $client = Client::factory()->create();
        $contactWithClient = Contact::factory()->for($client)->create();
        $contactWithoutClient = Contact::factory()->create(['client_id' => null]);

        Livewire::test(ListContacts::class)
            ->filterTable('client_id', true)
            ->assertCanSeeTableRecords([$contactWithClient])
            ->assertCanNotSeeTableRecords([$contactWithoutClient]);

        Livewire::test(ListContacts::class)
            ->filterTable('client_id', false)
            ->assertCanSeeTableRecords([$contactWithoutClient])
            ->assertCanNotSeeTableRecords([$contactWithClient]);
    }

    public function test_administrator_can_associate_a_client_with_a_contact_on_the_edit_page(): void
    {
        $this->actingAs($this->createAdministrator());

        $client = Client::factory()->create();
        $contact = Contact::factory()->create(['client_id' => null]);

        Livewire::test(EditContact::class, ['record' => $contact->getRouteKey()])
            ->fillForm([
                'client_id' => $client->getKey(),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($contact->fresh()->client->is($client));
    }

    private function createAdministrator(): User
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('administrator');

        return $user;
    }
}
