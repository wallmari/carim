<?php

namespace App\Models;

use App\ImapConnectionSecurity;
use Database\Factories\ImapConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['hostname', 'port', 'security', 'username', 'password', 'last_checked_at', 'last_checked_status'])]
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
        ];
    }
}
