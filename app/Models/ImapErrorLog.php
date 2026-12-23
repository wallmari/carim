<?php

namespace App\Models;

use Database\Factories\ImapErrorLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['imap_connection_id', 'occurred_at', 'type', 'error_message', 'error_details', 'acknowledged'])]
class ImapErrorLog extends Model
{
    /** @use HasFactory<ImapErrorLogFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'acknowledged' => 'boolean',
        ];
    }

    public function imapConnection(): BelongsTo
    {
        return $this->belongsTo(ImapConnection::class);
    }
}
