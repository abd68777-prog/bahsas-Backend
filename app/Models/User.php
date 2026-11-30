<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Every account in the system (seven roles). Authentication is handled by
 * Clerk; role and location come from this table only (USR-09).
 *
 * Not Notifiable: the `notifications` table is the NTF table from the schema,
 * not Laravel's database-notification table.
 */
class User extends Authenticatable
{
    protected function casts(): array
    {
        return [
            'last_sync_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
}
