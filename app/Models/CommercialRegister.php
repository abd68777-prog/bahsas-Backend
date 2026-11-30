<?php

namespace App\Models;

use Database\Factories\CommercialRegisterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commercial register; one register may be shared by several shops (IVF-01, IVF-02).
 */
class CommercialRegister extends Model
{
    /** @use HasFactory<CommercialRegisterFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'number',
        'label',
    ];

    /** @return HasMany<Location, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }
}
