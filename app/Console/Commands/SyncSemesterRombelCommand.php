<?php

namespace App\Console\Commands;

use App\Models\AcademicYear;
use App\Services\SemesterRombelCarryoverService;
use Illuminate\Console\Command;

class SyncSemesterRombelCommand extends Command
{
    protected $signature = 'rombel:sync-semester
        {--year= : Filter Tahun Ajaran, contoh: 2026/2027}
        {--dry-run : Pratinjau penyalinan tanpa mengubah database}';

    protected $description = 'Salin rombel dan seluruh peserta didik dari Semester Ganjil ke Semester Genap pada Tahun Ajaran yang sama secara idempoten.';

    public function handle(SemesterRombelCarryoverService $service): int
    {
        $yearName = trim((string) ($this->option('year') ?? ''));
        $dryRun = (bool) $this->option('dry-run');

        $query = AcademicYear::query()->whereRaw('LOWER(semester) = ?', ['genap']);
        if ($yearName !== '') {
            $query->whereRaw('TRIM(year_name) = ?', [$yearName]);
        }

        $targetYear = $query->orderByDesc('is_active')->orderByDesc('id')->first();
        if (! $targetYear) {
            $this->error('Semester Genap tujuan tidak ditemukan.');

            return self::FAILURE;
        }

        $result = $service->carryOver($targetYear, $dryRun, true);
        if (! $result['source_year']) {
            $this->warn("Semester Ganjil sumber untuk TA {$targetYear->year_name} tidak ditemukan.");

            return self::SUCCESS;
        }

        $modeLabel = $dryRun ? 'DRY-RUN (tidak ada perubahan DB)' : 'EXECUTE (perubahan tersimpan)';
        $this->info("Sinkronisasi Rombel Antar Semester — {$modeLabel}");
        $this->line("Sumber       : {$result['source_year']}");
        $this->line("Tujuan       : {$result['target_year']}");
        $this->line("Rombel Baru  : {$result['created_classes']} | Murid Disalin: {$result['copied_students']} | Dilewati (sudah terisi): {$result['skipped_classes']}");

        if (! empty($result['reports'])) {
            $this->newLine();
            $this->table(
                ['Rombel', 'Murid Ganjil', 'Murid Genap Sebelum', 'Disalin', 'Status'],
                array_map(static fn (array $r): array => [
                    $r['class'],
                    $r['source_count'],
                    $r['target_before'],
                    $r['copied'],
                    $r['status'],
                ], $result['reports'])
            );
        }

        return self::SUCCESS;
    }
}
