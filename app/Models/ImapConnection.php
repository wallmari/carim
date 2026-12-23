<?php

namespace App\Models;

use App\ImapConnectionSecurity;
use Database\Factories\ImapConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['hostname', 'port', 'security', 'username', 'password', 'last_checked_at', 'last_checked_status', 'last_run_failed'])]
#[Hidden(['password'])]
class ImapConnection extends Model
{
    /** @use HasFactory<ImapConnectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'security' => ImapConnectionSecurity::class,
            'password' => 'encrypted',
            'last_checked_at' => 'datetime',
            'last_run_failed' => 'boolean',
        ];
    }

    public function errorLogs(): HasMany
    {
        return $this->hasMany(ImapErrorLog::class);
    }

    public function unacknowledgedErrorLogs(): HasMany
    {
        return $this->hasMany(ImapErrorLog::class)->where('acknowledged', false);
    }

    public function hasUnacknowledgedErrors(): bool
    {
        return $this->unacknowledgedErrorLogs()->exists();
    }
}
