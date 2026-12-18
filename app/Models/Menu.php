<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'variants',
        'price',
        'image',
        'is_daily',
        'is_popular',
        'is_available',
        'is_nasi_kotak',
    ];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'price' => 'decimal:2',
            'is_daily' => 'boolean',
            'is_popular' => 'boolean',
            'is_available' => 'boolean',
            'is_nasi_kotak' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function dailyMenus(): HasMany
    {
        return $this->hasMany(DailyMenu::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function hasVariants(): bool
    {
        return !empty($this->variant_list);
    }

    /**
     * @return array<int, string>
     */
    public function getVariantListAttribute(): array
    {
        if (!is_array($this->variants)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($item) => trim((string) $item),
            $this->variants
        ), fn ($item) => $item !== ''));
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }
}

