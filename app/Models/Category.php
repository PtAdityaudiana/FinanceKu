<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * Curated SVG icon keys supported by the category-icon component.
     *
     * @var array<string, string>
     */
    public const array AVAILABLE_ICONS = [
        'utensils' => 'Makan & Minum',
        'car' => 'Transportasi',
        'shopping-bag' => 'Belanja',
        'receipt' => 'Tagihan',
        'home' => 'Rumah & Sewa',
        'heart' => 'Kesehatan',
        'academic-cap' => 'Pendidikan',
        'film' => 'Hiburan',
        'device-phone-mobile' => 'Pulsa & Internet',
        'sparkles' => 'Perawatan & Gaya Hidup',
        'credit-card' => 'Cicilan & Kartu',
        'banknotes' => 'Gaji & Tunai',
        'gift' => 'Bonus & Hadiah',
        'briefcase' => 'Freelance & Bisnis',
        'chart-bar' => 'Investasi',
        'building-library' => 'Tabungan & Bank',
        'plus-circle' => 'Pemasukan Lain',
        'ellipsis-horizontal' => 'Pengeluaran Lain',
        'tag' => 'Umum',
    ];

    /**
     * Curated Tailwind chip color classes for consistent Light & Dark Mode rendering.
     *
     * @var array<string, string>
     */
    public const array AVAILABLE_COLORS = [
        'bg-orange-100 text-orange-600' => 'Oranye',
        'bg-sky-100 text-sky-600' => 'Biru Langit',
        'bg-pink-100 text-pink-600' => 'Pink',
        'bg-rose-100 text-rose-600' => 'Merah Muda',
        'bg-emerald-100 text-emerald-600' => 'Hijau Emerald',
        'bg-amber-100 text-amber-600' => 'Kuning Amber',
        'bg-indigo-100 text-indigo-600' => 'Indigo',
        'bg-teal-100 text-teal-600' => 'Teal',
        'bg-violet-100 text-violet-600' => 'Ungu Violet',
        'bg-cyan-100 text-cyan-600' => 'Cyan',
        'bg-lime-100 text-lime-600' => 'Lime',
        'bg-slate-100 text-slate-600' => 'Abu-abu Slate',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'icon',
        'color',
        'is_active',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Scope only active categories in configured display order.
     *
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope categories ordered by sort_order then id.
     *
     * @param  Builder<Category>  $query
     * @return Builder<Category>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get the transactions for this category.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
