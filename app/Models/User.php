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

    public const ROLE_OWNER = 'owner';
    public const ROLE_EMPLOYEE = 'employee';
    public const ROLE_CUSTOMER = 'customer';

    public const STAFF_ROLES = [
        self::ROLE_EMPLOYEE,
    ];

    public const ROLE_LABELS = [
        self::ROLE_OWNER => 'Pemilik',
        self::ROLE_EMPLOYEE => 'Karyawan',
        self::ROLE_CUSTOMER => 'Pelanggan',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'role', // owner, employee, customer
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
     * Normalisasi role lama ke 3 role utama: owner, employee, customer.
     */
    public function normalizedRole(): string
    {
        return match ($this->role) {
            'owner', 'admin' => self::ROLE_OWNER,
            'employee', 'cashier', 'cook', 'delivery' => self::ROLE_EMPLOYEE,
            default => self::ROLE_CUSTOMER,
        };
    }

    /**
     * Cek apakah user adalah Pemilik (Owner).
     */
    public function isStrictOwner(): bool
    {
        return $this->normalizedRole() === self::ROLE_OWNER;
    }

    /**
     * Cek apakah user adalah Pemilik (Owner).
     */
    public function isOwner(): bool
    {
        return $this->normalizedRole() === self::ROLE_OWNER;
    }

    /**
     * Alias untuk backward-compatibility.
     */
    public function isAdmin(): bool
    {
        return $this->isOwner();
    }

    /**
     * Cek apakah user adalah Karyawan (Employee).
     */
    public function isEmployee(): bool
    {
        return $this->normalizedRole() === self::ROLE_EMPLOYEE;
    }

    /**
     * Alias backward-compatibility: Karyawan menangani tugas kasir.
     */
    public function isCashier(): bool
    {
        return $this->isEmployee();
    }

    /**
     * Cek apakah user berhak mengakses area operasional (Pemilik atau Karyawan).
     */
    public function isManager(): bool
    {
        return $this->isOwner() || $this->isEmployee();
    }

    /**
     * Cek apakah user adalah Pelanggan.
     */
    public function isCustomer(): bool
    {
        return $this->normalizedRole() === self::ROLE_CUSTOMER;
    }

    /**
     * Alias backward-compatibility: Karyawan menangani tugas dapur.
     */
    public function isCook(): bool
    {
        return $this->isEmployee();
    }

    /**
     * Alias backward-compatibility: Karyawan menangani tugas pengiriman.
     */
    public function isDelivery(): bool
    {
        return $this->isEmployee();
    }

    /**
     * Role instansi_admin telah digabung ke Pelanggan.
     */
    public function isInstansiAdmin(): bool
    {
        return false;
    }

    /**
     * Route dashboard default sesuai role pengguna.
     */
    public function dashboardRoute(): string
    {
        if ($this->isOwner()) {
            return 'admin.dashboard';
        }
        if ($this->isEmployee()) {
            return 'employee.dashboard';
        }

        return 'customer.dashboard';
    }

    public function getRoleLabelAttribute(): string
    {
        $normalized = $this->normalizedRole();
        return self::ROLE_LABELS[$normalized] ?? ucfirst($normalized);
    }

    public function getRoleBadgeAttribute(): string
    {
        return match ($this->normalizedRole()) {
            self::ROLE_OWNER => '<span class="badge bg-warning text-dark">Pemilik</span>',
            self::ROLE_EMPLOYEE => '<span class="badge bg-info text-dark">Karyawan</span>',
            default => '<span class="badge bg-light text-dark border">Pelanggan</span>',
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
