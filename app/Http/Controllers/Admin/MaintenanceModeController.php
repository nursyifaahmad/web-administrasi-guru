<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceSetting;
use App\Services\TelegramNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class MaintenanceModeController extends Controller
{
    public function index(): View
    {
        $state = MaintenanceSetting::resolvedState();

        return view('admin.maintenance.index', [
            'state' => $state,
            'estimatedEndInput' => $state['estimated_end_at']
                ? $state['estimated_end_at']->copy()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')
                : '',
        ]);
    }

    public function update(Request $request, TelegramNotificationService $telegram): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'estimated_end_at' => ['nullable', 'date'],
            'notify_telegram' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul informasi maintenance wajib diisi.',
            'message.required' => 'Pesan informasi maintenance wajib diisi.',
        ]);

        $record = MaintenanceSetting::currentRecord() ?? new MaintenanceSetting();
        $wasEnabled = (bool) ($record->is_enabled ?? false);
        $isEnabled = $request->boolean('is_enabled');

        $estimatedEndAt = null;
        if (trim((string) ($validated['estimated_end_at'] ?? '')) !== '') {
            $estimatedEndAt = Carbon::parse((string) $validated['estimated_end_at'], 'Asia/Jakarta')
                ->setTimezone((string) config('app.timezone', 'Asia/Jakarta'));
        }

        $record->is_enabled = $isEnabled;
        $record->title = trim($validated['title']);
        $record->message = trim($validated['message']);
        $record->estimated_end_at = $estimatedEndAt;
        if ($isEnabled && ! $wasEnabled) {
            $record->activated_at = Carbon::now();
        } elseif (! $isEnabled) {
            $record->activated_at = null;
        }
        $record->updated_by = $request->user()->id;
        $record->save();

        MaintenanceSetting::clearCache();

        if ($request->boolean('notify_telegram') && $wasEnabled !== $isEnabled) {
            $telegram->sendMaintenanceNotification(
                enabled: $isEnabled,
                portalLabel: 'WEB ADMINISTRASI GURU',
                actorName: (string) ($request->user()->name ?? 'Admin'),
                estimatedEndAt: $estimatedEndAt
            );
        }

        return redirect()
            ->route('admin.maintenance.index')
            ->with(
                $isEnabled ? 'warning' : 'success',
                $isEnabled
                    ? 'Mode Maintenance DIAKTIFKAN. Akses Guru, Portal Nilai Murid, dan SSO sementara dikunci (Admin tetap bebas masuk).'
                    : 'Mode Maintenance DINONAKTIFKAN. Seluruh akses Guru dan Murid kini kembali normal.'
            );
    }
}
