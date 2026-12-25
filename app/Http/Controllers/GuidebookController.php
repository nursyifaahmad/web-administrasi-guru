<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class GuidebookController extends Controller
{
    public function guru(Request $request): View
    {
        return $this->renderGuidePage($request, 'guru');
    }

    public function admin(Request $request): View
    {
        return $this->renderGuidePage($request, 'admin');
    }

    public function printGuru(Request $request): Response
    {
        return $this->renderPrintableGuide($request, 'guru');
    }

    public function printAdmin(Request $request): Response
    {
        return $this->renderPrintableGuide($request, 'admin');
    }

    protected function renderGuidePage(Request $request, string $type): View
    {
        $isAdminGuide = $type === 'admin';
        $html = $this->loadHydratedHtml($request, $type);
        $contentHtml = $this->extractInnerContent($html);

        return view('workspace.guide.index', [
            'guideType' => $type,
            'isAdminGuide' => $isAdminGuide,
            'guideContentHtml' => $contentHtml,
            'appVersion' => (string) config('app.version', '1.1.1'),
            'printUrl' => $isAdminGuide
                ? route('admin.guide.admin.print')
                : route('guide.guru.print'),
        ]);
    }

    protected function renderPrintableGuide(Request $request, string $type): Response
    {
        $html = $this->loadHydratedHtml($request, $type);
        $html = $this->stripScreenshotPlaceholders($html);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    protected function loadHydratedHtml(Request $request, string $type): string
    {
        $filename = $type === 'admin'
            ? 'GUIDEBOOK_PORTAL_ADMIN.html'
            : 'GUIDEBOOK_PORTAL_GURU.html';

        $path = base_path('docs/'.$filename);
        abort_unless(is_file($path), 404, 'Berkas buku panduan tidak ditemukan.');

        $raw = (string) file_get_contents($path);

        $school = SchoolSetting::current();
        $schoolName = trim((string) ($school->school_name ?? '')) ?: 'SMP Negeri 2 Lemahabang';
        $appUrl = rtrim($request->getSchemeAndHttpHost().$request->getBasePath(), '/');
        if ($appUrl === '') {
            $appUrl = rtrim((string) config('app.url', url('/')), '/');
        }

        $contactParts = array_values(array_filter([
            trim((string) ($school->phone ?? '')),
            trim((string) ($school->email ?? '')),
        ], static fn (string $v): bool => $v !== ''));

        $adminContact = 'Admin / Operator '.$schoolName
            .(! empty($contactParts) ? ' ('.implode(' / ', $contactParts).')' : '');

        $version = 'v'.ltrim((string) config('app.version', '1.1.1'), 'vV');

        $replacements = [
            '[URL Aplikasi]' => e($appUrl),
            '[Kontak Admin]' => e($adminContact),
            'SMP Negeri 2 Lemahabang' => e($schoolName),
        ];

        $hydrated = str_replace(array_keys($replacements), array_values($replacements), $raw);

        return (string) preg_replace('/\bv\d+\.\d+\.\d+\b/', e($version), $hydrated);
    }

    protected function extractInnerContent(string $fullHtml): string
    {
        $cleaned = $this->stripScreenshotPlaceholders($fullHtml);

        $marker = '<div class="content">';
        $startPos = strpos($cleaned, $marker);
        if ($startPos === false) {
            return $cleaned;
        }

        $inner = substr($cleaned, $startPos + strlen($marker));
        $bodyEnd = strripos($inner, '</body>');
        if ($bodyEnd !== false) {
            $inner = substr($inner, 0, $bodyEnd);
        }

        // Hapus 2 penutup </div> milik .content dan .book di akhir dokumen
        $inner = (string) preg_replace('/\s*<\/div>\s*<\/div>\s*$/i', '', trim($inner));

        return $inner;
    }

    protected function stripScreenshotPlaceholders(string $html): string
    {
        return (string) preg_replace(
            '/<div\s+class="callout\s+callout-screenshot"[^>]*>.*?<\/div>/is',
            '',
            $html
        );
    }
}
