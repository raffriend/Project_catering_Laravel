<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;





class Order extends Model
{
    use HasFactory;

    // Status constants (10 statuses)
    public const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi';
    public const STATUS_DIKONFIRMASI = 'dikonfirmasi';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SIAP = 'siap';
    public const STATUS_SEDANG_DIANTAR = 'sedang_diantar';
    public const STATUS_DISERAHKAN = 'diserahkan';
    public const STATUS_DIAMBIL_PELANGGAN = 'diambil_pelanggan';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const ALL_STATUSES = [
        self::STATUS_MENUNGGU_KONFIRMASI,
        self::STATUS_DIKONFIRMASI,
        self::STATUS_DIPROSES,
        self::STATUS_SIAP,
        self::STATUS_SEDANG_DIANTAR,
        self::STATUS_DISERAHKAN,
        self::STATUS_DIAMBIL_PELANGGAN,
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
        self::STATUS_DIBATALKAN,
    ];

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU_KONFIRMASI => 'Menunggu Konfirmasi',
        self::STATUS_DIKONFIRMASI => 'Dikonfirmasi',
        self::STATUS_DIPROSES => 'Diproses (Dimasak)',
        self::STATUS_SIAP => 'Siap',
        self::STATUS_SEDANG_DIANTAR => 'Sedang Diantar',
        self::STATUS_DISERAHKAN => 'Diserahkan',
        self::STATUS_DIAMBIL_PELANGGAN => 'Diambil Pelanggan',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DITOLAK => 'Ditolak',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
        // Legacy aliases untuk kompatibilitas data lama
        'masuk' => 'Menunggu Konfirmasi',
        'dikirim' => 'Sedang Diantar',
    ];

    // Delivery method constants
    public const DELIVERY_ANTAR = 'antar';
    public const DELIVERY_AMBIL = 'ambil';

    public const SERVICE_HOUSEHOLD = 'household';
    public const SERVICE_INSTITUTION = 'institution';
    public const SERVICE_EVENT = 'event';

    public const SERVICE_TYPES = [
        self::SERVICE_HOUSEHOLD => 'Katering Rumahan',
        self::SERVICE_EVENT => 'Katering Acara',
    ];

    public const SERVING_NASI_KOTAK = 'nasi_kotak';
    public const SERVING_PRASMANAN = 'prasmanan';
    public const SERVING_TANPA_PRASMANAN = 'tanpa_prasmanan';

    public const SERVING_TYPES = [
        self::SERVING_NASI_KOTAK => 'Nasi Kotak',
        self::SERVING_PRASMANAN => 'Prasmanan',
        self::SERVING_TANPA_PRASMANAN => 'Tanpa Prasmanan',
    ];

    protected $fillable = [
        'order_number',
        'customer_id',
        'user_id',
        'order_type',
        'serving_type',
        'lauk_count',
        'include_drink',
        'catering_service_type',
        'customer_name',
        'institution_name',
        'pic_name',
        'customer_phone',
        'delivery_address',
        'delivery_date',
        'delivery_time',
        'subscription_period',
        'schedule_info',
        'event_type',
        'subtotal',
        'discount_amount',
        'total_amount',
        'cash_received',
        'change_amount',
        'status',
        'payment_status',
        'notes',
        'promotion_id',
        'bonus_info',
        'metode_penyerahan',
        'cancellation_status',
        'cancellation_reason',
        'cancellation_requested_at',
        'cancellation_reviewed_by',
        'cancellation_reviewed_at',
        'cancellation_review_note',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'lauk_count' => 'integer',
            'include_drink' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'cancellation_requested_at' => 'datetime',
            'cancellation_reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (empty($order->order_number)) {
                $order->order_number = static::generateUniqueOrderNumber();
            }
        });

        static::updating(function (Order $order): void {
            $originalOrderNumber = $order->getOriginal('order_number');
            if (!empty($originalOrderNumber) && $order->isDirty('order_number')) {
                $order->order_number = $originalOrderNumber;
            }
        });
    }

    /**
     * Generate a unique server-side order number in format KA-YYYYMMDD-XXXXXX.
     */
    public static function generateUniqueOrderNumber(?DateTimeInterface $date = null, int $offset = 0): string
    {
        $jakartaDate = $date
            ? Carbon::instance($date)->timezone('Asia/Jakarta')
            : Carbon::now('Asia/Jakarta');

        $prefix = 'KA-' . $jakartaDate->format('Ymd') . '-';

        $latestToday = static::where('order_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('order_number');

        $nextSeq = 1;
        if ($latestToday && preg_match('/^' . preg_quote($prefix, '/') . '(\d+)$/', $latestToday, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        } else {
            $nextSeq = static::where('order_number', 'like', $prefix . '%')->count() + 1;
        }

        $nextSeq += max(0, $offset);

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $candidate = $prefix . str_pad((string) ($nextSeq + $attempt), 6, '0', STR_PAD_LEFT);
            if (!static::where('order_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        // Fallback with random 6-character alphanumeric suffix if sequence space is saturated
        do {
            $candidate = $prefix . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (static::where('order_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Validate order number format (supports KA-YYYYMMDD-XXXXXX and legacy ORD-* formats).
     */
    public static function isValidOrderNumberFormat(string $orderNumber): bool
    {
        $normalized = strtoupper(trim($orderNumber));

        return (bool) preg_match('/^[A-Z]{2,5}-[A-Z0-9\-]{4,35}$/', $normalized);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function cancellationReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancellation_reviewed_by');
    }

    public function canRequestCancellation(): bool
    {
        return self::normalizeStatus($this->status) === self::STATUS_MENUNGGU_KONFIRMASI
            && $this->cancellation_status !== 'pending';
    }

    public function getDeliveryAddressDisplayAttribute(): string
    {
        if ($this->delivery_address) {
            return $this->delivery_address;
        }

        return ($this->metode_penyerahan === self::DELIVERY_AMBIL)
            ? 'Ambil Sendiri di CV. Kedai Agung'
            : '-';
    }

    public function getCancellationStatusBadgeAttribute(): string
    {
        return match ($this->cancellation_status) {
            'pending' => '<span class="badge bg-warning text-dark">Menunggu Persetujuan Batal</span>',
            'approved' => '<span class="badge bg-danger">Pembatalan Disetujui</span>',
            'rejected' => '<span class="badge bg-secondary">Pengajuan Batal Ditolak</span>',
            default => '',
        };
    }

    public function isAmpera(): bool
    {
        return $this->order_type === 'ampera';
    }

    public function isCatering(): bool
    {
        return str_starts_with($this->order_type, 'catering');
    }

    /**
     * Total nominal pembayaran yang telah diterima / terverifikasi
     */
    public function totalPaid(): float
    {
        return (float) $this->payments()->where('status', 'diterima')->sum('amount');
    }

    /**
     * Sisa tagihan / pembayaran yang belum lunas
     */
    public function remainingPayment(): float
    {
        $remaining = (float) $this->total_amount - $this->totalPaid();
        return max(0, $remaining);
    }

    public function getFormattedRemainingAttribute(): string
    {
        return 'Rp ' . number_format($this->remainingPayment(), 0, ',', '.');
    }

    public static function normalizeStatus(?string $status): string
    {
        return match ($status) {
            null, '', 'masuk' => self::STATUS_MENUNGGU_KONFIRMASI,
            'dikirim' => self::STATUS_SEDANG_DIANTAR,
            default => $status,
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function getStatusBadgeAttribute(): string
    {
        return match (self::normalizeStatus($this->status)) {
            self::STATUS_MENUNGGU_KONFIRMASI => '<span class="badge bg-secondary">Menunggu Konfirmasi</span>',
            self::STATUS_DIKONFIRMASI => '<span class="badge bg-info text-dark">Dikonfirmasi</span>',
            self::STATUS_DIPROSES => '<span class="badge bg-primary">Diproses</span>',
            self::STATUS_SIAP => '<span class="badge bg-success">Siap</span>',
            self::STATUS_SEDANG_DIANTAR => '<span class="badge bg-warning text-dark">Sedang Diantar</span>',
            self::STATUS_DISERAHKAN => '<span class="badge bg-success">Diserahkan</span>',
            self::STATUS_DIAMBIL_PELANGGAN => '<span class="badge bg-success">Diambil Pelanggan</span>',
            self::STATUS_SELESAI => '<span class="badge bg-success">Selesai</span>',
            self::STATUS_DITOLAK => '<span class="badge bg-danger">Ditolak</span>',
            self::STATUS_DIBATALKAN => '<span class="badge bg-danger">Dibatalkan</span>',
            default => '<span class="badge bg-secondary">' . e($this->status) . '</span>',
        };
    }

    public function getPaymentStatusBadgeAttribute(): string
    {
        return match($this->payment_status) {
            'belum_bayar' => '<span class="badge bg-danger">Belum Bayar</span>',
            'dp' => '<span class="badge bg-warning text-dark">DP</span>',
            'lunas' => '<span class="badge bg-success">Lunas</span>',
            default => '<span class="badge bg-secondary">' . e($this->payment_status) . '</span>',
        };
    }

    public function getOrderTypeBadgeAttribute(): string
    {
        return match($this->order_type) {
            'ampera' => '<span class="badge bg-dark"><i class="fa fa-cash-register me-1"></i>Ampera</span>',
            'catering_paket' => '<span class="badge bg-primary"><i class="fa fa-box me-1"></i>Katering Paket</span>',
            'catering_custom' => '<span class="badge bg-info text-dark"><i class="fa fa-utensils me-1"></i>Katering Custom</span>',
            default => '<span class="badge bg-secondary">' . e($this->order_type) . '</span>',
        };
    }

    public function getServiceTypeLabelAttribute(): string
    {
        if ($this->catering_service_type === self::SERVICE_INSTITUTION) {
            return 'Katering Instansi';
        }

        return self::SERVICE_TYPES[$this->catering_service_type] ?? '-';
    }

    public function getServiceTypeBadgeAttribute(): string
    {
        return match($this->catering_service_type) {
            self::SERVICE_HOUSEHOLD => '<span class="badge bg-success"><i class="fa fa-home me-1"></i>Katering Rumahan</span>',
            self::SERVICE_INSTITUTION => '<span class="badge bg-warning text-dark"><i class="fa fa-building me-1"></i>Instansi (Lama)</span>',
            self::SERVICE_EVENT => '<span class="badge bg-purple text-white" style="background-color:#6f42c1;"><i class="fa fa-calendar-check me-1"></i>Katering Acara</span>',
            default => '<span class="badge bg-secondary">Umum</span>',
        };
    }

    public function getServingTypeLabelAttribute(): string
    {
        return self::SERVING_TYPES[$this->serving_type] ?? '-';
    }

    public function getServingTypeBadgeAttribute(): string
    {
        if (!$this->serving_type) {
            return '';
        }

        $laukText = $this->lauk_count ? " ({$this->lauk_count} Lauk)" : '';
        $drinkText = $this->include_drink ? ' + Minum' : '';

        return match ($this->serving_type) {
            self::SERVING_NASI_KOTAK => '<span class="badge bg-primary"><i class="fa fa-box me-1"></i>Nasi Kotak</span>',
            self::SERVING_PRASMANAN => '<span class="badge bg-warning text-dark"><i class="fa fa-concierge-bell me-1"></i>Prasmanan' . $laukText . $drinkText . '</span>',
            self::SERVING_TANPA_PRASMANAN => '<span class="badge bg-info text-dark"><i class="fa fa-utensils me-1"></i>Tanpa Prasmanan' . $laukText . '</span>',
            default => '<span class="badge bg-secondary">' . e($this->serving_type) . '</span>',
        };
    }

    // Relation to status history records
    public function statusHistories(): HasMany
    {
        $orderColumn = Schema::connection($this->getConnectionName())
            ->hasColumn('order_status_histories', 'changed_at')
            ? 'changed_at'
            : 'created_at';

        return $this->hasMany(OrderStatusHistory::class)
            ->orderBy($orderColumn, 'desc')
            ->orderBy('id', 'desc');
    }

    // Delivery method badge accessor
    public function getDeliveryMethodBadgeAttribute(): string
    {
        $method = $this->metode_penyerahan ?: self::DELIVERY_ANTAR;

        return match($method) {
            self::DELIVERY_ANTAR => '<span class="badge bg-primary">Antar</span>',
            self::DELIVERY_AMBIL => '<span class="badge bg-success">Ambil</span>',
            default => '<span class="badge bg-secondary">' . e($method) . '</span>',
        };
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp ' . number_format($this->total_amount, 0, ',', '.');
    }
}
