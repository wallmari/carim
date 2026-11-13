<?php

namespace Tests\Feature;

use App\Filament\Resources\Messages\Pages\CreateMessage;
use App\Filament\Resources\Messages\Pages\EditMessage;
use App\Filament\Resources\Messages\Pages\ListMessages;
use App\Filament\Resources\Messages\Pages\ViewMessage;
use App\MessageStatus;
use App\Models\Contact;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_message_belongs_to_a_contact(): void
    {
        $contact = Contact::factory()->create();
        $message = Message::factory()->create(['contact_id' => $contact->getKey()]);

        $this->assertTrue($message->contact->is($contact));
        $this->assertTrue($contact->messages->contains($message));
    }

    public function test_immutable_fields_cannot_be_changed_after_creation(): void
    {
        $message = Message::factory()->create([
            'subject' => 'Original subject',
            'body' => 'Original body',
            'source' => ['channel' => 'email', 'from' => 'sender@example.com'],
        ]);

        $message->update([
            'subject' => 'Updated subject',
            'body' => 'Updated body',
            'source' => ['channel' => 'sms'],
        ]);

        $message->refresh();

        $this->assertSame('Original subject', $message->subject);
        $this->assertSame('Original body', $message->body);
        $this->assertSame(['channel' => 'email', 'from' => 'sender@example.com'], $message->source);
    }

    public function test_administrator_can_create_a_message(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator);

        $contact = Contact::factory()->create();

        Livewire::test(CreateMessage::class)
            ->fillForm([
                'subject' => 'Hello',
                'body' => 'This is the message body.',
                'status' => MessageStatus::Closed->value,
                'contact_id' => $contact->getKey(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $message = Message::where('subject', 'Hello')->firstOrFail();

        $this->assertSame(MessageStatus::New, $message->status);
        $this->assertSame($contact->getKey(), $message->contact_id);
        $this->assertSame([
            'source' => 'manual',
            'created_by' => $administrator->getKey(),
        ], $message->source);
    }

    public function test_administrator_cannot_change_the_subject_or_body_when_editing_a_message(): void
    {
        $this->actingAs($this->createAdministrator());

        $message = Message::factory()->create([
            'subject' => 'Original subject',
            'body' => 'Original body',
        ]);

        Livewire::test(EditMessage::class, ['record' => $message->getRouteKey()])
            ->fillForm([
                'subject' => 'Changed subject',
                'body' => 'Changed body',
                'status' => MessageStatus::Closed->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $message->refresh();

        $this->assertSame('Original subject', $message->subject);
        $this->assertSame('Original body', $message->body);
        $this->assertSame(MessageStatus::Closed, $message->status);
    }

    public function test_administrator_can_list_messages(): void
    {
        $this->actingAs($this->createAdministrator());

        $message = Message::factory()->create();

        Livewire::test(ListMessages::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$message]);
    }

    public function test_message_source_is_displayed_on_the_edit_page(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator);

        $message = Message::factory()->create([
            'source' => ['source' => 'manual', 'created_by' => $administrator->getKey()],
        ]);

        Livewire::test(EditMessage::class, ['record' => $message->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('manual')
            ->assertSee('Created By')
            ->assertSee($administrator->name)
            ->assertSee("({$administrator->getKey()})");
    }

    public function test_message_source_is_displayed_on_the_view_page(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator);

        $message = Message::factory()->create([
            'source' => ['source' => 'manual', 'created_by' => $administrator->getKey()],
        ]);

        Livewire::test(ViewMessage::class, ['record' => $message->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('manual')
            ->assertSee('Created By')
            ->assertSee($administrator->name)
            ->assertSee("({$administrator->getKey()})");
    }

    private function createAdministrator(): User
    {
        Role::create(['name' => 'administrator', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole('administrator');

        return $user;
    }
}
