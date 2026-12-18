<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CateringPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'package_type',
        'slug',
        'description',
        'price_per_package',
        'min_order',
        'image',
        'includes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_per_package' => 'decimal:2',
            'min_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isPrasmanan(): bool
    {
        return $this->package_type === 'prasmanan' || $this->min_order >= 100;
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->price_per_package, 0, ',', '.');
    }
}

