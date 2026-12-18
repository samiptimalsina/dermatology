<?php

namespace App\Models;

use Database\Factories\UrlRedirectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class UrlRedirect extends Model
{
    /** @use HasFactory<UrlRedirectFactory> */
    use HasFactory;

    public const CACHE_KEY = 'url_redirects.active';

    public const STATUS_CODES = [
        301 => '301 – Permanent',
        302 => '302 – Temporary',
    ];

    protected $fillable = [
        'from_path',
        'to_url',
        'status_code',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
            'hits' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Normalize a path or full URL into a lowercase path with a leading slash and no trailing slash.
     */
    public static function normalizePath(string $value): string
    {
        $path = parse_url(trim($value), PHP_URL_PATH) ?? '';
        $path = '/'.trim(rawurldecode($path), '/');

        return mb_strtolower($path);
    }

    /**
     * Active redirects keyed by their normalized source path.
     *
     * @return array<string, array{id: int, to_url: string, status_code: int}>
     */
    public static function activeMap(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => self::query()
            ->where('is_active', true)
            ->get(['id', 'from_path', 'to_url', 'status_code'])
            ->mapWithKeys(fn (UrlRedirect $redirect): array => [
                $redirect->from_path => [
                    'id' => $redirect->id,
                    'to_url' => $redirect->to_url,
                    'status_code' => $redirect->status_code,
                ],
            ])
            ->all());
    }
}
