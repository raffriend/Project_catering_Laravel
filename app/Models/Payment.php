<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_WAITING_PAYMENT = 'menunggu_pembayaran';
    public const STATUS_WAITING_VERIFICATION = 'menunggu_konfirmasi';
    public const STATUS_VERIFIED = 'diterima';
    public const STATUS_REJECTED = 'ditolak';

    protected $fillable = [
        'order_id',
        'payment_number',
        'amount',
        'payment_method',
        'qris_setting_id',
        'qris_image_snapshot',
        'payment_type',
        'proof_image',
        'status',
        'payment_date',
        'verified_by',
        'verified_at',
        'notes',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function qrisSetting(): BelongsTo
    {
        return $this->belongsTo(QrisSetting::class, 'qris_setting_id');
    }

    public function getProofUrlAttribute(): ?string
    {
        if (!$this->proof_image) {
            return null;
        }

        if (str_starts_with($this->proof_image, 'uploads/')) {
            return asset($this->proof_image);
        }

        return route('payment.proof', $this->id);
    }

    public function getQrisUrlAttribute(): ?string
    {
        if ($this->qris_setting_id && $this->qrisSetting) {
            return $this->qrisSetting->image_url;
        }

        if ($this->qris_image_snapshot && Storage::disk('public')->exists($this->qris_image_snapshot)) {
            return route('payment.qris-snapshot', $this->id);
        }

        return null;
    }

    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING_PAYMENT => 'Menunggu Pembayaran',
            self::STATUS_WAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            self::STATUS_WAITING_PAYMENT => '<span class="badge bg-secondary">Menunggu Pembayaran</span>',
            self::STATUS_WAITING_VERIFICATION => '<span class="badge bg-warning text-dark">Menunggu Verifikasi</span>',
            self::STATUS_VERIFIED => '<span class="badge bg-success">Terverifikasi</span>',
            self::STATUS_REJECTED => '<span class="badge bg-danger">Ditolak</span>',
            default => '<span class="badge bg-secondary">' . e($this->status) . '</span>',
        };
    }
}

