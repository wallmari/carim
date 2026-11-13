<?php

namespace App\Models;

use App\MessageStatus;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['subject', 'body', 'status', 'contact_id', 'source'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    /**
     * @var array<string>
     */
    private const IMMUTABLE_ATTRIBUTES = ['subject', 'body', 'source'];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'source' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Message $message): void {
            foreach (self::IMMUTABLE_ATTRIBUTES as $attribute) {
                if ($message->isDirty($attribute)) {
                    $message->{$attribute} = $message->getOriginal($attribute);
                }
            }
        });
    }
}
