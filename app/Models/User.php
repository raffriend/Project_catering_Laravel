<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STAFF_ROLES = [
        'admin',
        'cashier',
        'cook',
        'delivery',
        'instansi_admin',
    ];

    public const ROLE_LABELS = [
        'owner' => 'Owner / Pemilik',
        'admin' => 'Admin',
        'cashier' => 'Kasir / Administrasi',
        'cook' => 'Dapur / Cook',
        'delivery' => 'Pengiriman / Delivery',
        'instansi_admin' => 'Admin Instansi',
        'customer' => 'Pelanggan',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'role', // owner, admin, cashier, cook, delivery, instansi_admin, customer
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Cek apakah akun pengguna aktif.
     */
    public function isActive(): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    /**
     * Cek apakah user adalah Pemilik (Owner) secara ketat (role === 'owner').
     */
    public function isStrictOwner(): bool
    {
        return $this->role === 'owner';
    }

    /**
     * Cek apakah user adalah Pemilik (Owner / Super Admin)
     */
    public function isOwner(): bool
    {
        return in_array($this->role, ['owner', 'admin']);
    }

    /**
     * Alias untuk backward-compatibility
     */
    public function isAdmin(): bool
    {
        return $this->isOwner();
    }

    /**
     * Cek apakah user adalah Kasir / Karyawan Kasir
     */
    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    /**
     * Cek apakah user berhak mengakses Halaman Manager (Pemilik atau Kasir)
     */
    public function isManager(): bool
    {
        return in_array($this->role, ['owner', 'admin', 'cashier']);
    }

    /**
     * Cek apakah user adalah Pelanggan
     */
    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    /**
     * Cek apakah user adalah Karyawan Memasak (Cook)
     */
    public function isCook(): bool
    {
        return $this->role === 'cook';
    }

    /**
     * Cek apakah user adalah Karyawan Pengiriman (Delivery)
     */
    public function isDelivery(): bool
    {
        return $this->role === 'delivery';
    }

    /**
     * Cek apakah user adalah Admin Instansi
     */
    public function isInstansiAdmin(): bool
    {
        return $this->role === 'instansi_admin';
    }

    /**
     * Route dashboard default sesuai role pengguna
     */
    public function dashboardRoute(): string
    {
        if ($this->isManager()) {
            return 'admin.dashboard';
        }
        if ($this->isCook()) {
            return 'cook.dashboard';
        }
        if ($this->isDelivery()) {
            return 'delivery.dashboard';
        }
        if ($this->isInstansiAdmin()) {
            return 'instansi.dashboard';
        }

        return 'customer.dashboard';
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }

    public function getRoleBadgeAttribute(): string
    {
        return match ($this->role) {
            'owner' => '<span class="badge bg-warning text-dark">Owner / Pemilik</span>',
            'admin' => '<span class="badge bg-dark">Admin</span>',
            'cashier' => '<span class="badge bg-info text-dark">Kasir / Administrasi</span>',
            'cook' => '<span class="badge bg-primary">Dapur / Cook</span>',
            'delivery' => '<span class="badge bg-success">Pengiriman / Delivery</span>',
            'instansi_admin' => '<span class="badge bg-secondary">Admin Instansi</span>',
            default => '<span class="badge bg-light text-dark border">' . e($this->role_label) . '</span>',
        };
    }

    public function getAccountStatusBadgeAttribute(): string
    {
        return $this->isActive()
            ? '<span class="badge bg-success">Aktif</span>'
            : '<span class="badge bg-danger">Nonaktif</span>';
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
