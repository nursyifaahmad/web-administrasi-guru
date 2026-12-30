<?php

namespace App\Http\Controllers;

use App\Models\FeedbackReport;
use App\Services\TelegramNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FeedbackReportController extends Controller
{
    public function index(Request $request): View
    {
        $reports = FeedbackReport::query()
            ->with('replier:id,name')
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return view('workspace.feedback.index', [
            'reports' => $reports,
            'categories' => FeedbackReport::categoryOptions(),
            'priorities' => FeedbackReport::priorityOptions(),
            'modules' => FeedbackReport::moduleAreaOptions(),
        ]);
    }

    public function store(Request $request, TelegramNotificationService $telegram): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'in:bug,suggestion,other'],
            'priority' => ['required', 'in:low,normal,urgent'],
            'module_area' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:4000'],
            'screenshot' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'title.required' => 'Judul laporan/saran wajib diisi.',
            'title.min' => 'Judul minimal 5 karakter.',
            'description.required' => 'Penjelasan detail laporan/saran wajib diisi.',
            'description.min' => 'Uraian minimal 10 karakter.',
            'screenshot.image' => 'Lampiran harus berupa gambar (JPG, PNG, WebP).',
            'screenshot.max' => 'Ukuran gambar screenshot maksimal 4 MB.',
        ]);

        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $screenshotPath = $request->file('screenshot')->store('feedback-screenshots', 'local');
        }

        $report = FeedbackReport::query()->create([
            'ticket_code' => FeedbackReport::generateTicketCode('JG'),
            'user_id' => $request->user()->id,
            'category' => $validated['category'],
            'priority' => $validated['priority'],
            'module_area' => trim((string) ($validated['module_area'] ?? '')) ?: null,
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'screenshot_path' => $screenshotPath,
            'status' => FeedbackReport::STATUS_NEW,
        ]);

        $tgResult = $telegram->sendFeedbackNotification(
            report: $report,
            portalLabel: 'WEB ADMINISTRASI GURU',
            manageUrl: route('admin.feedback.index')
        );

        $msg = "Laporan Anda tercatat dengan nomor tiket {$report->ticket_code}.";
        if ($tgResult['ok']) {
            $msg .= ' Notifikasi langsung diteruskan ke Bot Telegram Pengelola.';
        }

        return redirect()->route('feedback.index')->with('success', $msg);
    }

    public function screenshot(Request $request, FeedbackReport $feedbackReport): BinaryFileResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || (int) $feedbackReport->user_id === (int) $user->id), 403);
        abort_unless($feedbackReport->screenshot_path && Storage::disk('local')->exists($feedbackReport->screenshot_path), 404);

        return response()->file(Storage::disk('local')->path($feedbackReport->screenshot_path));
    }
}
