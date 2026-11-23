<?php

namespace Tests\Feature;

use App\Filament\Resources\Messages\Pages\CreateMessage;
use App\Filament\Resources\Messages\Pages\EditMessage;
use App\Filament\Resources\Messages\Pages\ListMessages;
use App\Filament\Resources\Messages\Pages\ViewMessage;
use App\Filament\Resources\Messages\RelationManagers\ChainRelationManager;
use App\MessageStatus;
use App\Models\Contact;
use App\Models\Identity;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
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

    public function test_messages_can_form_a_parent_child_chain(): void
    {
        $head = Message::factory()->create();
        $reply = Message::factory()->create(['parent_message_id' => $head->getKey()]);

        $this->assertNull($head->parent_message_id);
        $this->assertTrue($reply->parent->is($head));
        $this->assertTrue($head->replies->contains($reply));
    }

    public function test_a_message_belongs_to_an_identity(): void
    {
        $identity = Identity::factory()->create();
        $message = Message::factory()->create(['identity_id' => $identity->getKey()]);

        $this->assertTrue($message->identity->is($identity));
    }

    public function test_last_message_in_chain_returns_the_most_recent_message(): void
    {
        $head = Message::factory()->create(['created_at' => now()->subHour()]);
        $reply = Message::factory()->create([
            'parent_message_id' => $head->getKey(),
            'created_at' => now(),
        ]);

        $this->assertTrue($head->lastMessageInChain()->is($reply));
    }

    public function test_a_message_cannot_be_a_reply_to_its_descendant(): void
    {
        $head = Message::factory()->create();
        $reply = Message::factory()->create(['parent_message_id' => $head->getKey()]);

        $this->expectException(ValidationException::class);

        $head->update(['parent_message_id' => $reply->getKey()]);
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

    public function test_administrator_can_reply_to_the_last_message_in_the_chain(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator);

        $identity = Identity::factory()->create([
            'name' => 'Support',
            'email' => 'support@example.com',
        ]);
        $head = Message::factory()->create([
            'subject' => 'Original question',
            'created_at' => now()->subHour(),
        ]);
        $lastMessage = Message::factory()->create([
            'subject' => 'Earlier reply',
            'parent_message_id' => $head->getKey(),
            'created_at' => now(),
        ]);

        Livewire::test(ViewMessage::class, ['record' => $head->getRouteKey()])
            ->assertActionVisible('reply')
            ->callAction('reply', [
                'identity_id' => $identity->getKey(),
                'from_address' => 'support@example.com',
                'subject' => 'Re: Original question',
                'body' => 'Here is our reply.',
            ])
            ->assertHasNoFormErrors();

        $reply = Message::where('subject', 'Re: Original question')->firstOrFail();

        $this->assertSame($lastMessage->getKey(), $reply->parent_message_id);
        $this->assertSame($identity->getKey(), $reply->identity_id);
        $this->assertSame('support@example.com', $reply->from_address);
        $this->assertSame(MessageStatus::New, $reply->status);
        $this->assertSame([
            'source' => 'reply',
            'created_by' => $administrator->getKey(),
            'reply_to' => $lastMessage->getKey(),
        ], $reply->source);
        $this->assertSame(MessageStatus::Responded, $head->fresh()->status);
    }

    public function test_creating_a_nested_reply_marks_the_top_level_message_as_responded(): void
    {
        $head = Message::factory()->create(['status' => MessageStatus::WaitingForReply]);
        $reply = Message::factory()->create(['parent_message_id' => $head->getKey()]);

        Message::factory()->create(['parent_message_id' => $reply->getKey()]);

        $this->assertSame(MessageStatus::Responded, $head->fresh()->status);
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

    public function test_the_view_page_shows_the_entire_message_chain_oldest_first(): void
    {
        $this->actingAs($this->createAdministrator());

        $head = Message::factory()->create([
            'subject' => 'Head message',
            'created_at' => now()->subHour(),
        ]);
        $reply = Message::factory()->create([
            'subject' => 'First reply',
            'parent_message_id' => $head->getKey(),
            'created_at' => now()->subMinutes(30),
        ]);
        $nestedReply = Message::factory()->create([
            'subject' => 'Second reply',
            'parent_message_id' => $reply->getKey(),
            'created_at' => now(),
        ]);

        Livewire::test(ChainRelationManager::class, [
            'ownerRecord' => $nestedReply,
            'pageClass' => ViewMessage::class,
        ])
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$head, $reply, $nestedReply], inOrder: true);
    }

    public function test_administrator_can_set_a_parent_message_when_editing(): void
    {
        $this->actingAs($this->createAdministrator());

        $parent = Message::factory()->create(['subject' => 'Original question']);
        $message = Message::factory()->create();

        Livewire::test(EditMessage::class, ['record' => $message->getRouteKey()])
            ->fillForm([
                'parent_message_id' => $parent->getKey(),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($parent->getKey(), $message->fresh()->parent_message_id);
    }

    public function test_administrator_can_list_only_messages_without_a_parent(): void
    {
        $this->actingAs($this->createAdministrator());

        $message = Message::factory()->create();
        $reply = Message::factory()->create(['parent_message_id' => $message->getKey()]);

        Livewire::test(ListMessages::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$message])
            ->assertCanNotSeeTableRecords([$reply])
            ->assertTableColumnDoesNotExist('identity.name')
            ->assertTableColumnDoesNotExist('parent.subject');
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
