<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ClassStudent extends Model
{
    protected $fillable = [
        'school_class_id',
        'teaching_class_id',
        'order_number',
        'nisn',
        'nis',
        'nis_nisn',
        'full_name',
        'gender',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'order_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ClassStudent $model) {
            if (empty($model->school_class_id) && ! empty($model->teaching_class_id)) {
                $tc = $model->relationLoaded('teachingClass') ? $model->teachingClass : TeachingClass::find($model->teaching_class_id);
                if ($tc && $tc->school_class_id) {
                    $model->school_class_id = $tc->school_class_id;
                }
            }

            if ($model->isDirty('nisn') || $model->isDirty('nis')) {
                $model->nisn = static::normalizeNisn($model->nisn);
                $model->nis = static::normalizeNis($model->nis);
                $model->nis_nisn = static::composeNisNisn($model->nis, $model->nisn, null);
            }
        });
    }

    /**
     * Normalisasi NISN sebagai string digit.
     * Opsional zero-pad '0' di depan untuk 9 digit berawalan 10-14 (kasus Excel menghilangkan leading zero).
     */
    public static function normalizeNisn(?string $value, bool $padNineDigit = true): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = (string) preg_replace('/\D+/', '', trim($value));
        if ($digits === '') {
            return null;
        }

        if ($padNineDigit && strlen($digits) === 9 && preg_match('/^(10|11|12|13|14)/', $digits) === 1) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    public static function normalizeNis(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim((string) preg_replace('/\s+/', '', $value));

        return $clean !== '' ? $clean : null;
    }

    public static function composeNisNisn(?string $nis, ?string $nisn, ?string $fallback = null): ?string
    {
        $cleanNis = static::normalizeNis($nis);
        $cleanNisn = static::normalizeNisn($nisn);

        if ($cleanNis !== null && $cleanNisn !== null) {
            return "{$cleanNis} / {$cleanNisn}";
        }

        if ($cleanNisn !== null) {
            return $cleanNisn;
        }

        if ($cleanNis !== null) {
            return $cleanNis;
        }

        $cleanFallback = trim((string) ($fallback ?? ''));

        return $cleanFallback !== '' ? $cleanFallback : null;
    }

    /**
     * Pecah nilai gabungan lama (mis. "2425001 / 0098120001" atau "0126701007/242507002")
     * menjadi pasangan nisn dan nis yang terpisah.
     *
     * @return array{nisn: ?string, nis: ?string}
     */
    public static function parseCombinedNisNisn(?string $raw, bool $padNineDigit = true): array
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return ['nisn' => null, 'nis' => null];
        }

        $parts = array_values(array_filter(
            array_map('trim', preg_split('/\s*[\/|]\s*/', $trimmed) ?: []),
            static fn (string $part): bool => $part !== ''
        ));

        if (count($parts) >= 2) {
            $p0Digits = (string) preg_replace('/\D+/', '', $parts[0]);
            $p1Digits = (string) preg_replace('/\D+/', '', $parts[1]);

            $p0IsNisn = strlen($p0Digits) === 10 || (strlen($p0Digits) === 9 && preg_match('/^(10|11|12|13|14)/', $p0Digits) === 1 && $p0Digits !== $p1Digits);
            $p1IsNisn = strlen($p1Digits) === 10 || (strlen($p1Digits) === 9 && preg_match('/^(10|11|12|13|14)/', $p1Digits) === 1 && $p0Digits !== $p1Digits);

            if ($p0IsNisn && ! $p1IsNisn) {
                return [
                    'nisn' => static::normalizeNisn($parts[0], $padNineDigit),
                    'nis' => static::normalizeNis($parts[1]),
                ];
            }

            if ($p1IsNisn && ! $p0IsNisn) {
                return [
                    'nisn' => static::normalizeNisn($parts[1], $padNineDigit),
                    'nis' => static::normalizeNis($parts[0]),
                ];
            }

            return [
                'nisn' => static::normalizeNisn($parts[0], $padNineDigit),
                'nis' => static::normalizeNis($parts[1]),
            ];
        }

        $single = $parts[0];
        $digits = (string) preg_replace('/\D+/', '', $single);

        if (strlen($digits) === 10 || ($padNineDigit && strlen($digits) === 9 && preg_match('/^(10|11|12|13|14)/', $digits) === 1)) {
            return [
                'nisn' => static::normalizeNisn($single, $padNineDigit),
                'nis' => null,
            ];
        }

        return [
            'nisn' => null,
            'nis' => static::normalizeNis($single),
        ];
    }

    public function teachingClass(): BelongsTo
    {
        return $this->belongsTo(TeachingClass::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function studentGrade(): HasOne
    {
        return $this->hasOne(StudentGrade::class);
    }
}
