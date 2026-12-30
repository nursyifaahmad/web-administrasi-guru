<?php

namespace App\Services;

use App\Models\FeedbackReport;
use App\Models\TelegramSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TelegramNotificationService
{
    /**
     * @param  array<string, mixed>|null  $overrideConfig
     * @return array{ok: bool, message: string}
     */
    public function testConnection(?array $overrideConfig = null, string $portalLabel = 'WEB ADMINISTRASI GURU'): array
    {
        $config = TelegramSetting::resolvedConfig();

        if (is_array($overrideConfig)) {
            $token = trim((string) ($overrideConfig['bot_token'] ?? ''));
            if ($token === '') {
                $token = $config['bot_token'];
            }
            $chatId = trim((string) ($overrideConfig['chat_id'] ?? $config['chat_id']));
            $threadId = trim((string) ($overrideConfig['thread_id'] ?? $config['thread_id']));

            $config['bot_token'] = $token;
            $config['chat_id'] = $chatId;
            $config['thread_id'] = $threadId;
        }

        if ($config['bot_token'] === '') {
            return ['ok' => false, 'message' => 'Bot Token Telegram belum diisi.'];
        }

        if ($config['chat_id'] === '') {
            return ['ok' => false, 'message' => 'Chat ID tujuan Telegram belum diisi.'];
        }

        $nowWib = Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';
        $text = "✅ <b>[" . e($portalLabel) . "] UJI KONEKSI BOT TELEGRAM BERHASIL</b>\n"
            . "━━━━━━━━━━━━━━━━━━━━\n"
            . "Bot Telegram sudah terhubung dengan benar dan siap menerima notifikasi pengaduan &amp; saran dari guru.\n"
            . "🕒 Waktu uji: " . e($nowWib);

        return $this->sendMessage($config, $text);
    }

    /**
     * @return array{ok: bool, skipped?: bool, message: string}
     */
    public function sendFeedbackNotification(
        FeedbackReport $report,
        string $portalLabel = 'WEB ADMINISTRASI GURU',
        ?string $manageUrl = null,
        bool $force = false
    ): array {
        $config = TelegramSetting::resolvedConfig();

        if (! $config['ready']) {
            if ($force) {
                $msg = 'Notifikasi Bot Telegram belum aktif atau Bot Token / Chat ID belum lengkap.';
                $report->update(['telegram_error' => $msg]);

                return ['ok' => false, 'message' => $msg];
            }

            return ['ok' => false, 'skipped' => true, 'message' => 'Bot Telegram belum diaktifkan.'];
        }

        if (! $force) {
            if ($report->category === FeedbackReport::CATEGORY_BUG && ! $config['notify_on_bug']) {
                return ['ok' => false, 'skipped' => true, 'message' => 'Notifikasi kategori bug sedang dinonaktifkan.'];
            }
            if ($report->category === FeedbackReport::CATEGORY_SUGGESTION && ! $config['notify_on_suggestion']) {
                return ['ok' => false, 'skipped' => true, 'message' => 'Notifikasi kategori saran sedang dinonaktifkan.'];
            }
        }

        $report->loadMissing('user');
        $emoji = match ($report->category) {
            FeedbackReport::CATEGORY_BUG => '🐞',
            FeedbackReport::CATEGORY_SUGGESTION => '💡',
            default => '📩',
        };
        $priorityEmoji = match ($report->priority) {
            FeedbackReport::PRIORITY_URGENT => '🔴',
            FeedbackReport::PRIORITY_LOW => '🟢',
            default => '🟡',
        };

        $reporterName = $report->user?->name ?? 'Guru';
        $identity = trim((string) ($report->user?->email ?? $report->user?->nip ?? ''));
        $reporterLine = $identity !== '' ? "{$reporterName} ({$identity})" : $reporterName;

        $timeWib = ($report->created_at ?? Carbon::now())
            ->copy()
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d M Y, H:i') . ' WIB';

        $lines = [
            "{$emoji} <b>[" . e($portalLabel) . "] " . e(strtoupper($report->category_label)) . '</b>',
            '━━━━━━━━━━━━━━━━━━━━',
            '🎫 <b>Tiket:</b> <code>' . e($report->ticket_code) . '</code>',
            '👤 <b>Pelapor:</b> ' . e($reporterLine),
            '📂 <b>Kategori:</b> ' . e($report->category_label),
            "{$priorityEmoji} <b>Prioritas:</b> " . e($report->priority_label),
        ];

        if (trim((string) $report->module_area) !== '') {
            $lines[] = '🧭 <b>Menu/Bagian:</b> ' . e((string) $report->module_area);
        }

        $lines[] = '📌 <b>Judul:</b> ' . e($report->title);
        $lines[] = "📝 <b>Uraian:</b>\n" . e(Str::limit($report->description, 2200));
        $lines[] = '🕒 <b>Waktu:</b> ' . e($timeWib);

        if ($manageUrl) {
            $lines[] = '🔗 <b>Kelola:</b> ' . e($manageUrl);
        }

        $sendResult = $this->sendMessage($config, implode("\n", $lines));

        if (! $sendResult['ok']) {
            $report->update([
                'telegram_error' => Str::limit($sendResult['message'], 900),
            ]);

            return $sendResult;
        }

        $photoWarning = null;
        if ($report->screenshot_path && Storage::disk('local')->exists($report->screenshot_path)) {
            $photoResult = $this->sendPhoto(
                $config,
                Storage::disk('local')->path($report->screenshot_path),
                "📷 <b>Lampiran Bukti — " . e($report->ticket_code) . "</b>\n" . e(Str::limit($report->title, 180))
            );
            if (! $photoResult['ok']) {
                $photoWarning = 'Teks terkirim, namun lampiran gambar gagal: ' . $photoResult['message'];
            }
        }

        $report->update([
            'telegram_sent_at' => Carbon::now(),
            'telegram_error' => $photoWarning ? Str::limit($photoWarning, 900) : null,
        ]);

        return [
            'ok' => true,
            'message' => $photoWarning ?: 'Notifikasi berhasil dikirim ke Bot Telegram.',
        ];
    }

    /**
     * @return array{ok: bool, skipped?: bool, message: string}
     */
    public function sendMaintenanceNotification(
        bool $enabled,
        string $portalLabel,
        string $actorName,
        ?Carbon $estimatedEndAt = null
    ): array {
        $config = TelegramSetting::resolvedConfig();

        if (! $config['ready'] || ! $config['notify_on_maintenance']) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Notifikasi maintenance Telegram tidak aktif.'];
        }

        $nowWib = Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') . ' WIB';
        $header = $enabled
            ? '🔧 <b>[' . e($portalLabel) . '] MODE MAINTENANCE DIAKTIFKAN</b>'
            : '✅ <b>[' . e($portalLabel) . '] MODE MAINTENANCE DINONAKTIFKAN</b>';

        $lines = [
            $header,
            '━━━━━━━━━━━━━━━━━━━━',
            '👤 <b>Oleh Admin:</b> ' . e($actorName),
            '🕒 <b>Waktu:</b> ' . e($nowWib),
        ];

        if ($enabled && $estimatedEndAt !== null) {
            $lines[] = '⏱️ <b>Estimasi Selesai:</b> ' . e($estimatedEndAt->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') . ' WIB');
        }

        $lines[] = $enabled
            ? 'ℹ️ Akses Guru, Portal Nilai Murid, dan SSO sementara dikunci hingga pemeliharaan selesai.'
            : '🌐 Seluruh akses JurnalGuru kini telah dibuka kembali seperti normal.';

        return $this->sendMessage($config, implode("\n", $lines));
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{ok: bool, message: string}
     */
    protected function sendMessage(array $config, string $htmlText): array
    {
        $token = (string) $config['bot_token'];
        $url = "https://api.telegram.org/bot{$token}/sendMessage";

        $payload = [
            'chat_id' => (string) $config['chat_id'],
            'text' => $htmlText,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];

        if (trim((string) ($config['thread_id'] ?? '')) !== '') {
            $payload['message_thread_id'] = (int) $config['thread_id'];
        }

        try {
            $response = Http::timeout((int) ($config['timeout_seconds'] ?? 15))
                ->withOptions(['verify' => (bool) ($config['verify_ssl'] ?? true)])
                ->post($url, $payload);

            if ($response->successful() && ($response->json('ok') === true)) {
                return ['ok' => true, 'message' => 'Pesan berhasil dikirim ke Telegram.'];
            }

            $desc = (string) ($response->json('description') ?? ('HTTP ' . $response->status()));

            return [
                'ok' => false,
                'message' => $this->redactToken("Telegram menolak permintaan: {$desc}", $token),
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'message' => $this->redactToken('Gagal terhubung ke server Telegram (timeout / jaringan).', $token),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => $this->redactToken($e->getMessage(), $token),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{ok: bool, message: string}
     */
    protected function sendPhoto(array $config, string $absoluteFilePath, string $captionHtml): array
    {
        if (! is_file($absoluteFilePath)) {
            return ['ok' => false, 'message' => 'Berkas gambar tidak ditemukan di disk.'];
        }

        $token = (string) $config['bot_token'];
        $url = "https://api.telegram.org/bot{$token}/sendPhoto";

        $fields = [
            'chat_id' => (string) $config['chat_id'],
            'caption' => Str::limit($captionHtml, 1000),
            'parse_mode' => 'HTML',
        ];

        if (trim((string) ($config['thread_id'] ?? '')) !== '') {
            $fields['message_thread_id'] = (int) $config['thread_id'];
        }

        try {
            $contents = file_get_contents($absoluteFilePath);
            if ($contents === false) {
                return ['ok' => false, 'message' => 'Gagal membaca berkas lampiran gambar.'];
            }

            $response = Http::timeout((int) ($config['timeout_seconds'] ?? 15))
                ->withOptions(['verify' => (bool) ($config['verify_ssl'] ?? true)])
                ->attach('photo', $contents, basename($absoluteFilePath))
                ->post($url, $fields);

            if ($response->successful() && ($response->json('ok') === true)) {
                return ['ok' => true, 'message' => 'Foto lampiran berhasil dikirim ke Telegram.'];
            }

            $desc = (string) ($response->json('description') ?? ('HTTP ' . $response->status()));

            return [
                'ok' => false,
                'message' => $this->redactToken("Telegram sendPhoto gagal: {$desc}", $token),
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => $this->redactToken($e->getMessage(), $token),
            ];
        }
    }

    protected function redactToken(string $message, string $token): string
    {
        if ($token !== '') {
            $message = str_replace($token, '[REDACTED]', $message);
        }

        return $message;
    }
}
