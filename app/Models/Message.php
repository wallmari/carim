<?php

namespace App\Models;

use App\MessageStatus;
use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Validation\ValidationException;

#[Fillable(['subject', 'body', 'from_address', 'identity_id', 'status', 'contact_id', 'source', 'parent_message_id'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    /**
     * @var array<string>
     */
    private const IMMUTABLE_ATTRIBUTES = ['subject', 'body', 'source'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_message_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_message_id');
    }

    public function chain(): HasMany
    {
        return Relation::noConstraints(fn (): HasMany => $this->hasMany(self::class, 'parent_message_id'))
            ->whereIn('id', $this->chainMessageIds());
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function identity(): BelongsTo
    {
        return $this->belongsTo(Identity::class);
    }

    public function topLevelMessage(): self
    {
        $root = $this;

        while ($root->parent !== null) {
            $root = $root->parent;
        }

        return $root;
    }

    public function lastMessageInChain(): self
    {
        return self::query()
            ->whereIn('id', $this->chainMessageIds())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->firstOrFail();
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
        static::saving(function (Message $message): void {
            $message->ensureParentDoesNotCreateCycle();
        });

        static::created(function (Message $message): void {
            if ($message->parent_message_id === null) {
                return;
            }

            $message->topLevelMessage()->update(['status' => MessageStatus::Responded]);
        });

        static::updating(function (Message $message): void {
            foreach (self::IMMUTABLE_ATTRIBUTES as $attribute) {
                if ($message->isDirty($attribute)) {
                    $message->{$attribute} = $message->getOriginal($attribute);
                }
            }
        });
    }

    /**
     * @return array<int, int>
     */
    private function chainMessageIds(): array
    {
        $root = $this->topLevelMessage();

        $ids = [$root->getKey()];
        $queue = $root->replies()->pluck('id')->all();

        while ($queue !== []) {
            $id = array_pop($queue);

            if (in_array($id, $ids, true)) {
                continue;
            }

            $ids[] = $id;

            foreach (self::query()->where('parent_message_id', $id)->pluck('id') as $childId) {
                $queue[] = $childId;
            }
        }

        return $ids;
    }

    private function ensureParentDoesNotCreateCycle(): void
    {
        if (blank($this->parent_message_id)) {
            return;
        }

        $ancestorId = $this->parent_message_id;
        $visited = [];

        while ($ancestorId !== null) {
            if ((int) $ancestorId === $this->getKey()) {
                throw ValidationException::withMessages([
                    'parent_message_id' => 'A message cannot be a reply to itself or one of its replies.',
                ]);
            }

            if (isset($visited[$ancestorId])) {
                return;
            }

            $visited[$ancestorId] = true;

            $ancestorId = self::query()
                ->whereKey($ancestorId)
                ->value('parent_message_id');
        }
    }
}
