<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackReport;
use App\Models\TelegramSetting;
use App\Services\TelegramNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class FeedbackManagementController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'all');
        $categoryFilter = (string) $request->query('category', 'all');
        $activeTab = $request->query('tab') === 'telegram' ? 'telegram' : 'reports';

        $query = FeedbackReport::query()
            ->with(['user:id,name,email,nip', 'replier:id,name'])
            ->latest('id');

        if ($statusFilter !== 'all' && array_key_exists($statusFilter, FeedbackReport::statusOptions())) {
            $query->where('status', $statusFilter);
        } else {
            $statusFilter = 'all';
        }

        if ($categoryFilter !== 'all' && array_key_exists($categoryFilter, FeedbackReport::categoryOptions())) {
            $query->where('category', $categoryFilter);
        } else {
            $categoryFilter = 'all';
        }

        $telegramResolved = TelegramSetting::resolvedConfig();
        $telegramRecord = TelegramSetting::currentRecord();

        return view('admin.feedback.index', [
            'activeTab' => $activeTab,
            'statusFilter' => $statusFilter,
            'categoryFilter' => $categoryFilter,
            'reports' => $query->limit(60)->get(),
            'summary' => [
                'total' => FeedbackReport::query()->count(),
                'new' => FeedbackReport::query()->where('status', FeedbackReport::STATUS_NEW)->count(),
                'in_progress' => FeedbackReport::query()->where('status', FeedbackReport::STATUS_IN_PROGRESS)->count(),
                'resolved' => FeedbackReport::query()->where('status', FeedbackReport::STATUS_RESOLVED)->count(),
            ],
            'statusOptions' => FeedbackReport::statusOptions(),
            'categoryOptions' => FeedbackReport::categoryOptions(),
            'telegram' => $telegramResolved,
            'hasSavedDbToken' => $telegramRecord !== null && $telegramRecord->safeDecryptedBotToken() !== '',
        ]);
    }

    public function update(Request $request, FeedbackReport $feedbackReport): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,in_progress,resolved,rejected'],
            'admin_reply' => ['nullable', 'string', 'max:3000'],
        ]);

        $reply = trim((string) ($validated['admin_reply'] ?? ''));

        $feedbackReport->update([
            'status' => $validated['status'],
            'admin_reply' => $reply !== '' ? $reply : null,
            'replied_by' => $request->user()->id,
            'replied_at' => Carbon::now(),
        ]);

        return redirect()
            ->route('admin.feedback.index')
            ->with('success', "Tiket {$feedbackReport->ticket_code} berhasil diperbarui dan balasan tampil di akun guru.");
    }

    public function resendTelegram(FeedbackReport $feedbackReport, TelegramNotificationService $telegram): RedirectResponse
    {
        $result = $telegram->sendFeedbackNotification(
            report: $feedbackReport,
            portalLabel: 'WEB ADMINISTRASI GURU',
            manageUrl: route('admin.feedback.index'),
            force: true
        );

        return redirect()
            ->route('admin.feedback.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function updateTelegramSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'bot_token' => ['nullable', 'string', 'max:300'],
            'chat_id' => ['nullable', 'string', 'max:100'],
            'thread_id' => ['nullable', 'numeric'],
            'notify_on_bug' => ['nullable', 'boolean'],
            'notify_on_suggestion' => ['nullable', 'boolean'],
            'notify_on_maintenance' => ['nullable', 'boolean'],
        ], [
            'thread_id.numeric' => 'Topic / Thread ID harus berupa angka.',
        ]);

        $record = TelegramSetting::currentRecord() ?? new TelegramSetting();
        $record->is_enabled = $request->boolean('is_enabled');
        $record->chat_id = trim((string) ($validated['chat_id'] ?? '')) ?: null;
        $record->thread_id = trim((string) ($validated['thread_id'] ?? '')) ?: null;
        $record->notify_on_bug = $request->boolean('notify_on_bug');
        $record->notify_on_suggestion = $request->boolean('notify_on_suggestion');
        $record->notify_on_maintenance = $request->boolean('notify_on_maintenance');
        $record->updated_by = $request->user()->id;

        if (trim((string) ($validated['bot_token'] ?? '')) !== '') {
            $record->bot_token = trim((string) $validated['bot_token']);
        }

        $record->save();

        $resolvedAfter = TelegramSetting::resolvedConfig();
        if ($record->is_enabled && ! $resolvedAfter['ready']) {
            return redirect()
                ->route('admin.feedback.index', ['tab' => 'telegram'])
                ->with('warning', 'Pengaturan tersimpan, namun notifikasi Bot Telegram belum bisa aktif karena Bot Token atau Chat ID tujuan masih kosong.');
        }

        return redirect()
            ->route('admin.feedback.index', ['tab' => 'telegram'])
            ->with('success', 'Pengaturan Bot Telegram berhasil disimpan (Bot Token terenkripsi).');
    }

    public function clearTelegramToken(Request $request): RedirectResponse
    {
        $record = TelegramSetting::currentRecord();
        if ($record) {
            $record->bot_token = null;
            $record->updated_by = $request->user()->id;
            $record->save();
        }

        return redirect()
            ->route('admin.feedback.index', ['tab' => 'telegram'])
            ->with('warning', 'Bot Token tersimpan di database telah dihapus.');
    }

    public function testTelegram(Request $request, TelegramNotificationService $telegram): RedirectResponse
    {
        $inputToken = trim((string) $request->input('bot_token', ''));
        $inputChatId = trim((string) $request->input('chat_id', ''));
        $inputThreadId = trim((string) $request->input('thread_id', ''));

        $result = $telegram->testConnection([
            'bot_token' => $inputToken,
            'chat_id' => $inputChatId,
            'thread_id' => $inputThreadId,
        ], 'WEB ADMINISTRASI GURU');

        if (! $result['ok']) {
            return redirect()
                ->route('admin.feedback.index', ['tab' => 'telegram'])
                ->withInput($request->except('bot_token'))
                ->with('error', $result['message']);
        }

        // Jika uji koneksi berhasil, langsung simpan konfigurasi agar Bot Token & Chat ID tidak hilang setelah redirect
        $record = TelegramSetting::currentRecord() ?? new TelegramSetting();
        $record->is_enabled = $request->has('is_enabled') ? $request->boolean('is_enabled') : true;
        if ($inputToken !== '') {
            $record->bot_token = $inputToken;
        }
        if ($inputChatId !== '') {
            $record->chat_id = $inputChatId;
        }
        $record->thread_id = $inputThreadId !== '' ? $inputThreadId : ($record->thread_id ?: null);
        $record->notify_on_bug = $request->boolean('notify_on_bug', true);
        $record->notify_on_suggestion = $request->boolean('notify_on_suggestion', true);
        $record->notify_on_maintenance = $request->boolean('notify_on_maintenance', true);
        $record->updated_by = $request->user()->id;
        $record->save();

        return redirect()
            ->route('admin.feedback.index', ['tab' => 'telegram'])
            ->with('success', $result['message'] . ' Konfigurasi Bot Token & Chat ID otomatis tersimpan dan aktif.');
    }
}
