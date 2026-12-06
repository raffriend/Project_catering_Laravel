<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class OrderStatusHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'previous_status',
        'new_status',
        'changed_by',
        'note',
        'notes',
        'changed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function getNoteDisplayAttribute(): ?string
    {
        return $this->attributes['note'] ?? $this->attributes['notes'] ?? null;
    }

    public function getChangedAtDisplayAttribute()
    {
        return $this->changed_at ?? $this->created_at;
    }

    /**
     * Record a status transition compatibly across both MySQL (notes/created_at)
     * and migration-generated SQLite (note/changed_at) schemas.
     */
    public static function recordForOrder(
        Order $order,
        ?string $previousStatus,
        string $newStatus,
        ?int $changedBy,
        ?string $note = null
    ): self {
        $columns = Schema::connection($order->getConnectionName())
            ->getColumnListing('order_status_histories');

        $payload = [
            'order_id' => $order->id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy,
        ];

        if (in_array('note', $columns, true)) {
            $payload['note'] = $note;
        }
        if (in_array('notes', $columns, true)) {
            $payload['notes'] = $note;
        }
        if (in_array('changed_at', $columns, true)) {
            $payload['changed_at'] = now();
        }
        if (in_array('created_at', $columns, true)) {
            $payload['created_at'] = now();
        }

        return self::create($payload);
    }
}
