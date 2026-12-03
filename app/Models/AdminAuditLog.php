<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminAuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'admin_id',
        'action',
        'target_type',
        'target_id',
        'target_label',
        'details',
        'ip_address',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Get the admin user who performed the action.
     *
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Human-readable Indonesian label for the action key.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'category.created' => 'Tambah Kategori',
            'category.updated' => 'Edit Kategori',
            'category.toggled' => 'Ubah Status Kategori',
            'category.deleted' => 'Hapus Kategori',
            'user.created' => 'Tambah User',
            'user.updated' => 'Edit User',
            'user.toggled' => 'Ubah Status User',
            'user.deleted' => 'Hapus User',
            'profile.updated' => 'Ubah Profil Admin',
            'profile.password_updated' => 'Ganti Password Admin',
            default => $this->action,
        };
    }
}
