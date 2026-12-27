<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class StudentNisnImportService
{
    public function normalizeClassCode(string $className): string
    {
        $clean = mb_strtoupper(trim($className));
        $clean = (string) preg_replace('/^KELAS\s*/u', '', $clean);
        $clean = (string) preg_replace('/[\s\-_]+/u', '', $clean);

        return (string) preg_replace_callback(
            '/^([789])([A-Z]+)$/',
            static fn (array $m): string => match ($m[1]) {
                '7' => 'VII',
                '8' => 'VIII',
                '9' => 'IX',
            }.$m[2],
            $clean
        );
    }

    public function normalizeStudentName(string $name): string
    {
        $normalized = mb_strtoupper(trim($name));
        $normalized = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $normalized);
        $normalized = (string) preg_replace('/\s+/u', ' ', $normalized);

        return trim($normalized);
    }

    /**
     * Parse workbook absen/daftar siswa multi-sheet (format terpisah Kelas 7 & gabungan Kelas 8/9).
     *
     * @return array{
     *     classes: array<string, list<array{no: int, nisn: ?string, nis: ?string, raw_nisn: string, padded: bool, name: string, norm_name: string, gender: string, sheet: string, row: int}>>,
     *     labels: array<string, string>,
     *     stats: array{total_classes: int, total_students: int, padded_count: int, missing_nisn_count: int, missing_nis_count: int},
     *     duplicate_nisn: list<string>,
     *     duplicate_nis: list<string>,
     *     anomalies: list<string>
     * }
     */
    public function parseWorkbook(string $filePath, bool $padNineDigit = true): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException("Berkas Excel tidak ditemukan: {$filePath}");
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);

        $classes = [];
        $labels = [];
        $anomalies = [];
        $seenNisn = [];
        $seenNis = [];
        $duplicateNisn = [];
        $duplicateNis = [];

        $totalStudents = 0;
        $paddedCount = 0;
        $missingNisnCount = 0;
        $missingNisCount = 0;

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
            if (! $sheet) {
                continue;
            }

            $maxRow = $sheet->getHighestDataRow();
            $maxColIdx = min(16, Coordinate::columnIndexFromString($sheet->getHighestDataColumn()));

            $currentClass = null;
            $mode = null; // 'separate' (B=NISN, C=NIS, D=Nama, E=L/P) | 'combined' (B=NISN/NIS, C=Nama, D=L/P)

            for ($r = 1; $r <= $maxRow; $r++) {
                $rowVals = [];
                for ($c = 1; $c <= $maxColIdx; $c++) {
                    $colLetter = Coordinate::stringFromColumnIndex($c);
                    $raw = $sheet->getCell($colLetter.$r)->getValue();
                    if (is_float($raw) || is_int($raw)) {
                        $rowVals[$c] = sprintf('%.0f', $raw);
                    } else {
                        $rowVals[$c] = trim((string) $raw);
                    }
                }

                // Deteksi label rombel seperti "Kelas : 7 A" / "Kelas : VIII-A"
                foreach ($rowVals as $colIdx => $val) {
                    $upperVal = mb_strtoupper($val);
                    if ($upperVal === 'KELAS' || $upperVal === 'KELAS :') {
                        for ($k = $colIdx + 1; $k <= $maxColIdx; $k++) {
                            $candidate = ltrim(trim($rowVals[$k] ?? ''), ': ');
                            if ($candidate !== '' && preg_match('/^(?:[789]|VII|VIII|IX)\s*-?\s*[A-Z]+$/i', $candidate) === 1) {
                                $currentClass = $this->normalizeClassCode($candidate);
                                $labels[$currentClass] = $candidate;
                                $classes[$currentClass] = $classes[$currentClass] ?? [];
                                break 2;
                            }
                        }
                    }
                }

                $joined = mb_strtoupper(implode(' ', array_filter($rowVals)));
                if (str_contains($joined, 'NAMA') && str_contains($joined, 'NISN')) {
                    $b = mb_strtoupper($rowVals[2] ?? '');
                    $c = mb_strtoupper($rowVals[3] ?? '');
                    $mode = ($b === 'NISN' && $c === 'NIS') ? 'separate' : 'combined';

                    continue;
                }

                if ($currentClass === null || $mode === null || preg_match('/^\d+$/', $rowVals[1] ?? '') !== 1) {
                    continue;
                }

                $orderNo = (int) $rowVals[1];
                if ($mode === 'separate') {
                    $rawNisn = trim($rowVals[2] ?? '');
                    $rawNis = trim($rowVals[3] ?? '');
                    $name = trim($rowVals[4] ?? '');
                    $rawGender = mb_strtoupper(trim($rowVals[5] ?? ''));
                } else {
                    $combined = trim($rowVals[2] ?? '');
                    $parts = preg_split('/\s*[\/|]\s*/', $combined) ?: [];
                    $rawNisn = trim($parts[0] ?? '');
                    $rawNis = trim($parts[1] ?? '');
                    $name = trim($rowVals[3] ?? '');
                    $rawGender = mb_strtoupper(trim($rowVals[4] ?? ''));
                }

                if ($name === '' || str_contains(mb_strtoupper($name), 'NAMA SISWA')) {
                    continue;
                }

                $rawDigits = (string) preg_replace('/\D+/', '', $rawNisn);
                $nisn = ClassStudent::normalizeNisn($rawNisn, $padNineDigit);
                $nis = ClassStudent::normalizeNis($rawNis);
                $wasPadded = $rawDigits !== '' && $nisn !== null && strlen($rawDigits) === 9 && strlen($nisn) === 10;

                if ($wasPadded) {
                    $paddedCount++;
                }

                if ($nisn === null) {
                    $missingNisnCount++;
                    $anomalies[] = "{$sheetName} R{$r} ({$currentClass}): NISN kosong untuk '{$name}'";
                } elseif (strlen($nisn) !== 10) {
                    $anomalies[] = "{$sheetName} R{$r} ({$currentClass}): panjang NISN=".strlen($nisn)." untuk '{$name}' (raw='{$rawNisn}')";
                }

                if ($nis === null) {
                    $missingNisCount++;
                }

                if ($nisn !== null) {
                    if (isset($seenNisn[$nisn])) {
                        $duplicateNisn[] = "NISN {$nisn}: {$seenNisn[$nisn]} <-> {$currentClass} {$name}";
                    } else {
                        $seenNisn[$nisn] = "{$currentClass} {$name}";
                    }
                }

                if ($nis !== null) {
                    if (isset($seenNis[$nis])) {
                        $duplicateNis[] = "NIS {$nis}: {$seenNis[$nis]} <-> {$currentClass} {$name}";
                    } else {
                        $seenNis[$nis] = "{$currentClass} {$name}";
                    }
                }

                $gender = str_starts_with($rawGender, 'P') ? 'P' : 'L';

                $classes[$currentClass][] = [
                    'no' => $orderNo,
                    'nisn' => $nisn,
                    'nis' => $nis,
                    'raw_nisn' => $rawNisn,
                    'padded' => $wasPadded,
                    'name' => $name,
                    'norm_name' => $this->normalizeStudentName($name),
                    'gender' => $gender,
                    'sheet' => $sheetName,
                    'row' => $r,
                ];
                $totalStudents++;
            }
        }

        return [
            'classes' => $classes,
            'labels' => $labels,
            'stats' => [
                'total_classes' => count($classes),
                'total_students' => $totalStudents,
                'padded_count' => $paddedCount,
                'missing_nisn_count' => $missingNisnCount,
                'missing_nis_count' => $missingNisCount,
            ],
            'duplicate_nisn' => $duplicateNisn,
            'duplicate_nis' => $duplicateNis,
            'anomalies' => $anomalies,
        ];
    }

    /**
     * Sinkronkan kolom nisn, nis, dan nis_nisn pada tabel class_students secara idempoten.
     *
     * @return array<string, mixed>
     */
    public function syncToDatabase(
        string $filePath,
        ?int $academicYearId = null,
        bool $dryRun = false,
        bool $padNineDigit = true
    ): array {
        $parsed = $this->parseWorkbook($filePath, $padNineDigit);

        $year = $academicYearId
            ? AcademicYear::query()->findOrFail($academicYearId)
            : AcademicYear::query()->where('is_active', true)->orderByDesc('id')->first();

        if (! $year) {
            throw new RuntimeException('Tahun Ajaran aktif tidak ditemukan.');
        }

        $schoolClasses = SchoolClass::query()
            ->where('academic_year_id', $year->id)
            ->orderBy('name')
            ->get();

        $classReports = [];
        $updatedCount = 0;
        $unchangedCount = 0;
        $matchedDbCount = 0;
        $unmatchedDb = [];
        $unmatchedExcel = [];

        $run = function () use (
            $schoolClasses,
            $parsed,
            $dryRun,
            $padNineDigit,
            &$classReports,
            &$updatedCount,
            &$unchangedCount,
            &$matchedDbCount,
            &$unmatchedDb,
            &$unmatchedExcel
        ): void {
            foreach ($schoolClasses as $schoolClass) {
                $classCode = $this->normalizeClassCode($schoolClass->name);
                $excelRows = $parsed['classes'][$classCode] ?? [];

                $excelByName = [];
                foreach ($excelRows as $er) {
                    $excelByName[$er['norm_name']] = $er;
                }

                $dbStudents = ClassStudent::query()
                    ->where('school_class_id', $schoolClass->id)
                    ->orderBy('order_number')
                    ->get();

                $matchedExcelKeys = [];
                $clsMatched = 0;
                $clsUpdated = 0;
                $clsUnchanged = 0;
                $clsUnmatchedDb = 0;

                foreach ($dbStudents as $student) {
                    $normName = $this->normalizeStudentName((string) $student->full_name);
                    if (! isset($excelByName[$normName])) {
                        $clsUnmatchedDb++;
                        $unmatchedDb[] = "{$schoolClass->name}: {$student->full_name}";

                        continue;
                    }

                    $matchedExcelKeys[$normName] = true;
                    $ex = $excelByName[$normName];
                    $clsMatched++;
                    $matchedDbCount++;

                    $targetNisn = $ex['nisn'];
                    $targetNis = $ex['nis'];
                    $targetCombined = ClassStudent::composeNisNisn($targetNis, $targetNisn, null);

                    // Saat --no-pad, jangan izinkan hook model melakukan zero-pad otomatis
                    if (! $padNineDigit && $targetNisn !== null && strlen($targetNisn) === 9) {
                        $targetCombined = $targetNis !== null ? "{$targetNis} / {$targetNisn}" : $targetNisn;
                    }

                    $alreadySame = (string) ($student->nisn ?? '') === (string) ($targetNisn ?? '')
                        && (string) ($student->nis ?? '') === (string) ($targetNis ?? '')
                        && (string) ($student->nis_nisn ?? '') === (string) ($targetCombined ?? '');

                    if ($alreadySame) {
                        $clsUnchanged++;
                        $unchangedCount++;

                        continue;
                    }

                    if (! $dryRun) {
                        DB::table('class_students')
                            ->where('id', $student->id)
                            ->update([
                                'nisn' => $targetNisn,
                                'nis' => $targetNis,
                                'nis_nisn' => $targetCombined,
                                'updated_at' => now(),
                            ]);
                    }

                    $clsUpdated++;
                    $updatedCount++;
                }

                $clsUnmatchedExcel = 0;
                foreach ($excelRows as $er) {
                    if (! isset($matchedExcelKeys[$er['norm_name']])) {
                        $clsUnmatchedExcel++;
                        $unmatchedExcel[] = "{$schoolClass->name} (Excel): {$er['name']}";
                    }
                }

                $classReports[] = [
                    'class' => $schoolClass->name,
                    'db_total' => $dbStudents->count(),
                    'excel_total' => count($excelRows),
                    'matched' => $clsMatched,
                    'updated' => $clsUpdated,
                    'unchanged' => $clsUnchanged,
                    'unmatched_db' => $clsUnmatchedDb,
                    'unmatched_excel' => $clsUnmatchedExcel,
                ];
            }
        };

        if ($dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        return [
            'academic_year' => $year->full_label,
            'dry_run' => $dryRun,
            'excel_stats' => $parsed['stats'],
            'matched_db_count' => $matchedDbCount,
            'updated_count' => $updatedCount,
            'unchanged_count' => $unchangedCount,
            'class_reports' => $classReports,
            'unmatched_db' => $unmatchedDb,
            'unmatched_excel' => $unmatchedExcel,
            'duplicate_nisn' => $parsed['duplicate_nisn'],
            'duplicate_nis' => $parsed['duplicate_nis'],
            'anomalies' => $parsed['anomalies'],
        ];
    }
}
