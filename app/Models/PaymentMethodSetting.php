<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMethodSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'method_key',
        'label',
        'is_active',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function isCashEnabled(): bool
    {
        $setting = static::where('method_key', 'cash')->first();

        return $setting ? (bool) $setting->is_active : true;
    }
}
