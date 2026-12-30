<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FeedbackReport extends Model
{
    protected $table = 'feedback_reports';

    public const CATEGORY_BUG = 'bug';

    public const CATEGORY_SUGGESTION = 'suggestion';

    public const CATEGORY_OTHER = 'other';

    public const PRIORITY_LOW = 'low';

    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITY_URGENT = 'urgent';

    public const STATUS_NEW = 'new';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'ticket_code',
        'user_id',
        'category',
        'priority',
        'module_area',
        'title',
        'description',
        'screenshot_path',
        'status',
        'admin_reply',
        'replied_by',
        'replied_at',
        'telegram_sent_at',
        'telegram_error',
    ];

    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
            'telegram_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public static function generateTicketCode(string $prefix = 'JG'): string
    {
        $datePart = Carbon::now('Asia/Jakarta')->format('Ymd');
        $base = strtoupper($prefix) . '-' . $datePart . '-';

        $latest = self::query()
            ->where('ticket_code', 'like', $base . '%')
            ->orderByDesc('id')
            ->value('ticket_code');

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/-(\d{3,})$/', $latest, $m) === 1) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        $candidate = $base . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
        while (self::query()->where('ticket_code', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $base . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
        }

        return Str::limit($candidate, 32, '');
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_BUG => 'Laporan Bug / Error',
            self::CATEGORY_SUGGESTION => 'Saran Fitur Baru',
            self::CATEGORY_OTHER => 'Kendala Akses / Lainnya',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function priorityOptions(): array
    {
        return [
            self::PRIORITY_LOW => 'Rendah',
            self::PRIORITY_NORMAL => 'Normal',
            self::PRIORITY_URGENT => 'Mendesak',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_NEW => 'Baru',
            self::STATUS_IN_PROGRESS => 'Diproses',
            self::STATUS_RESOLVED => 'Selesai',
            self::STATUS_REJECTED => 'Ditolak',
        ];
    }

    /**
     * @return list<string>
     */
    public static function moduleAreaOptions(): array
    {
        return [
            'Dashboard & Jadwal Mengajar',
            'Jurnal Harian KBM',
            'Absensi Peserta Didik',
            'Buku Nilai & Export PDF/Excel',
            'Portal Lihat Nilai Murid',
            'Modul Ajar (Perangkat Ajar)',
            'Login & Integrasi SSO',
            'Tampilan HP / PWA',
            'Lainnya',
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::categoryOptions()[$this->category] ?? 'Lainnya';
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::priorityOptions()[$this->priority] ?? 'Normal';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? 'Baru';
    }
}
