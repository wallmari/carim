<?php

namespace App\Filament\Resources\Messages\Pages;

use App\Filament\Resources\Messages\MessageResource;
use App\Filament\Resources\Messages\Schemas\MessageSourceSection;
use App\MessageStatus;
use App\Models\Identity;
use App\Models\Message;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ViewMessage extends ViewRecord
{
    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')
                ->label('Reply')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('primary')
                ->modalHeading('Reply to message')
                ->modalSubmitActionLabel('Send')
                ->form([
                    Select::make('identity_id')
                        ->label('Identity')
                        ->options(Identity::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, mixed $state): void {
                            $set('from_address', Identity::query()->whereKey($state)->value('email'));
                        }),
                    TextInput::make('from_address')
                        ->label('From address')
                        ->email()
                        ->maxLength(255)
                        ->required(),
                    TextInput::make('subject')
                        ->maxLength(255)
                        ->required()
                        ->default(fn (): string => 'Re: '.$this->getRecord()->subject),
                    Textarea::make('body')
                        ->rows(8)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $lastMessage = $this->getRecord()->lastMessageInChain();

                    $reply = Message::query()->create([
                        'subject' => $data['subject'],
                        'body' => $data['body'],
                        'from_address' => $data['from_address'],
                        'identity_id' => $data['identity_id'],
                        'status' => MessageStatus::New,
                        'contact_id' => $lastMessage->contact_id,
                        'source' => [
                            'source' => 'reply',
                            'created_by' => auth()->id(),
                            'reply_to' => $lastMessage->getKey(),
                        ],
                        'parent_message_id' => $lastMessage->getKey(),
                    ]);

                    Notification::make()
                        ->title('Reply sent')
                        ->success()
                        ->send();

                    return redirect($this->getResource()::getUrl('view', ['record' => $reply]));
                }),
            EditAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $components = $this->hasCombinedRelationManagerTabsWithContent()
            ? [$this->getRelationManagersContentComponent()]
            : [
                $this->hasInfolist()
                    ? $this->getInfolistContentComponent()
                    : $this->getFormContentComponent(),
                $this->getRelationManagersContentComponent(),
            ];

        $components[] = MessageSourceSection::make()
            ->model($this->getRecord());

        return $schema->components($components);
    }
}
