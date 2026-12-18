<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    public const ACTION_LABELS = [
        'auth.login' => 'Login Berhasil',
        'auth.logout' => 'Logout',
        'auth.login_failed' => 'Login Gagal',
        'auth.login_blocked' => 'Login Diblokir (Nonaktif)',
        'staff.created' => 'Tambah Akun Staf',
        'staff.updated' => 'Ubah Data Staf',
        'staff.role_changed' => 'Ubah Role Staf',
        'staff.activated' => 'Aktivasi Akun Staf',
        'staff.deactivated' => 'Nonaktifkan Akun Staf',
        'staff.password_reset' => 'Reset Password Staf',
        'order.created' => 'Pesanan Baru',
        'order.status_changed' => 'Ubah Status Pesanan',
        'order.cancellation_requested' => 'Ajukan Pembatalan',
        'order.cancellation_approved' => 'Setujui Pembatalan',
        'order.cancellation_rejected' => 'Tolak Pembatalan',
        'payment.verified' => 'Verifikasi Pembayaran',
        'qris.updated' => 'Perbarui Pengaturan QRIS',
        'qris.toggled' => 'Ubah Status QRIS',
    ];

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function getActorDisplayNameAttribute(): string
    {
        if ($this->user) {
            return $this->user->name;
        }

        if ($this->user_name) {
            return $this->user_name . ' (Akun Dihapus)';
        }

        return 'Sistem / Tamu';
    }

    public function getRoleLabelAttribute(): string
    {
        if (!$this->user_role) {
            return '-';
        }

        return User::ROLE_LABELS[$this->user_role] ?? ucfirst($this->user_role);
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    public function getActionBadgeAttribute(): string
    {
        $badgeClass = match ($this->action) {
            'auth.login', 'staff.activated', 'order.created' => 'bg-success',
            'auth.logout' => 'bg-secondary',
            'auth.login_failed', 'auth.login_blocked', 'staff.deactivated', 'order.cancellation_approved' => 'bg-danger',
            'staff.created', 'order.status_changed', 'payment.verified' => 'bg-primary',
            'staff.updated', 'staff.role_changed', 'staff.password_reset', 'order.cancellation_requested' => 'bg-warning text-dark',
            'order.cancellation_rejected' => 'bg-info text-dark',
            default => 'bg-dark',
        };

        return '<span class="badge ' . $badgeClass . '">' . e($this->action_label) . '</span>';
    }

    public function getSubjectDisplayAttribute(): string
    {
        if (!$this->subject_type) {
            return '-';
        }

        $shortType = class_basename($this->subject_type);

        return $this->subject_id ? "{$shortType} #{$this->subject_id}" : $shortType;
    }
}
