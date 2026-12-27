<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Services\StudentNisnImportService;
use Illuminate\Console\Command;

class SyncStudentNisnCommand extends Command
{
    protected $signature = 'students:sync-nisn
        {file : Path berkas Excel ABSEN KELAS (.xlsx)}
        {--year= : Filter tahun ajaran, contoh: 2026/2027}
        {--semester= : Filter semester (Ganjil/Genap)}
        {--dry-run : Pratinjau kecocokan tanpa mengubah database}
        {--no-pad : Jangan menambahkan nol di depan untuk NISN 9 digit}';

    protected $description = 'Sinkronkan kolom NISN, NIS, dan nis_nisn peserta didik secara idempoten dari file Excel absen multi-sheet.';

    public function handle(StudentNisnImportService $service): int
    {
        $filePath = (string) $this->argument('file');
        $dryRun = (bool) $this->option('dry-run');
        $padNineDigit = ! (bool) $this->option('no-pad');

        $academicYearId = $this->resolveAcademicYearId();
        if ($academicYearId === -1) {
            return self::FAILURE;
        }

        try {
            $result = $service->syncToDatabase($filePath, $academicYearId, $dryRun, $padNineDigit);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $modeLabel = $dryRun ? 'DRY-RUN (tidak ada perubahan DB)' : 'EXECUTE (perubahan tersimpan)';
        $this->info("Sinkronisasi NISN & NIS — {$modeLabel}");
        $this->line("Tahun Ajaran : {$result['academic_year']}");
        $this->line("Excel        : {$result['excel_stats']['total_classes']} rombel, {$result['excel_stats']['total_students']} murid (zero-pad 10 digit: {$result['excel_stats']['padded_count']})");
        $this->line("Cocok DB     : {$result['matched_db_count']} | Akan/Telah Diperbarui: {$result['updated_count']} | Sudah Sama: {$result['unchanged_count']}");

        if (! empty($result['class_reports'])) {
            $this->newLine();
            $this->table(
                ['Rombel', 'DB', 'Excel', 'Cocok', 'Update', 'Sama', 'DB Unmatched', 'Excel Unmatched'],
                array_map(static fn (array $r): array => [
                    $r['class'],
                    $r['db_total'],
                    $r['excel_total'],
                    $r['matched'],
                    $r['updated'],
                    $r['unchanged'],
                    $r['unmatched_db'],
                    $r['unmatched_excel'],
                ], $result['class_reports'])
            );
        }

        foreach (['duplicate_nisn' => 'Duplikat NISN di Excel', 'duplicate_nis' => 'Duplikat NIS di Excel', 'anomalies' => 'Anomali Format Excel'] as $key => $title) {
            if (! empty($result[$key])) {
                $this->newLine();
                $this->warn("{$title} (".count($result[$key]).'):');
                foreach (array_slice($result[$key], 0, 20) as $msg) {
                    $this->line("  - {$msg}");
                }
            }
        }

        if (! empty($result['unmatched_db'])) {
            $this->newLine();
            $this->warn('Murid DB tidak ditemukan di Excel ('.count($result['unmatched_db']).'):');
            foreach (array_slice($result['unmatched_db'], 0, 25) as $msg) {
                $this->line("  - {$msg}");
            }
        }

        if (! empty($result['unmatched_excel'])) {
            $this->newLine();
            $this->warn('Murid Excel belum ada di DB ('.count($result['unmatched_excel']).'):');
            foreach (array_slice($result['unmatched_excel'], 0, 25) as $msg) {
                $this->line("  - {$msg}");
            }
        }

        return self::SUCCESS;
    }

    protected function resolveAcademicYearId(): ?int
    {
        $yearName = trim((string) ($this->option('year') ?? ''));
        $semester = trim((string) ($this->option('semester') ?? ''));

        if ($yearName === '' && $semester === '') {
            return null;
        }

        $query = AcademicYear::query();
        if ($yearName !== '') {
            $query->where('year_name', $yearName);
        }
        if ($semester !== '') {
            $query->whereRaw('LOWER(semester) = ?', [mb_strtolower($semester)]);
        }

        $year = $query->orderByDesc('is_active')->orderByDesc('id')->first();
        if (! $year) {
            $this->error('Tahun Ajaran yang diminta tidak ditemukan.');

            return -1;
        }

        return (int) $year->id;
    }
}
