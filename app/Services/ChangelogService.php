<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class ChangelogService
{
    /**
     * @return list<array{
     *   version: string,
     *   raw_date: string,
     *   formatted_date: string,
     *   type: string,
     *   type_label: string,
     *   summary_html: string,
     *   sections: list<array{title: string, items: list<string>}>,
     *   search_blob: string
     * }>
     */
    public function parseEntries(?string $path = null): array
    {
        $filePath = $path ?: base_path('CHANGELOG.md');
        if (! is_file($filePath)) {
            return [];
        }

        $content = (string) file_get_contents($filePath);
        $lines = preg_split("/\r\n|\n|\r/", $content) ?: [];

        $entries = [];
        $current = null;
        $currentSectionIdx = null;

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if (preg_match('/^##\s+\[(v?\d+\.\d+\.\d+)\]\s*[—–-]\s*(\d{4}-\d{2}-\d{2})/u', $trimmed, $m) === 1) {
                if ($current !== null) {
                    $entries[] = $this->finalizeEntry($current);
                }

                $version = str_starts_with(strtolower($m[1]), 'v') ? $m[1] : ('v' . $m[1]);
                $rawDate = $m[2];
                $type = $this->classifySemVer($version);

                $current = [
                    'version' => $version,
                    'raw_date' => $rawDate,
                    'formatted_date' => $this->formatIndonesianDate($rawDate),
                    'type' => $type,
                    'type_label' => match ($type) {
                        'major' => 'Rilis Besar',
                        'minor' => 'Fitur Baru',
                        default => 'Perbaikan / Patch',
                    },
                    'summary_lines' => [],
                    'sections' => [],
                ];
                $currentSectionIdx = null;

                continue;
            }

            if ($current === null || $trimmed === '---' || $trimmed === '') {
                continue;
            }

            if (preg_match('/^###\s+(.+)$/u', $trimmed, $m) === 1) {
                $current['sections'][] = [
                    'title' => trim($m[1]),
                    'items' => [],
                ];
                $currentSectionIdx = count($current['sections']) - 1;

                continue;
            }

            if (preg_match('/^(\s*)[-*]\s+(.+)$/u', $line, $m) === 1) {
                $isSubItem = strlen($m[1]) >= 2;
                $itemHtml = $this->renderInlineMarkdown(trim($m[2]));

                if ($currentSectionIdx === null) {
                    $current['sections'][] = [
                        'title' => 'Ringkasan Perubahan',
                        'items' => [],
                    ];
                    $currentSectionIdx = 0;
                }

                if ($isSubItem && ! empty($current['sections'][$currentSectionIdx]['items'])) {
                    $lastIdx = count($current['sections'][$currentSectionIdx]['items']) - 1;
                    $current['sections'][$currentSectionIdx]['items'][$lastIdx] .= '<div class="mt-1 pl-3 text-[13px] opacity-90">• ' . $itemHtml . '</div>';
                } else {
                    $current['sections'][$currentSectionIdx]['items'][] = $itemHtml;
                }

                continue;
            }

            if ($currentSectionIdx === null && ! str_starts_with($trimmed, '>')) {
                $current['summary_lines'][] = $trimmed;
            }
        }

        if ($current !== null) {
            $entries[] = $this->finalizeEntry($current);
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected function finalizeEntry(array $raw): array
    {
        $summaryPlain = trim(implode(' ', $raw['summary_lines']));
        $summaryHtml = $summaryPlain !== '' ? $this->renderInlineMarkdown($summaryPlain) : '';

        $blobParts = [
            $raw['version'],
            $raw['raw_date'],
            $raw['formatted_date'],
            $raw['type_label'],
            $summaryPlain,
        ];

        foreach ($raw['sections'] as $sec) {
            $blobParts[] = $sec['title'];
            foreach ($sec['items'] as $itemHtml) {
                $blobParts[] = strip_tags($itemHtml);
            }
        }

        return [
            'version' => $raw['version'],
            'raw_date' => $raw['raw_date'],
            'formatted_date' => $raw['formatted_date'],
            'type' => $raw['type'],
            'type_label' => $raw['type_label'],
            'summary_html' => $summaryHtml,
            'sections' => $raw['sections'],
            'search_blob' => mb_strtolower(implode(' ', $blobParts), 'UTF-8'),
        ];
    }

    protected function classifySemVer(string $version): string
    {
        if (preg_match('/(\d+)\.(\d+)\.(\d+)/', $version, $m) !== 1) {
            return 'patch';
        }

        $minor = (int) $m[2];
        $patch = (int) $m[3];

        if ($minor === 0 && $patch === 0) {
            return 'major';
        }

        return $patch === 0 ? 'minor' : 'patch';
    }

    protected function formatIndonesianDate(string $date): string
    {
        try {
            return Carbon::parse($date)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable) {
            return $date;
        }
    }

    protected function renderInlineMarkdown(string $text): string
    {
        $escaped = e($text);
        $escaped = (string) preg_replace(
            '/`([^`]+)`/',
            '<code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 text-xs font-mono">$1</code>',
            $escaped
        );
        $escaped = (string) preg_replace('/\*\*([^*]+)\*\*/', '<strong class="font-bold text-slate-900">$1</strong>', $escaped);
        $escaped = (string) preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $escaped);

        return $escaped;
    }
}
