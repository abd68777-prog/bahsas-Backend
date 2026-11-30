<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Every account in the system (seven roles). Authentication is handled by
 * Clerk; role and location come from this table only (USR-09).
 *
 * Not Notifiable: the `notifications` table is the NTF table from the schema,
 * not Laravel's database-notification table. No SoftDeletes: `deleted_at` records
 * when a customer deleted their account, together with `status = deleted` (USR-07).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'clerk_user_id',
        'name',
        'email',
        'phone',
        'role',
        'location_id',
        'status',
        'last_sync_at',
        'created_by',
        'deleted_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'status' => UserStatus::class,
            'last_sync_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasOne<Customer, $this> */
    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    /** @return HasMany<DeviceToken, $this> */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /** @return HasMany<Notification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /** @return HasMany<Order, $this> */
    public function salesRepOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'sales_rep_id');
    }

    /** @return HasMany<Order, $this> */
    public function customerOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_user_id');
    }

    /** @return BelongsToMany<Product, $this> */
    public function favoriteProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'favorites', 'user_id', 'product_id')
            ->withTimestamps(updatedAt: false);
    }
}
