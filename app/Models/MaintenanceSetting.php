<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MaintenanceSetting extends Model
{
    protected $table = 'maintenance_settings';

    public const CACHE_KEY = 'jurnalguru_maintenance_setting_v1';

    public const DEFAULT_TITLE = 'JurnalGuru Sedang dalam Pemeliharaan (Maintenance)';

    public const DEFAULT_MESSAGE = 'Mohon maaf atas ketidaknyamanannya. Sistem Administrasi Guru Terpadu (JurnalGuru) sedang menjalani pemeliharaan dan pembaruan layanan. Akses Guru dan Murid sementara dikunci hingga pemeliharaan selesai.';

    protected $fillable = [
        'is_enabled',
        'title',
        'message',
        'estimated_end_at',
        'activated_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'estimated_end_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::clearCache());
        static::deleted(fn () => self::clearCache());
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
        }
    }

    public static function currentRecord(): ?self
    {
        try {
            if (! Schema::hasTable('maintenance_settings')) {
                return null;
            }

            return self::query()->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{
     *   is_enabled: bool,
     *   title: string,
     *   message: string,
     *   estimated_end_at: ?Carbon,
     *   activated_at: ?Carbon
     * }
     */
    public static function resolvedState(): array
    {
        $default = [
            'is_enabled' => false,
            'title' => self::DEFAULT_TITLE,
            'message' => self::DEFAULT_MESSAGE,
            'estimated_end_at' => null,
            'activated_at' => null,
        ];

        try {
            return Cache::remember(self::CACHE_KEY, 60, function () use ($default): array {
                $record = self::currentRecord();
                if (! $record) {
                    return $default;
                }

                return [
                    'is_enabled' => (bool) $record->is_enabled,
                    'title' => trim((string) $record->title) !== '' ? trim((string) $record->title) : self::DEFAULT_TITLE,
                    'message' => trim((string) $record->message) !== '' ? trim((string) $record->message) : self::DEFAULT_MESSAGE,
                    'estimated_end_at' => $record->estimated_end_at,
                    'activated_at' => $record->activated_at,
                ];
            });
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function isActive(): bool
    {
        return (bool) (self::resolvedState()['is_enabled'] ?? false);
    }
}
