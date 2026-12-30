<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class TelegramSetting extends Model
{
    protected $table = 'telegram_settings';

    protected $fillable = [
        'is_enabled',
        'bot_token',
        'chat_id',
        'thread_id',
        'notify_on_bug',
        'notify_on_suggestion',
        'notify_on_maintenance',
        'updated_by',
    ];

    protected $hidden = [
        'bot_token',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'bot_token' => 'encrypted',
            'notify_on_bug' => 'boolean',
            'notify_on_suggestion' => 'boolean',
            'notify_on_maintenance' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function currentRecord(): ?self
    {
        try {
            if (! Schema::hasTable('telegram_settings')) {
                return null;
            }

            return self::query()->first();
        } catch (\Throwable) {
            return null;
        }
    }

    public function safeDecryptedBotToken(): string
    {
        $raw = $this->getRawOriginal('bot_token');
        if (! is_string($raw) || trim($raw) === '') {
            return '';
        }

        try {
            return trim((string) Crypt::decryptString($raw));
        } catch (\Throwable) {
            try {
                return trim((string) Crypt::decrypt($raw));
            } catch (\Throwable) {
                return '';
            }
        }
    }

    /**
     * @return array{
     *   enabled: bool,
     *   ready: bool,
     *   bot_token: string,
     *   token_source: string,
     *   masked_token: string,
     *   chat_id: string,
     *   thread_id: string,
     *   notify_on_bug: bool,
     *   notify_on_suggestion: bool,
     *   notify_on_maintenance: bool,
     *   timeout_seconds: int,
     *   verify_ssl: bool
     * }
     */
    public static function resolvedConfig(): array
    {
        $record = self::currentRecord();
        $envToken = trim((string) config('telegram.bot_token', ''));
        $envChatId = trim((string) config('telegram.chat_id', ''));
        $envThreadId = trim((string) config('telegram.thread_id', ''));

        if ($record) {
            $dbToken = $record->safeDecryptedBotToken();
            $token = $dbToken !== '' ? $dbToken : $envToken;
            $source = $dbToken !== '' ? 'database' : ($envToken !== '' ? 'env' : 'none');

            $enabled = (bool) $record->is_enabled;
            $chatId = trim((string) ($record->chat_id ?: $envChatId));
            $threadId = trim((string) ($record->thread_id ?: $envThreadId));
            $notifyBug = (bool) $record->notify_on_bug;
            $notifySuggestion = (bool) $record->notify_on_suggestion;
            $notifyMaintenance = (bool) $record->notify_on_maintenance;
        } else {
            $token = $envToken;
            $source = $envToken !== '' ? 'env' : 'none';
            $enabled = (bool) config('telegram.enabled', false);
            $chatId = $envChatId;
            $threadId = $envThreadId;
            $notifyBug = true;
            $notifySuggestion = true;
            $notifyMaintenance = true;
        }

        return [
            'enabled' => $enabled,
            'ready' => $enabled && $token !== '' && $chatId !== '',
            'bot_token' => $token,
            'token_source' => $source,
            'masked_token' => self::maskToken($token),
            'chat_id' => $chatId,
            'thread_id' => $threadId,
            'notify_on_bug' => $notifyBug,
            'notify_on_suggestion' => $notifySuggestion,
            'notify_on_maintenance' => $notifyMaintenance,
            'timeout_seconds' => max(5, min(60, (int) config('telegram.timeout_seconds', 15))),
            'verify_ssl' => (bool) config('telegram.verify_ssl', true),
        ];
    }

    public static function maskToken(string $token): string
    {
        $trimmed = trim($token);
        if ($trimmed === '') {
            return '';
        }

        $len = strlen($trimmed);
        if ($len <= 10) {
            return str_repeat('•', $len);
        }

        return substr($trimmed, 0, 6) . str_repeat('•', min(12, $len - 10)) . substr($trimmed, -4);
    }
}
