<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPlan extends Model
{
    public const STATUSES = [
        'ide' => ['label' => 'Ide', 'class' => 'bg-stone-100 text-stone-600', 'dot' => '#a8a29e'],
        'draf' => ['label' => 'Draf', 'class' => 'bg-sky-50 text-sky-700', 'dot' => '#0284c7'],
        'siap' => ['label' => 'Siap Tayang', 'class' => 'bg-amber-50 text-amber-800', 'dot' => '#f3a712'],
        'tayang' => ['label' => 'Sudah Tayang', 'class' => 'bg-emerald-50 text-emerald-700', 'dot' => '#059669'],
        'batal' => ['label' => 'Batal', 'class' => 'bg-red-50 text-red-700', 'dot' => '#dc2626'],
    ];

    protected $fillable = [
        'instagram_account_id',
        'category_id',
        'title',
        'format',
        'status',
        'brief',
        'caption',
        'hashtags',
        'pic',
        'notes',
        'scheduled_for',
    ];

    protected function casts(): array
    {
        return [
            'hashtags' => 'array',
            'scheduled_for' => 'datetime',
        ];
    }

    public function instagramAccount(): BelongsTo
    {
        return $this->belongsTo(InstagramAccount::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]['label'] ?? $this->status;
    }

    /** Sudah lewat tanggal publish tapi belum tayang. */
    public function isOverdue(): bool
    {
        return $this->scheduled_for !== null
            && ! in_array($this->status, ['tayang', 'batal'], true)
            && $this->scheduled_for->isPast();
    }
}
