<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Link extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'original_url',
        'short_code',
        'clicks',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'clicks' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Link $link) {
            if (empty($link->short_code)) {
                $link->short_code = static::generateUniqueShortCode();
            }
        });
    }

    public static function generateUniqueShortCode(int $length = 7): string
    {
        do {
            $code = Str::random($length);
        } while (static::where('short_code', $code)->exists());

        return $code;
    }
}
