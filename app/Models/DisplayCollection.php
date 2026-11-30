<?php

namespace App\Models;

use Database\Factories\DisplayCollectionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Display collection such as «November goods», optionally tied to a container (CAT-02, CNT-04).
 * Named DisplayCollection to avoid confusion with Eloquent's Collection class.
 */
class DisplayCollection extends Model
{
    /** @use HasFactory<DisplayCollectionFactory> */
    use HasFactory;

    protected $table = 'collections';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'container_id',
        'is_active',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Container, $this> */
    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'collection_product', 'collection_id', 'product_id')
            ->withPivot('sort_order');
    }
}
