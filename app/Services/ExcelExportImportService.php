<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassStudent;
use App\Models\DailyJournal;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\StudentGrade;
use App\Models\TeachingClass;
use App\Support\IndonesianDate;
use App\Support\SignatureImageHelper;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportImportService
{
    /** @var array<int, string> */
    protected array $tempFiles = [];

    public function __construct(
        protected AttendanceJournalSyncService $attendanceService,
        protected GradeCalculationService $gradeService,
        protected PdfExportService $pdfService
    ) {}

    protected function col(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }

    protected function cell(int $col, int $row): string
    {
        return Coordinate::stringFromColumnIndex($col) . $row;
    }

    protected function range(int $c1, int $r1, int $c2, int $r2): string
    {
        return $this->cell($c1, $r1) . ':' . $this->cell($c2, $r2);
    }

    protected function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        $tempFiles = $this->tempFiles;
        $this->tempFiles = [];

        return response()->streamDownload(function () use ($spreadsheet, $tempFiles) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');

            foreach ($tempFiles as $tmp) {
                if (is_string($tmp) && file_exists($tmp)) {
                    @unlink($tmp);
                }
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    protected function createTempImageFromBase64(?string $dataUri): ?string
    {
        if (empty($dataUri) || ! str_starts_with($dataUri, 'data:image/')) {
            return null;
        }

        $parts = explode(',', $dataUri, 2);
        if (count($parts) !== 2) {
            return null;
        }

        $binary = base64_decode($parts[1], true);
        if ($binary === false || strlen($binary) < 20) {
            return null;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'sig_') . '.png';
        file_put_contents($tmpPath, $binary);
        $this->tempFiles[] = $tmpPath;

        return $tmpPath;
    }

    protected function applyPageSetup(Worksheet $sheet, array $options): void
    {
        $orientation = ($options['orientation'] ?? 'landscape') === 'portrait'
            ? PageSetup::ORIENTATION_PORTRAIT
            : PageSetup::ORIENTATION_LANDSCAPE;

        $paperSize = ($options['paper_size'] ?? 'F4') === 'A4'
            ? PageSetup::PAPERSIZE_A4
            : PageSetup::PAPERSIZE_FOLIO;

        $sheet->getPageSetup()->setOrientation($orientation);
        $sheet->getPageSetup()->setPaperSize($paperSize);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    /**
     * Render Kop Sekolah + Judul + Identitas Kelas di bagian atas sheet.
     * Mengembalikan nomor baris berikutnya yang siap diisi tabel data.
     */
    protected function renderOfficialHeader(
        Worksheet $sheet,
        SchoolSetting $school,
        TeachingClass $teachingClass,
        string $docTitle,
        string $docSubtitle,
        int $totalCols,
        array $options
    ): int {
        $row = 1;
        $totalCols = max(6, $totalCols);

        if ($options['show_header'] ?? true) {
            $kopStartRow = $row;

            $sheet->mergeCells($this->range(1, $row, $totalCols, $row));
            $sheet->setCellValue($this->cell(1, $row), strtoupper((string) $school->gov_header));
            $sheet->getStyle($this->cell(1, $row))->applyFromArray([
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(16);
            $row++;

            $sheet->mergeCells($this->range(1, $row, $totalCols, $row));
            $sheet->setCellValue($this->cell(1, $row), strtoupper((string) $school->department_header));
            $sheet->getStyle($this->cell(1, $row))->applyFromArray([
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(15);
            $row++;

            $sheet->mergeCells($this->range(1, $row, $totalCols, $row));
            $sheet->setCellValue($this->cell(1, $row), strtoupper((string) $school->school_name));
            $sheet->getStyle($this->cell(1, $row))->applyFromArray([
                'font' => ['bold' => true, 'size' => 15],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(19);
            $row++;

            $addressLine = $school->singleLineAddress();
            $contactLine = $school->contactAndIdentityLine();

            if ($addressLine !== '') {
                $sheet->mergeCells($this->range(1, $row, $totalCols, $row));
                $sheet->setCellValue($this->cell(1, $row), $addressLine);
                $sheet->getStyle($this->range(1, $row, $totalCols, $row))->applyFromArray([
                    'font' => ['size' => 9],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                if ($contactLine === '') {
                    $sheet->getStyle($this->range(1, $row, $totalCols, $row))->applyFromArray([
                        'borders' => ['bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '0F172A']]],
                    ]);
                }
                $sheet->getRowDimension($row)->setRowHeight(16);
            }

            if ($contactLine !== '') {
                if ($addressLine !== '') {
                    $row++;
                }
                $sheet->mergeCells($this->range(1, $row, $totalCols, $row));
                $sheet->setCellValue($this->cell(1, $row), $contactLine);
                $sheet->getStyle($this->range(1, $row, $totalCols, $row))->applyFromArray([
                    'font' => ['size' => 9],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '0F172A']]],
                ]);
                $sheet->getRowDimension($row)->setRowHeight(18);
            }

            $leftBox = $school->resolvedLogoBox('left');
            $leftLogoTmp = $this->createTempImageFromBase64($leftBox['data_uri'] ?? null);
            if ($leftLogoTmp) {
                $drawingLeft = new Drawing();
                $drawingLeft->setName('Logo Kiri');
                $drawingLeft->setPath($leftLogoTmp);
                $drawingLeft->setCoordinates($this->cell(1, $kopStartRow));
                $drawingLeft->setOffsetX(8);
                $drawingLeft->setOffsetY(2);
                $drawingLeft->setHeight($leftBox['height']);
                $drawingLeft->setWorksheet($sheet);
            }

            $rightBox = $school->resolvedLogoBox('right');
            $rightLogoTmp = $this->createTempImageFromBase64($rightBox['data_uri'] ?? null);
            if ($rightLogoTmp) {
                $drawingRight = new Drawing();
                $drawingRight->setName('Logo Kanan');
                $drawingRight->setPath($rightLogoTmp);
                $drawingRight->setCoordinates($this->cell(max(1, $totalCols - 1), $kopStartRow));
                $drawingRight->setOffsetX(4);
                $drawingRight->setOffsetY(2);
                $drawingRight->setHeight($rightBox['height']);
                $drawingRight->setWorksheet($sheet);
            }

            $row += 2;
        }

        $sheet->mergeCells($this->range(1, $row, $totalCols, $row));
        $sheet->setCellValue($this->cell(1, $row), $docTitle);
        $sheet->getStyle($this->cell(1, $row))->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $row++;

        $sheet->mergeCells($this->range(1, $row, $totalCols, $row));
        $sheet->setCellValue($this->cell(1, $row), $docSubtitle);
        $sheet->getStyle($this->cell(1, $row))->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $row += 2;

        $midCol = max(4, (int) floor($totalCols / 2) + 1);

        $metaLeft = [
            ['Mata Pelajaran', ': ' . ($teachingClass->subject->name ?? '-')],
            ['Kelas / Tingkat', ': ' . $teachingClass->class_name . ' (Kelas ' . $teachingClass->grade_level . ')'],
            ['Guru Pengampu', ': ' . ($teachingClass->teacher->name ?? '-')],
        ];
        $metaRight = [
            ['Tahun Ajaran', ': ' . ($teachingClass->academicYear->year_name ?? '-') . ' (' . ($teachingClass->academicYear->semester ?? '-') . ')'],
            ['KKM / KKTP', ': ' . $teachingClass->effective_kktp],
            ['Wali Kelas', ': ' . $teachingClass->homeroom_teacher_name],
        ];

        for ($i = 0; $i < 3; $i++) {
            $sheet->mergeCells($this->range(1, $row, 2, $row));
            $sheet->setCellValue($this->cell(1, $row), $metaLeft[$i][0]);
            $sheet->getStyle($this->cell(1, $row))->getFont()->setBold(true);

            $sheet->mergeCells($this->range(3, $row, max(3, $midCol - 1), $row));
            $sheet->setCellValue($this->cell(3, $row), $metaLeft[$i][1]);

            $rightLabelEnd = min($totalCols - 1, $midCol + 1);
            $sheet->mergeCells($this->range($midCol, $row, $rightLabelEnd, $row));
            $sheet->setCellValue($this->cell($midCol, $row), $metaRight[$i][0]);
            $sheet->getStyle($this->cell($midCol, $row))->getFont()->setBold(true);

            $rightValStart = min($totalCols, $rightLabelEnd + 1);
            if ($rightValStart <= $totalCols) {
                $sheet->mergeCells($this->range($rightValStart, $row, $totalCols, $row));
                $sheet->setCellValue($this->cell($rightValStart, $row), $metaRight[$i][1]);
            }
            $row++;
        }

        return $row + 1;
    }

    /**
     * Render blok Titimangsa, Tanda Tangan + NIP Wali Kelas, Guru Mapel, dan opsional Kepala Sekolah.
     */
    protected function renderSignatureBlock(
        Worksheet $sheet,
        SchoolSetting $school,
        TeachingClass $teachingClass,
        int $startRow,
        int $totalCols,
        array $options
    ): void {
        $row = $startRow + 2;
        $totalCols = max(6, $totalCols);

        $leftStart = 1;
        $leftEnd = max(3, (int) floor($totalCols * 0.4));
        $rightStart = max($leftEnd + 2, $totalCols - max(2, (int) floor($totalCols * 0.4)) + 1);
        if ($rightStart > $totalCols) {
            $rightStart = max($leftEnd + 1, $totalCols - 2);
        }
        $rightEnd = $totalCols;

        // Baris 1: Mengetahui vs Titimangsa
        $sheet->mergeCells($this->range($leftStart, $row, $leftEnd, $row));
        $sheet->setCellValue($this->cell($leftStart, $row), 'Mengetahui,');
        $sheet->mergeCells($this->range($rightStart, $row, $rightEnd, $row));
        $sheet->setCellValue($this->cell($rightStart, $row), $options['titimangsa']);

        // Baris 2: Jabatan Wali Kelas vs Guru Mapel
        $row++;
        $sheet->mergeCells($this->range($leftStart, $row, $leftEnd, $row));
        $sheet->setCellValue($this->cell($leftStart, $row), 'Wali Kelas ' . $teachingClass->class_name);
        $sheet->mergeCells($this->range($rightStart, $row, $rightEnd, $row));
        $sheet->setCellValue($this->cell($rightStart, $row), 'Guru Mata Pelajaran');

        // Ruang tanda tangan basah (menimpa baris jabatan di atas & nama bergaris bawah di bawah)
        if ($options['show_digital_signature'] ?? true) {
            $wkNorm = SignatureImageHelper::normalizeInk($teachingClass->homeroom_teacher_signature);
            $wkImg = $this->createTempImageFromBase64($wkNorm['data_uri'] ?? null);
            if ($wkImg) {
                $leftAnchor = max($leftStart, (int) floor(($leftStart + $leftEnd) / 2));
                $drawing = new Drawing();
                $drawing->setPath($wkImg);
                $drawing->setHeight(98);
                $drawing->setCoordinates($this->cell($leftAnchor, $row));
                $drawing->setOffsetY(2);
                $drawing->setWorksheet($sheet);
            }

            $guruNorm = SignatureImageHelper::normalizeInk($teachingClass->teacher?->signature_data);
            $guruImg = $this->createTempImageFromBase64($guruNorm['data_uri'] ?? null);
            if ($guruImg) {
                $rightAnchor = max($rightStart, (int) floor(($rightStart + $rightEnd) / 2) - ($rightEnd - $rightStart >= 3 ? 1 : 0));
                $drawing = new Drawing();
                $drawing->setPath($guruImg);
                $drawing->setHeight(98);
                $drawing->setCoordinates($this->cell($rightAnchor, $row));
                $drawing->setOffsetY(2);
                $drawing->setWorksheet($sheet);
            }
        }

        $nameRow = $row + 4;
        $sheet->mergeCells($this->range($leftStart, $nameRow, $leftEnd, $nameRow));
        $sheet->setCellValue($this->cell($leftStart, $nameRow), $teachingClass->homeroom_teacher_name ?: '....................................');
        $sheet->mergeCells($this->range($rightStart, $nameRow, $rightEnd, $nameRow));
        $sheet->setCellValue($this->cell($rightStart, $nameRow), $teachingClass->teacher->name ?? '....................................');

        $sheet->getStyle($this->range($leftStart, $nameRow, $leftEnd, $nameRow))->getFont()->setBold(true)->setUnderline(true);
        $sheet->getStyle($this->range($rightStart, $nameRow, $rightEnd, $nameRow))->getFont()->setBold(true)->setUnderline(true);

        $nipRow = $nameRow + 1;
        $sheet->mergeCells($this->range($leftStart, $nipRow, $leftEnd, $nipRow));
        $sheet->setCellValue($this->cell($leftStart, $nipRow), 'NIP. ' . ($teachingClass->homeroom_teacher_nip ?: '-'));
        $sheet->mergeCells($this->range($rightStart, $nipRow, $rightEnd, $nipRow));
        $sheet->setCellValue($this->cell($rightStart, $nipRow), 'NIP. ' . ($teachingClass->teacher->nip ?: '-'));

        $sheet->getStyle($this->range(1, $startRow + 2, $totalCols, $nipRow))
            ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        if ($options['show_headmaster'] ?? false) {
            $hmRow = $nipRow + 2;
            $sheet->mergeCells($this->range(1, $hmRow, $totalCols, $hmRow));
            $sheet->setCellValue($this->cell(1, $hmRow), 'Mengetahui / Mengesahkan,');
            $hmRow++;
            $sheet->mergeCells($this->range(1, $hmRow, $totalCols, $hmRow));
            $sheet->setCellValue($this->cell(1, $hmRow), 'Kepala ' . $school->school_name);

            if ($options['show_digital_signature'] ?? true) {
                $hmNorm = SignatureImageHelper::normalizeInk($school->headmaster_signature);
                $hmImg = $this->createTempImageFromBase64($hmNorm['data_uri'] ?? null);
                if ($hmImg) {
                    $drawing = new Drawing();
                    $drawing->setPath($hmImg);
                    $drawing->setHeight(98);
                    $drawing->setCoordinates($this->cell(max(1, (int) floor($totalCols / 2)), $hmRow));
                    $drawing->setOffsetY(2);
                    $drawing->setWorksheet($sheet);
                }
            }

            $hmNameRow = $hmRow + 4;
            $sheet->mergeCells($this->range(1, $hmNameRow, $totalCols, $hmNameRow));
            $sheet->setCellValue($this->cell(1, $hmNameRow), $school->headmaster_name ?: '....................................');
            $sheet->getStyle($this->cell(1, $hmNameRow))->getFont()->setBold(true)->setUnderline(true);

            $hmNipRow = $hmNameRow + 1;
            $sheet->mergeCells($this->range(1, $hmNipRow, $totalCols, $hmNipRow));
            $sheet->setCellValue($this->cell(1, $hmNipRow), 'NIP. ' . ($school->headmaster_nip ?: '-'));

            $sheet->getStyle($this->range(1, $nipRow + 2, $totalCols, $hmNipRow))
                ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
    }

    protected function styleTableHeader(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '334155']],
            ],
        ]);
    }

    protected function styleTableBody(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['size' => 9.5],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '64748B']],
            ],
        ]);
    }

    public function populateJournalSheet(Worksheet $sheet, TeachingClass $teachingClass, SchoolSetting $school, array $options, array $input = []): void
    {
        $sheet->setTitle('Jurnal Harian');
        $this->applyPageSetup($sheet, $options);

        $query = DailyJournal::query()
            ->where('teaching_class_id', $teachingClass->id)
            ->orderBy('journal_date')
            ->orderBy('lesson_hours');

        $periodLabel = $teachingClass->academicYear->full_label;
        if (! empty($input['month']) && ! empty($input['year'])) {
            $m = (int) $input['month'];
            $y = (int) $input['year'];
            $query->whereYear('journal_date', $y)->whereMonth('journal_date', $m);
            $periodLabel = IndonesianDate::monthName($m) . ' ' . $y;
        }
        $journals = $query->get();

        $totalCols = 8;
        $row = $this->renderOfficialHeader(
            $sheet,
            $school,
            $teachingClass,
            'JURNAL HARIAN PELAKSANAAN PEMBELAJARAN',
            'Periode: ' . $periodLabel,
            $totalCols,
            $options
        );

        $h1 = $row;
        $h2 = $row + 1;

        $headers = [
            1 => 'No',
            2 => 'Tanggal',
            3 => 'Jam Pelajaran Ke',
            4 => 'Kegiatan / Materi Pembelajaran',
            7 => 'Catatan',
            8 => 'Paraf',
        ];
        foreach ($headers as $c => $label) {
            $sheet->mergeCells($this->range($c, $h1, $c, $h2));
            $sheet->setCellValue($this->cell($c, $h1), $label);
        }
        $sheet->mergeCells($this->range(5, $h1, 6, $h1));
        $sheet->setCellValue($this->cell(5, $h1), 'Jumlah Murid');
        $sheet->setCellValue($this->cell(5, $h2), 'Hadir');
        $sheet->setCellValue($this->cell(6, $h2), 'Tidak Hadir');

        $this->styleTableHeader($sheet, $this->range(1, $h1, $totalCols, $h2));

        $widths = [1 => 6, 2 => 20, 3 => 16, 4 => 45, 5 => 12, 6 => 13, 7 => 32, 8 => 15];
        foreach ($widths as $c => $w) {
            $sheet->getColumnDimension($this->col($c))->setWidth($w);
        }

        $dataStart = $h2 + 1;
        $curr = $dataStart;

        if ($journals->isEmpty()) {
            $sheet->mergeCells($this->range(1, $curr, $totalCols, $curr));
            $sheet->setCellValue($this->cell(1, $curr), 'Belum ada data Jurnal Harian.');
            $this->styleTableBody($sheet, $this->range(1, $curr, $totalCols, $curr));
            $sheet->getStyle($this->cell(1, $curr))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $curr++;
        } else {
            foreach ($journals as $idx => $journal) {
                $sheet->setCellValue($this->cell(1, $curr), $idx + 1);
                $sheet->setCellValue($this->cell(2, $curr), IndonesianDate::formatWithDay($journal->journal_date));
                $sheet->setCellValue($this->cell(3, $curr), $journal->lesson_hours);
                $sheet->setCellValue($this->cell(4, $curr), $journal->activity_material);
                $sheet->setCellValue($this->cell(5, $curr), $journal->present_count);
                $sheet->setCellValue($this->cell(6, $curr), $journal->absent_count);
                $noteText = trim(($journal->notes ?? '') . ($journal->attendance_breakdown ? ' (' . $journal->attendance_breakdown . ')' : ''));
                $sheet->setCellValue($this->cell(7, $curr), $noteText);

                $sheet->getRowDimension($curr)->setRowHeight(28);

                if ($options['show_journal_paraf'] ?? true) {
                    $parafData = $journal->signature_data ?: $teachingClass->teacher?->signature_data;
                    $parafNorm = SignatureImageHelper::normalizeInk($parafData);
                    $tmpParaf = $this->createTempImageFromBase64($parafNorm['data_uri'] ?? null);
                    if ($tmpParaf) {
                        $dr = new Drawing();
                        $dr->setPath($tmpParaf);
                        $dr->setHeight(34);
                        $dr->setCoordinates($this->cell(8, $curr));
                        $dr->setOffsetX(8);
                        $dr->setOffsetY(1);
                        $dr->setWorksheet($sheet);
                    } elseif (! empty($journal->signature_data)) {
                        $sheet->setCellValue($this->cell(8, $curr), 'Terparaf');
                    }
                }
                $curr++;
            }

            $dataEnd = $curr - 1;
            $this->styleTableBody($sheet, $this->range(1, $dataStart, $totalCols, $dataEnd));
            foreach ([1, 2, 3, 5, 6, 8] as $centerCol) {
                $sheet->getStyle($this->range($centerCol, $dataStart, $centerCol, $dataEnd))
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        $this->renderSignatureBlock($sheet, $school, $teachingClass, $curr, $totalCols, $options);
    }

    public function populateAttendanceMonthlySheet(Worksheet $sheet, TeachingClass $teachingClass, SchoolSetting $school, int $year, int $month, array $options): void
    {
        $monthLabel = IndonesianDate::monthName($month) . ' ' . $year;
        $sheet->setTitle(substr('Absensi ' . IndonesianDate::monthName($month), 0, 31));
        $this->applyPageSetup($sheet, $options);

        $matrix = $this->attendanceService->buildMonthlyMatrix($teachingClass, $year, $month);
        $daysInMonth = $matrix['days_in_month'];
        $onlyTeachingDaysOption = array_key_exists('only_teaching_days', $options)
            ? (bool) $options['only_teaching_days']
            : (bool) ($teachingClass->only_teaching_days ?? true);
        $filterDays = $onlyTeachingDaysOption && ! empty($matrix['has_teaching_days']);

        $activeDays = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $meta = $matrix['days_meta'][$d] ?? [];
            $hasData = false;
            if ($filterDays) {
                foreach ($matrix['rows'] as $row) {
                    if (! empty($row['days'][$d])) {
                        $hasData = true;
                        break;
                    }
                }
            }
            if (! $filterDays || ! empty($meta['is_teaching_day']) || $hasData) {
                $activeDays[] = $d;
            }
        }
        if (empty($activeDays)) {
            $activeDays = range(1, $daysInMonth);
        }
        $totalRenderedDays = count($activeDays);

        $fixedLeftCols = 3;
        $totalCols = $fixedLeftCols + $totalRenderedDays + 4; // No, Nama Lengkap, L/P, Active Days, Jml Hadir, S, I, A

        $row = $this->renderOfficialHeader(
            $sheet,
            $school,
            $teachingClass,
            'DAFTAR HADIR (ABSENSI) PESERTA DIDIK',
            'Bulan: ' . $monthLabel . ($filterDays ? ' (Pertemuan KBM Efektif)' : ''),
            $totalCols,
            $options
        );

        $h1 = $row;
        $h2 = $row + 1;

        $fixedLeft = [1 => 'No', 2 => 'Nama Lengkap', 3 => 'Jenis Kelamin'];

        foreach ($fixedLeft as $c => $lbl) {
            $sheet->mergeCells($this->range($c, $h1, $c, $h2));
            $sheet->setCellValue($this->cell($c, $h1), $lbl);
        }

        $dayStartCol = $fixedLeftCols + 1;
        $dayEndCol = $fixedLeftCols + $totalRenderedDays;
        $sheet->mergeCells($this->range($dayStartCol, $h1, $dayEndCol, $h1));
        $sheet->setCellValue($this->cell($dayStartCol, $h1), 'Bulan ' . $monthLabel . ($filterDays ? ' (Tanggal Pertemuan)' : ' (Tanggal)'));
        foreach ($activeDays as $idx => $d) {
            $c = $fixedLeftCols + 1 + $idx;
            $meta = $matrix['days_meta'][$d] ?? [];
            $isHol = $meta['is_holiday'] ?? false;
            $sheet->setCellValue($this->cell($c, $h2), $d);
            $sheet->getColumnDimension($this->col($c))->setWidth($totalRenderedDays <= 14 ? 5.2 : 3.8);
            if ($isHol) {
                $sheet->getStyle($this->cell($c, $h2))->getFont()->getColor()->setRGB('DC2626');
                $sheet->getStyle($this->cell($c, $h2))->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEE2E2');
            }
        }

        $hadirCol = $dayEndCol + 1;
        $sCol = $dayEndCol + 2;
        $iCol = $dayEndCol + 3;
        $aCol = $dayEndCol + 4;

        $sheet->mergeCells($this->range($hadirCol, $h1, $hadirCol, $h2));
        $sheet->setCellValue($this->cell($hadirCol, $h1), 'Jml Hadir');

        $sheet->mergeCells($this->range($sCol, $h1, $aCol, $h1));
        $sheet->setCellValue($this->cell($sCol, $h1), 'Ketidakhadiran');
        $sheet->setCellValue($this->cell($sCol, $h2), 'S');
        $sheet->setCellValue($this->cell($iCol, $h2), 'I');
        $sheet->setCellValue($this->cell($aCol, $h2), 'A');

        $this->styleTableHeader($sheet, $this->range(1, $h1, $totalCols, $h2));

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth($totalRenderedDays <= 14 ? 38 : 34);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension($this->col($hadirCol))->setWidth(9);
        $sheet->getColumnDimension($this->col($sCol))->setWidth(5.5);
        $sheet->getColumnDimension($this->col($iCol))->setWidth(5.5);
        $sheet->getColumnDimension($this->col($aCol))->setWidth(5.5);

        $dataStart = $h2 + 1;
        $curr = $dataStart;

        foreach ($matrix['rows'] as $r) {
            $sheet->setCellValue($this->cell(1, $curr), $r['no']);
            $sheet->setCellValue($this->cell(2, $curr), $r['student']->full_name);
            $sheet->setCellValue($this->cell(3, $curr), $r['student']->gender);

            foreach ($activeDays as $idx => $d) {
                $st = $r['days'][$d] ?? '';
                $meta = $matrix['days_meta'][$d] ?? [];
                $isHol = $meta['is_holiday'] ?? false;
                $c = $fixedLeftCols + 1 + $idx;
                $sheet->setCellValue($this->cell($c, $curr), $st ?: ($isHol ? '-' : ''));
                if ($st === 'd') {
                    $sheet->getStyle($this->cell($c, $curr))->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E0F2FE');
                } elseif ($st === 'a') {
                    $sheet->getStyle($this->cell($c, $curr))->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEE2E2');
                } elseif ($isHol && $st === '') {
                    $sheet->getStyle($this->cell($c, $curr))->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF2F2');
                    $sheet->getStyle($this->cell($c, $curr))->getFont()->getColor()->setRGB('94A3B8');
                }
            }

            $dayRange = $this->range($dayStartCol, $curr, $dayEndCol, $curr);
            // Rumus Excel Aktif: "." dan "d" sama-sama dihitung ke dalam Jumlah Hadir!
            $sheet->setCellValue($this->cell($hadirCol, $curr), "=COUNTIF({$dayRange},\".\")+COUNTIF({$dayRange},\"d\")");
            $sheet->setCellValue($this->cell($sCol, $curr), "=COUNTIF({$dayRange},\"s\")");
            $sheet->setCellValue($this->cell($iCol, $curr), "=COUNTIF({$dayRange},\"i\")");
            $sheet->setCellValue($this->cell($aCol, $curr), "=COUNTIF({$dayRange},\"a\")");
            $curr++;
        }

        if ($curr > $dataStart) {
            $dataEnd = $curr - 1;
            $this->styleTableBody($sheet, $this->range(1, $dataStart, $totalCols, $dataEnd));
            $sheet->getStyle($this->range(1, $dataStart, 1, $dataEnd))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($this->range(3, $dataStart, $totalCols, $dataEnd))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($this->range($hadirCol, $dataStart, $hadirCol, $dataEnd))->getFont()->setBold(true);
        }

        $sheet->mergeCells($this->range(1, $curr + 1, $totalCols, $curr + 1));
        $noteMsg = 'Keterangan: "." = Hadir | "d" = Dispen (dihitung Hadir) | "s" = Sakit | "i" = Izin | "a" = Alfa'
            . ($filterDays ? ' | Mode Tanggal KBM: Kolom di luar jadwal mengajar otomatis disembunyikan.' : ' | Kolom Merah = Hari Minggu / Libur');
        $sheet->setCellValue($this->cell(1, $curr + 1), $noteMsg);
        $sheet->getStyle($this->cell(1, $curr + 1))->getFont()->setItalic(true)->setSize(8.5);

        $nextRow = $curr + 1;
        if (! empty($matrix['events_in_month']) && $matrix['events_in_month']->isNotEmpty()) {
            $nextRow++;
            $eventNotes = [];
            foreach ($matrix['events_in_month'] as $ev) {
                $dLabel = 'Tgl ' . $ev->event_date->format('d');
                if ($ev->event_end_date && $ev->event_end_date->ne($ev->event_date)) {
                    $dLabel .= '–' . $ev->event_end_date->format('d');
                }
                $eventNotes[] = "{$dLabel}: {$ev->title} (" . ($ev->is_holiday ? 'Libur KBM' : 'Kegiatan') . ')';
            }
            $sheet->mergeCells($this->range(1, $nextRow, $totalCols, $nextRow));
            $sheet->setCellValue($this->cell(1, $nextRow), 'Agenda Sekolah: ' . implode(' | ', $eventNotes));
            $sheet->getStyle($this->cell(1, $nextRow))->getFont()->setItalic(true)->setSize(8.5)->getColor()->setRGB('475569');
        }

        $this->renderSignatureBlock($sheet, $school, $teachingClass, $nextRow + 1, $totalCols, $options);
    }

    public function populateAttendanceRecapSheet(Worksheet $sheet, TeachingClass $teachingClass, SchoolSetting $school, array $options): void
    {
        $sheet->setTitle('Rekap Absensi');
        $this->applyPageSetup($sheet, $options);

        $recap = $this->attendanceService->buildSemesterRecap($teachingClass);
        $totalCols = 11;

        $row = $this->renderOfficialHeader(
            $sheet,
            $school,
            $teachingClass,
            'REKAPITULASI KEHADIRAN PESERTA DIDIK',
            $teachingClass->academicYear->full_label . ' (Total Pertemuan: ' . $recap['total_active_dates'] . ' Hari)',
            $totalCols,
            $options
        );

        $h1 = $row;
        $h2 = $row + 1;

        $fixedHeaders = [1 => 'No', 2 => 'Nama Lengkap', 3 => 'L/P', 11 => '% Kehadiran'];

        foreach ($fixedHeaders as $c => $lbl) {
            $sheet->mergeCells($this->range($c, $h1, $c, $h2));
            $sheet->setCellValue($this->cell($c, $h1), $lbl);
        }

        $rincianStart = 4;
        $rincianEnd = 6;
        $sheet->mergeCells($this->range($rincianStart, $h1, $rincianEnd, $h1));
        $sheet->setCellValue($this->cell($rincianStart, $h1), 'Rincian Kehadiran');
        $sheet->setCellValue($this->cell($rincianStart, $h2), 'Hadir (.)');
        $sheet->setCellValue($this->cell($rincianStart + 1, $h2), 'Dispen (d)');
        $sheet->setCellValue($this->cell($rincianStart + 2, $h2), 'Jml Hadir');

        $abStart = 7;
        $abEnd = 10;
        $sheet->mergeCells($this->range($abStart, $h1, $abEnd, $h1));
        $sheet->setCellValue($this->cell($abStart, $h1), 'Jumlah Ketidakhadiran');
        $sheet->setCellValue($this->cell($abStart, $h2), 'Sakit');
        $sheet->setCellValue($this->cell($abStart + 1, $h2), 'Izin');
        $sheet->setCellValue($this->cell($abStart + 2, $h2), 'Alfa');
        $sheet->setCellValue($this->cell($abStart + 3, $h2), 'Total');

        $this->styleTableHeader($sheet, $this->range(1, $h1, $totalCols, $h2));

        $widths = [1 => 5, 2 => 34, 3 => 7, 4 => 10, 5 => 11, 6 => 11, 7 => 9, 8 => 9, 9 => 9, 10 => 10, 11 => 13];
        foreach ($widths as $c => $w) {
            $sheet->getColumnDimension($this->col($c))->setWidth($w);
        }

        $dataStart = $h2 + 1;
        $curr = $dataStart;
        foreach ($recap['rows'] as $r) {
            $sheet->setCellValue($this->cell(1, $curr), $r['no']);
            $sheet->setCellValue($this->cell(2, $curr), $r['student']->full_name);
            $sheet->setCellValue($this->cell(3, $curr), $r['student']->gender);
            $sheet->setCellValue($this->cell(4, $curr), $r['dot']);
            $sheet->setCellValue($this->cell(5, $curr), $r['dispen']);
            $sheet->setCellValue($this->cell(6, $curr), $r['present']);
            $sheet->setCellValue($this->cell(7, $curr), $r['sakit']);
            $sheet->setCellValue($this->cell(8, $curr), $r['izin']);
            $sheet->setCellValue($this->cell(9, $curr), $r['alfa']);
            $sheet->setCellValue($this->cell(10, $curr), $r['absent']);
            $sheet->setCellValue($this->cell(11, $curr), $r['percentage'] . '%');
            $curr++;
        }

        if ($curr > $dataStart) {
            $dataEnd = $curr - 1;
            $this->styleTableBody($sheet, $this->range(1, $dataStart, $totalCols, $dataEnd));
            $sheet->getStyle($this->range(1, $dataStart, 1, $dataEnd))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($this->range(3, $dataStart, $totalCols, $dataEnd))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $this->renderSignatureBlock($sheet, $school, $teachingClass, $curr, $totalCols, $options);
    }

    public function populateGradebookSheet(Worksheet $sheet, TeachingClass $teachingClass, SchoolSetting $school, array $options): void
    {
        $sheet->setTitle('Daftar Nilai');
        $this->applyPageSetup($sheet, $options);

        $gradebook = $this->gradeService->buildGradebookData($teachingClass, $this->attendanceService);
        $phCols = $gradebook['ph_columns'];
        $ntCols = $gradebook['nt_columns'];
        $w = $gradebook['weight'];
        $kktp = $gradebook['kktp'];

        $phCount = $phCols->count();
        $ntCount = $ntCols->count();
        $totalCols = 3 + $phCount + 1 + $ntCount + 4; // No, Nama, L/P, PH.., Kehadiran, NT.., STS, SAS, NA, Ketuntasan

        $subtitle = sprintf(
            'Rumus NA: PH (%s%%) + Kehadiran (%s%%) + NT (%s%%) + STS (%s%%) + SAS (%s%%) = 100%%',
            rtrim(rtrim(number_format($w->weight_ph, 2), '0'), '.'),
            rtrim(rtrim(number_format($w->weight_attendance, 2), '0'), '.'),
            rtrim(rtrim(number_format($w->weight_nt, 2), '0'), '.'),
            rtrim(rtrim(number_format($w->weight_sts, 2), '0'), '.'),
            rtrim(rtrim(number_format($w->weight_sas, 2), '0'), '.')
        );
        if ($w->isAutoAttendance()) {
            $subtitle .= sprintf(' | Kehadiran Otomatis (Toleransi S+I: %dx)', (int) ($w->sick_leave_tolerance ?? 3));
        }

        $row = $this->renderOfficialHeader(
            $sheet,
            $school,
            $teachingClass,
            'DAFTAR NILAI & CAPAIAN KOMPETENSI PESERTA DIDIK',
            $subtitle,
            $totalCols,
            $options
        );

        $h1 = $row;
        $h2 = $row + 1;

        foreach ([1 => 'No', 2 => 'Nama Lengkap', 3 => 'Jenis Kelamin'] as $c => $lbl) {
            $sheet->mergeCells($this->range($c, $h1, $c, $h2));
            $sheet->setCellValue($this->cell($c, $h1), $lbl);
        }

        $cursor = 4;
        $phStartCol = null;
        $phEndCol = null;
        if ($phCount > 0) {
            $phStartCol = $cursor;
            $phEndCol = $cursor + $phCount - 1;
            $sheet->mergeCells($this->range($phStartCol, $h1, $phEndCol, $h1));
            $sheet->setCellValue($this->cell($phStartCol, $h1), 'Nilai Harian / Keaktifan / Karakter');
            foreach ($phCols as $col) {
                $sheet->setCellValue($this->cell($cursor, $h2), $col->label);
                $sheet->getColumnDimension($this->col($cursor))->setWidth(9);
                $cursor++;
            }
        }

        $attCol = $cursor++;
        $sheet->mergeCells($this->range($attCol, $h1, $attCol, $h2));
        $sheet->setCellValue($this->cell($attCol, $h1), 'Nilai Kehadiran');
        $sheet->getColumnDimension($this->col($attCol))->setWidth(12);

        $ntStartCol = null;
        $ntEndCol = null;
        if ($ntCount > 0) {
            $ntStartCol = $cursor;
            $ntEndCol = $cursor + $ntCount - 1;
            $sheet->mergeCells($this->range($ntStartCol, $h1, $ntEndCol, $h1));
            $sheet->setCellValue($this->cell($ntStartCol, $h1), 'Nilai Tugas');
            foreach ($ntCols as $col) {
                $sheet->setCellValue($this->cell($cursor, $h2), $col->label);
                $sheet->getColumnDimension($this->col($cursor))->setWidth(9);
                $cursor++;
            }
        }

        $stsCol = $cursor++;
        $sasCol = $cursor++;
        $naCol = $cursor++;
        $statusCol = $cursor;

        foreach ([
            $stsCol => ['Nilai STS', 10],
            $sasCol => ['Nilai SAS', 10],
            $naCol => ['NA (Nilai Akhir)', 13],
            $statusCol => ["Ketuntasan (KKTP {$kktp})", 16],
        ] as $c => [$lbl, $width]) {
            $sheet->mergeCells($this->range($c, $h1, $c, $h2));
            $sheet->setCellValue($this->cell($c, $h1), $lbl);
            $sheet->getColumnDimension($this->col($c))->setWidth($width);
        }

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(29);
        $sheet->getColumnDimension('C')->setWidth(11);

        $this->styleTableHeader($sheet, $this->range(1, $h1, $totalCols, $h2));

        $dataStart = $h2 + 1;
        $curr = $dataStart;

        foreach ($gradebook['rows'] as $r) {
            $sheet->setCellValue($this->cell(1, $curr), $r['no']);
            $sheet->setCellValue($this->cell(2, $curr), $r['student']->full_name);
            $sheet->setCellValue($this->cell(3, $curr), $r['student']->gender);

            $c = 4;
            foreach ($phCols as $col) {
                $val = $r['dynamic_scores'][(string) $col->id] ?? null;
                if ($val !== null) {
                    $sheet->setCellValue($this->cell($c, $curr), $val);
                }
                $c++;
            }

            if ($r['attendance_score'] !== null) {
                $sheet->setCellValue($this->cell($attCol, $curr), $r['attendance_score']);
            }

            $c = $attCol + 1;
            foreach ($ntCols as $col) {
                $val = $r['dynamic_scores'][(string) $col->id] ?? null;
                if ($val !== null) {
                    $sheet->setCellValue($this->cell($c, $curr), $val);
                }
                $c++;
            }

            if ($r['sts_score'] !== null) {
                $sheet->setCellValue($this->cell($stsCol, $curr), $r['sts_score']);
            }
            if ($r['sas_score'] !== null) {
                $sheet->setCellValue($this->cell($sasCol, $curr), $r['sas_score']);
            }

            // Rumus Excel aktif untuk NA (sel kosong dianggap 0 sesuai aturan A5)
            $phExpr = ($phCount > 0 && $phStartCol && $phEndCol)
                ? "(SUM(" . $this->range($phStartCol, $curr, $phEndCol, $curr) . ")/{$phCount})"
                : '0';
            $ntExpr = ($ntCount > 0 && $ntStartCol && $ntEndCol)
                ? "(SUM(" . $this->range($ntStartCol, $curr, $ntEndCol, $curr) . ")/{$ntCount})"
                : '0';

            $attCell = $this->cell($attCol, $curr);
            $stsCell = $this->cell($stsCol, $curr);
            $sasCell = $this->cell($sasCol, $curr);
            $naCell = $this->cell($naCol, $curr);
            $precision = (int) $w->rounding_precision;

            $formula = sprintf(
                '=ROUND((%s*%s/100)+(%s*%s/100)+(%s*%s/100)+(%s*%s/100)+(%s*%s/100),%d)',
                $phExpr,
                $w->weight_ph,
                $attCell,
                $w->weight_attendance,
                $ntExpr,
                $w->weight_nt,
                $stsCell,
                $w->weight_sts,
                $sasCell,
                $w->weight_sas,
                $precision
            );

            $sheet->setCellValue($naCell, $formula);
            $sheet->setCellValue($this->cell($statusCol, $curr), "=IF({$naCell}>={$kktp},\"Tuntas\",\"Remedial\")");

            if (! $r['is_tuntas']) {
                $sheet->getStyle($this->range($naCol, $curr, $statusCol, $curr))->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                    'font' => ['bold' => true, 'color' => ['rgb' => '991B1B']],
                ]);
            } else {
                $sheet->getStyle($this->range($naCol, $curr, $statusCol, $curr))->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => '065F46']],
                ]);
            }

            $curr++;
        }

        if ($curr > $dataStart) {
            $dataEnd = $curr - 1;
            $this->styleTableBody($sheet, $this->range(1, $dataStart, $totalCols, $dataEnd));
            $sheet->getStyle($this->range(1, $dataStart, 1, $dataEnd))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($this->range(3, $dataStart, $totalCols, $dataEnd))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $this->renderSignatureBlock($sheet, $school, $teachingClass, $curr, $totalCols, $options);
    }

    public function exportJournal(TeachingClass $teachingClass, array $input = []): StreamedResponse
    {
        $teachingClass->loadMissing(['teacher', 'subject.kktps', 'academicYear']);
        $school = SchoolSetting::current();
        $options = $this->pdfService->normalizeOptions($input, $school, 'landscape', $teachingClass);

        $spreadsheet = new Spreadsheet();
        $this->populateJournalSheet($spreadsheet->getActiveSheet(), $teachingClass, $school, $options, $input);

        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $teachingClass->class_name);

        return $this->streamSpreadsheet($spreadsheet, "Jurnal_Harian_{$safeClass}.xlsx");
    }

    public function exportAttendanceMonthly(TeachingClass $teachingClass, int $year, int $month, array $input = []): StreamedResponse
    {
        $teachingClass->loadMissing(['teacher', 'subject.kktps', 'academicYear']);
        $school = SchoolSetting::current();
        $options = $this->pdfService->normalizeOptions($input, $school, 'landscape', $teachingClass);

        $spreadsheet = new Spreadsheet();
        $this->populateAttendanceMonthlySheet($spreadsheet->getActiveSheet(), $teachingClass, $school, $year, $month, $options);

        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $teachingClass->class_name);
        $mName = IndonesianDate::monthName($month);

        return $this->streamSpreadsheet($spreadsheet, "Absensi_{$safeClass}_{$mName}_{$year}.xlsx");
    }

    public function exportAttendanceRecap(TeachingClass $teachingClass, array $input = []): StreamedResponse
    {
        $teachingClass->loadMissing(['teacher', 'subject.kktps', 'academicYear']);
        $school = SchoolSetting::current();
        $options = $this->pdfService->normalizeOptions($input, $school, 'portrait', $teachingClass);

        $spreadsheet = new Spreadsheet();
        $this->populateAttendanceRecapSheet($spreadsheet->getActiveSheet(), $teachingClass, $school, $options);

        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $teachingClass->class_name);

        return $this->streamSpreadsheet($spreadsheet, "Rekap_Absensi_Semester_{$safeClass}.xlsx");
    }

    public function exportGradebook(TeachingClass $teachingClass, array $input = []): StreamedResponse
    {
        $teachingClass->loadMissing(['teacher', 'subject.kktps', 'academicYear']);
        $school = SchoolSetting::current();
        $options = $this->pdfService->normalizeOptions($input, $school, 'landscape', $teachingClass);

        $spreadsheet = new Spreadsheet();
        $this->populateGradebookSheet($spreadsheet->getActiveSheet(), $teachingClass, $school, $options);

        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $teachingClass->class_name);

        return $this->streamSpreadsheet($spreadsheet, "Daftar_Nilai_{$safeClass}.xlsx");
    }

    public function exportBundle(TeachingClass $teachingClass, int $year, int $month, array $input = []): StreamedResponse
    {
        $teachingClass->loadMissing(['teacher', 'subject.kktps', 'academicYear']);
        $school = SchoolSetting::current();
        $options = $this->pdfService->normalizeOptions($input, $school, 'landscape', $teachingClass);

        $spreadsheet = new Spreadsheet();
        $this->populateJournalSheet($spreadsheet->getActiveSheet(), $teachingClass, $school, $options, $input);

        $attSheet = $spreadsheet->createSheet();
        $this->populateAttendanceMonthlySheet($attSheet, $teachingClass, $school, $year, $month, $options);

        $recapSheet = $spreadsheet->createSheet();
        $this->populateAttendanceRecapSheet($recapSheet, $teachingClass, $school, $options);

        $gradeSheet = $spreadsheet->createSheet();
        $this->populateGradebookSheet($gradeSheet, $teachingClass, $school, $options);

        $spreadsheet->setActiveSheetIndex(0);
        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $teachingClass->class_name);

        return $this->streamSpreadsheet($spreadsheet, "Bundel_Administrasi_Lengkap_{$safeClass}.xlsx");
    }

    /**
     * Unduh Template Excel Daftar Murid untuk Kelas.
     */
    public function downloadStudentTemplate(TeachingClass $teachingClass): StreamedResponse
    {
        $spreadsheet = $this->buildStudentTemplateSpreadsheet($teachingClass->activeStudents()->get());
        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $teachingClass->class_name);

        return $this->streamSpreadsheet($spreadsheet, "Template_Murid_{$safeClass}.xlsx");
    }

    /**
     * Import Daftar Murid dari file Excel (.xlsx / .xls / .csv).
     * Mendukung format baru 5 kolom (No | NISN | NIS | Nama Lengkap | L/P)
     * maupun format lama 4 kolom (No | NIS / NISN | Nama Lengkap | L/P).
     */
    public function importStudents(TeachingClass $teachingClass, string $filePath, bool $replaceExisting = false): int
    {
        return $this->importStudentRows($filePath, $replaceExisting, $teachingClass->students(), [
            'school_class_id' => $teachingClass->school_class_id,
        ]);
    }

    /**
     * Unduh Template Excel Daftar Murid untuk Master Rombel (Admin).
     */
    public function downloadStudentTemplateForSchoolClass(SchoolClass $schoolClass): StreamedResponse
    {
        $spreadsheet = $this->buildStudentTemplateSpreadsheet($schoolClass->activeStudents()->get());
        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $schoolClass->name);

        return $this->streamSpreadsheet($spreadsheet, "Template_Murid_Rombel_{$safeClass}.xlsx");
    }

    /**
     * Import Daftar Murid dari file Excel (.xlsx / .xls / .csv) untuk Master Rombel (Admin).
     * Mendukung format baru 5 kolom (No | NISN | NIS | Nama Lengkap | L/P)
     * maupun format lama 4 kolom (No | NIS / NISN | Nama Lengkap | L/P).
     */
    public function importStudentsForSchoolClass(SchoolClass $schoolClass, string $filePath, bool $replaceExisting = false): int
    {
        return $this->importStudentRows($filePath, $replaceExisting, $schoolClass->students(), [
            'school_class_id' => $schoolClass->id,
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ClassStudent>  $students
     */
    protected function buildStudentTemplateSpreadsheet($students): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Daftar Murid');

        $headers = ['No', 'NISN', 'NIS', 'Nama Lengkap', 'Jenis Kelamin (L/P)'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($this->cell($i + 1, 1), $h);
        }
        $this->styleTableHeader($sheet, 'A1:E1');

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(34);
        $sheet->getColumnDimension('E')->setWidth(20);

        // Format kolom NISN & NIS sebagai Text (@) agar nol di depan tidak hilang di Excel
        $lastFormatRow = max(50, $students->count() + 10);
        $sheet->getStyle("B2:C{$lastFormatRow}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        if ($students->isNotEmpty()) {
            foreach ($students as $idx => $st) {
                $r = $idx + 2;
                $nisn = $st->nisn;
                $nis = $st->nis;
                if ($nisn === null && $nis === null && ! empty($st->nis_nisn)) {
                    $parsed = ClassStudent::parseCombinedNisNisn($st->nis_nisn);
                    $nisn = $parsed['nisn'];
                    $nis = $parsed['nis'];
                }

                $sheet->setCellValue("A{$r}", $idx + 1);
                $sheet->setCellValueExplicit("B{$r}", (string) ($nisn ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$r}", (string) ($nis ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValue("D{$r}", $st->full_name);
                $sheet->setCellValue("E{$r}", $st->gender);
            }
        } else {
            $sheet->setCellValue('A2', 1);
            $sheet->setCellValueExplicit('B2', '0137909837', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C2', '262707015', DataType::TYPE_STRING);
            $sheet->setCellValue('D2', 'Ahmad Fauzan Pratama');
            $sheet->setCellValue('E2', 'L');

            $sheet->setCellValue('A3', 2);
            $sheet->setCellValueExplicit('B3', '0131920440', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C3', '262707019', DataType::TYPE_STRING);
            $sheet->setCellValue('D3', 'Siti Aisyah Putri');
            $sheet->setCellValue('E3', 'P');
        }

        return $spreadsheet;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Relations\HasMany<ClassStudent, *>  $relation
     * @param  array<string, mixed>  $baseAttributes
     */
    protected function importStudentRows(string $filePath, bool $replaceExisting, $relation, array $baseAttributes): int
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $maxRow = $sheet->getHighestDataRow();
        $maxCol = max(5, Coordinate::columnIndexFromString($sheet->getHighestDataColumn()));

        $rows = [];
        for ($r = 1; $r <= $maxRow; $r++) {
            $vals = [];
            for ($c = 1; $c <= $maxCol; $c++) {
                $colL = Coordinate::stringFromColumnIndex($c);
                $raw = $sheet->getCell($colL.$r)->getValue();
                $vals[] = (is_float($raw) || is_int($raw)) ? sprintf('%.0f', $raw) : trim((string) $raw);
            }
            $rows[] = $vals;
        }

        $header = array_map(static fn (string $h): string => mb_strtoupper(trim($h)), $rows[0] ?? []);
        $isFiveColumn = isset($header[1], $header[2])
            && str_contains($header[1], 'NISN')
            && str_contains($header[2], 'NIS')
            && ! str_contains($header[1], '/');

        $imported = 0;

        DB::transaction(function () use ($relation, $baseAttributes, $rows, $replaceExisting, $isFiveColumn, &$imported) {
            if ($replaceExisting) {
                $relation->delete();
            }

            $nextOrder = (int) ($relation->max('order_number') ?? 0);

            foreach ($rows as $idx => $row) {
                if ($idx === 0) {
                    continue; // Header baris 1
                }

                if ($isFiveColumn) {
                    $fullName = trim((string) ($row[3] ?? ''));
                    if ($fullName === '' || strtolower($fullName) === 'nama lengkap') {
                        continue;
                    }

                    $orderNo = is_numeric($row[0] ?? null) ? (int) $row[0] : (++$nextOrder);
                    $nisn = ClassStudent::normalizeNisn($row[1] ?? null);
                    $nis = ClassStudent::normalizeNis($row[2] ?? null);
                    $rawGender = strtoupper(trim((string) ($row[4] ?? '')));
                    $gender = str_starts_with($rawGender, 'P') ? 'P' : 'L';
                    $combined = ClassStudent::composeNisNisn($nis, $nisn, null);
                } else {
                    $fullName = trim((string) ($row[2] ?? ''));
                    if ($fullName === '' || strtolower($fullName) === 'nama lengkap') {
                        continue;
                    }

                    $orderNo = is_numeric($row[0] ?? null) ? (int) $row[0] : (++$nextOrder);
                    $rawCombined = trim((string) ($row[1] ?? '')) ?: null;
                    $parsed = ClassStudent::parseCombinedNisNisn($rawCombined);
                    $nisn = $parsed['nisn'];
                    $nis = $parsed['nis'];
                    $combined = ClassStudent::composeNisNisn($nis, $nisn, $rawCombined);

                    $col3 = strtoupper(trim((string) ($row[3] ?? '')));
                    $col4 = strtoupper(trim((string) ($row[4] ?? '')));
                    if (str_starts_with($col3, 'L') || str_starts_with($col3, 'P')) {
                        $gender = str_starts_with($col3, 'P') ? 'P' : 'L';
                    } elseif (str_starts_with($col4, 'L') || str_starts_with($col4, 'P')) {
                        $gender = str_starts_with($col4, 'P') ? 'P' : 'L';
                    } else {
                        $gender = 'L';
                    }
                }

                ClassStudent::query()->create(array_merge($baseAttributes, [
                    'order_number' => $orderNo,
                    'nisn' => $nisn,
                    'nis' => $nis,
                    'nis_nisn' => $combined,
                    'full_name' => $fullName,
                    'gender' => $gender,
                    'is_active' => true,
                ]));
                $imported++;
            }
        });

        return $imported;
    }

    /**
     * Unduh Template Excel Nilai sesuai struktur kolom PH & NT dinamis kelas tersebut.
     */
    public function downloadGradeTemplate(TeachingClass $teachingClass): StreamedResponse
    {
        $teachingClass->ensureDefaultsInitialized();
        $phCols = $teachingClass->phColumns()->get();
        $ntCols = $teachingClass->ntColumns()->get();
        $students = $teachingClass->activeStudents()->get();
        $grades = $teachingClass->studentGrades()->get()->keyBy('class_student_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Nilai');

        $headers = ['No', 'ID_MURID', 'Nama Lengkap', 'L/P'];
        foreach ($phCols as $col) {
            $headers[] = $col->label;
        }
        $headers[] = 'Nilai Kehadiran';
        foreach ($ntCols as $col) {
            $headers[] = $col->label;
        }
        $headers[] = 'Nilai STS';
        $headers[] = 'Nilai SAS';

        foreach ($headers as $idx => $h) {
            $c = $idx + 1;
            $sheet->setCellValue($this->cell($c, 1), $h);
            $sheet->getColumnDimension($this->col($c))->setWidth($c === 3 ? 30 : ($c <= 4 ? 10 : 14));
        }
        $this->styleTableHeader($sheet, $this->range(1, 1, count($headers), 1));

        foreach ($students as $sIdx => $student) {
            $r = $sIdx + 2;
            $g = $grades->get($student->id);
            $dyn = $g?->dynamic_scores ?? [];

            $c = 1;
            $sheet->setCellValue($this->cell($c++, $r), $sIdx + 1);
            $sheet->setCellValue($this->cell($c++, $r), $student->id);
            $sheet->setCellValue($this->cell($c++, $r), $student->full_name);
            $sheet->setCellValue($this->cell($c++, $r), $student->gender);

            foreach ($phCols as $col) {
                $val = $dyn[(string) $col->id] ?? null;
                if ($val !== null && $val !== '') {
                    $sheet->setCellValue($this->cell($c, $r), (float) $val);
                }
                $c++;
            }

            if ($g?->attendance_score !== null) {
                $sheet->setCellValue($this->cell($c, $r), (float) $g->attendance_score);
            }
            $c++;

            foreach ($ntCols as $col) {
                $val = $dyn[(string) $col->id] ?? null;
                if ($val !== null && $val !== '') {
                    $sheet->setCellValue($this->cell($c, $r), (float) $val);
                }
                $c++;
            }

            if ($g?->sts_score !== null) {
                $sheet->setCellValue($this->cell($c, $r), (float) $g->sts_score);
            }
            $c++;

            if ($g?->sas_score !== null) {
                $sheet->setCellValue($this->cell($c, $r), (float) $g->sas_score);
            }
        }

        $safeClass = preg_replace('/[^A-Za-z0-9\-_]/', '_', $teachingClass->class_name);

        return $this->streamSpreadsheet($spreadsheet, "Template_Input_Nilai_{$safeClass}.xlsx");
    }

    /**
     * Import Nilai dari file Excel yang sesuai template dinamis kelas tersebut.
     */
    public function importGrades(TeachingClass $teachingClass, string $filePath): int
    {
        $teachingClass->ensureDefaultsInitialized();
        $phCols = $teachingClass->phColumns()->get()->values();
        $ntCols = $teachingClass->ntColumns()->get()->values();
        $students = $teachingClass->activeStudents()->get();
        $studentsById = $students->keyBy('id');
        $studentsByName = $students->keyBy(fn ($s) => mb_strtolower(trim($s->full_name)));

        $spreadsheet = IOFactory::load($filePath);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        $preparedImports = [];
        $payloadDynamicByStudent = [];

        foreach ($rows as $idx => $row) {
            if ($idx === 0) {
                continue;
            }

            $rawId = isset($row[1]) && is_numeric($row[1]) ? (int) $row[1] : null;
            $rawName = mb_strtolower(trim((string) ($row[2] ?? '')));

            $student = ($rawId && $studentsById->has($rawId))
                ? $studentsById->get($rawId)
                : ($rawName !== '' ? $studentsByName->get($rawName) : null);

            if (! $student) {
                continue;
            }

            $cursor = 4;
            $dyn = [];
            foreach ($phCols as $col) {
                $cellVal = $row[$cursor++] ?? null;
                $dyn[(string) $col->id] = ($cellVal !== null && $cellVal !== '' && is_numeric($cellVal))
                    ? max(0, min(100, (float) $cellVal))
                    : null;
            }

            $rawAtt = $row[$cursor++] ?? null;
            $attScore = ($rawAtt !== null && $rawAtt !== '' && is_numeric($rawAtt))
                ? max(0, min(100, (float) $rawAtt))
                : null;

            foreach ($ntCols as $col) {
                $cellVal = $row[$cursor++] ?? null;
                $dyn[(string) $col->id] = ($cellVal !== null && $cellVal !== '' && is_numeric($cellVal))
                    ? max(0, min(100, (float) $cellVal))
                    : null;
            }

            $rawSts = $row[$cursor++] ?? null;
            $stsScore = ($rawSts !== null && $rawSts !== '' && is_numeric($rawSts))
                ? max(0, min(100, (float) $rawSts))
                : null;

            $rawSas = $row[$cursor++] ?? null;
            $sasScore = ($rawSas !== null && $rawSas !== '' && is_numeric($rawSas))
                ? max(0, min(100, (float) $rawSas))
                : null;

            $payloadDynamicByStudent[$student->id] = $dyn;
            $preparedImports[] = [
                'student_id' => $student->id,
                'attendance_score' => $attScore,
                'sts_score' => $stsScore,
                'sas_score' => $sasScore,
                'dynamic_scores' => $dyn,
            ];
        }

        $this->gradeService->assertNoDuplicateScoredPhDates($teachingClass, $phCols, $payloadDynamicByStudent);

        $updated = 0;
        DB::transaction(function () use ($teachingClass, $preparedImports, &$updated) {
            foreach ($preparedImports as $item) {
                StudentGrade::query()->updateOrCreate(
                    [
                        'teaching_class_id' => $teachingClass->id,
                        'class_student_id' => $item['student_id'],
                    ],
                    [
                        'attendance_score' => $item['attendance_score'],
                        'sts_score' => $item['sts_score'],
                        'sas_score' => $item['sas_score'],
                        'dynamic_scores' => $item['dynamic_scores'],
                    ]
                );
                $updated++;
            }
        });

        $this->gradeService->recalculateClass($teachingClass);

        return $updated;
    }

    /**
     * Ekspor Master Jadwal Pelajaran Sekolah menjadi 1 sheet poster (.xlsx)
     * lengkap dengan dukungan 1 Shift maupun 2 Shift berdampingan serta panel legenda kanan.
     */
    public function exportMasterScheduleExcel(
        AcademicYear $academicYear,
        ?\App\Services\SchoolScheduleService $scheduleService = null,
        bool $blankTemplate = false,
        array $options = []
    ): StreamedResponse {
        $scheduleService ??= app(\App\Services\SchoolScheduleService::class);
        $templateShiftMode = in_array(($options['shift_mode'] ?? null), ['single', 'double'], true)
            ? $options['shift_mode']
            : null;
        $exportData = $scheduleService->getMasterExportData($academicYear, null, $blankTemplate, $templateShiftMode);
        $school = \App\Models\SchoolSetting::current();

        $shift1 = $exportData['shift1'];
        $shift2 = $exportData['shift2'];
        $isTwoShift = (bool) ($exportData['is_two_shift'] ?? false);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jadwal Pelajaran');
        $sheet->setShowGridlines(true);

        $shift1Width = 3 + max(1, count($shift1['flat_classes'] ?? []));
        $shift2Width = $isTwoShift ? (3 + max(1, count($shift2['flat_classes'] ?? []))) : 0;

        $shift1StartCol = 1;
        $colCursor = $shift1StartCol + $shift1Width;

        $shift2StartCol = null;
        if ($isTwoShift) {
            $spacer1Col = $colCursor;
            $sheet->getColumnDimension($this->col($spacer1Col))->setWidth(2.0);
            $shift2StartCol = $spacer1Col + 1;
            $colCursor = $shift2StartCol + $shift2Width;
        }

        $spacerLegendCol = $colCursor;
        $sheet->getColumnDimension($this->col($spacerLegendCol))->setWidth(2.2);
        $legendStartCol = $spacerLegendCol + 1;
        $totalCols = $legendStartCol + 2;

        // Lebar kolom untuk setiap blok shift dan panel legenda kanan
        $this->applyMasterScheduleShiftColumnWidths($sheet, $shift1StartCol, max(1, count($shift1['flat_classes'] ?? [])));
        if ($isTwoShift && $shift2StartCol !== null) {
            $this->applyMasterScheduleShiftColumnWidths($sheet, $shift2StartCol, max(1, count($shift2['flat_classes'] ?? [])));
        }
        $sheet->getColumnDimension($this->col($legendStartCol))->setWidth(5.8);
        $sheet->getColumnDimension($this->col($legendStartCol + 1))->setWidth(24.5);
        $sheet->getColumnDimension($this->col($legendStartCol + 2))->setWidth(18.0);

        // Kop Header Poster (Baris 1-4)
        $titleStartCol = min(3, $totalCols);
        $titleEndCol = max($titleStartCol, $totalCols - 2);
        $kopLines = [
            1 => ['text' => 'JADWAL PELAJARAN', 'size' => 12, 'bold' => true, 'italic' => false, 'height' => 17],
            2 => ['text' => 'SEMESTER ' . strtoupper((string) ($academicYear->semester ?: 'GANJIL')), 'size' => 10.5, 'bold' => true, 'italic' => false, 'height' => 15],
            3 => ['text' => 'TAHUN PELAJARAN ' . ((string) ($academicYear->year_name ?: '-')), 'size' => 10.5, 'bold' => true, 'italic' => false, 'height' => 15],
            4 => ['text' => strtoupper((string) ($school->school_name ?: 'SMP NEGERI 2 LEMAHABANG')) . ' - Jadwal Pelajaran Sekolah', 'size' => 9, 'bold' => true, 'italic' => true, 'height' => 14],
        ];
        foreach ($kopLines as $rNum => $cfg) {
            $sheet->getRowDimension($rNum)->setRowHeight($cfg['height']);
            if ($titleEndCol > $titleStartCol) {
                $sheet->mergeCells($this->range($titleStartCol, $rNum, $titleEndCol, $rNum));
            }
            $coord = $this->cell($titleStartCol, $rNum);
            $sheet->setCellValue($coord, $cfg['text']);
            $sheet->getStyle($coord)->applyFromArray([
                'font' => ['name' => 'Arial', 'size' => $cfg['size'], 'bold' => $cfg['bold'], 'italic' => $cfg['italic']],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ]);
        }

        // Logo Kiri & Logo Kanan
        $leftLogoPath = $this->createTempImageFromBase64($school->resolvedLogoBox('left')['data_uri'] ?? null);
        if ($leftLogoPath) {
            $drawingLeft = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
            $drawingLeft->setPath($leftLogoPath);
            $drawingLeft->setCoordinates('A1');
            $drawingLeft->setHeight(48);
            $drawingLeft->setOffsetX(4);
            $drawingLeft->setOffsetY(2);
            $drawingLeft->setWorksheet($sheet);
        }

        $rightLogoPath = $this->createTempImageFromBase64($school->resolvedLogoBox('right')['data_uri'] ?? null);
        if ($rightLogoPath) {
            $drawingRight = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
            $drawingRight->setPath($rightLogoPath);
            $drawingRight->setCoordinates($this->cell(max(1, $totalCols - 1), 1));
            $drawingRight->setHeight(48);
            $drawingRight->setOffsetX(4);
            $drawingRight->setOffsetY(2);
            $drawingRight->setWorksheet($sheet);
        }

        $sheet->getRowDimension(5)->setRowHeight(6);

        $matrixStartRow = 6;
        if ($isTwoShift && $shift2StartCol !== null) {
            $sheet->getRowDimension(6)->setRowHeight(16);
            $this->writeMasterScheduleBannerCell($sheet, $shift1StartCol, $shift1StartCol + $shift1Width - 1, 6, 'SHIFT 1 (PAGI)', 'E2E8F0');
            $this->writeMasterScheduleBannerCell($sheet, $shift2StartCol, $shift2StartCol + $shift2Width - 1, 6, 'SHIFT 2 (SIANG)', 'E0F2FE');
            $this->writeMasterScheduleBannerCell($sheet, $legendStartCol, $legendStartCol + 2, 6, 'KODE GURU, PIKET & WALI KELAS', 'E2E8F0');
            $matrixStartRow = 7;
        }

        // Tulis Blok Shift 1 dan (jika 2 Shift) Blok Shift 2 di sebelah kanan Shift 1
        $lastShift1Row = $this->writeMasterScheduleShiftBlock($sheet, $shift1, $shift1StartCol, $matrixStartRow, $blankTemplate);
        $lastShift2Row = $matrixStartRow;
        if ($isTwoShift && $shift2StartCol !== null) {
            $lastShift2Row = $this->writeMasterScheduleShiftBlock($sheet, $shift2, $shift2StartCol, $matrixStartRow, $blankTemplate);
        }

        // Tulis Panel Legenda Kanan (Kode Guru, Guru Piket, Wali Kelas, & TTD Kepsek)
        $lastLegendRow = $this->writeMasterScheduleLegendPanel($sheet, $exportData, $legendStartCol, $matrixStartRow, $blankTemplate, $school, $options);

        $maxContentRow = max($lastShift1Row, $lastShift2Row, $lastLegendRow);
        $sheet->getPageSetup()
            ->setOrientation($isTwoShift ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_FOLIO)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(1);
        $sheet->getPageSetup()->setPrintArea($this->range(1, 1, $totalCols, $maxContentRow));
        $sheet->getPageMargins()->setTop(0.25)->setBottom(0.25)->setLeft(0.25)->setRight(0.25);

        $prefix = $blankTemplate
            ? ($templateShiftMode === 'single'
                ? 'Template_Master_Jadwal_1_Shift_'
                : ($templateShiftMode === 'double' ? 'Template_Master_Jadwal_2_Shift_' : 'Template_Master_Jadwal_'))
            : 'Master_Jadwal_Pelajaran_';
        $filename = $prefix . \Illuminate\Support\Str::slug(($academicYear->year_name ?: '') . '_' . ($academicYear->semester ?: 'semester'), '_') . '.xlsx';

        return $this->streamSpreadsheet($spreadsheet, $filename);
    }

    protected function applyMasterScheduleShiftColumnWidths(Worksheet $sheet, int $startCol, int $classCount): void
    {
        $sheet->getColumnDimension($this->col($startCol))->setWidth(3.8);
        $sheet->getColumnDimension($this->col($startCol + 1))->setWidth(4.0);
        $sheet->getColumnDimension($this->col($startCol + 2))->setWidth(11.5);
        for ($i = 0; $i < $classCount; $i++) {
            $sheet->getColumnDimension($this->col($startCol + 3 + $i))->setWidth(4.4);
        }
    }

    protected function writeMasterScheduleBannerCell(Worksheet $sheet, int $startCol, int $endCol, int $row, string $label, string $fillHex): void
    {
        if ($endCol > $startCol) {
            $sheet->mergeCells($this->range($startCol, $row, $endCol, $row));
        }
        $sheet->setCellValue($this->cell($startCol, $row), $label);
        $sheet->getStyle($this->range($startCol, $row, $endCol, $row))->applyFromArray([
            'font' => ['name' => 'Arial', 'size' => 9, 'bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => $fillHex]],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);
    }

    protected function writeMasterScheduleShiftBlock(
        Worksheet $sheet,
        array $shiftData,
        int $startCol,
        int $startRow,
        bool $blankTemplate
    ): int {
        $groups = $shiftData['groups'] ?? [];
        $flatClasses = $shiftData['flat_classes'] ?? [];
        $totalClassCols = max(1, count($flatClasses));
        $endCol = $startCol + 2 + $totalClassCols;

        $hdrRow1 = $startRow;
        $hdrRow2 = $startRow + 1;
        $sheet->getRowDimension($hdrRow1)->setRowHeight(15);
        $sheet->getRowDimension($hdrRow2)->setRowHeight(14);

        foreach ([0 => 'HARI', 1 => 'JP KE', 2 => 'WAKTU'] as $offset => $title) {
            $c = $startCol + $offset;
            $sheet->mergeCells($this->range($c, $hdrRow1, $c, $hdrRow2));
            $sheet->setCellValue($this->cell($c, $hdrRow1), $title);
        }

        if (empty($groups)) {
            $sheet->setCellValue($this->cell($startCol + 3, $hdrRow1), 'KELAS');
            $sheet->setCellValue($this->cell($startCol + 3, $hdrRow2), '-');
        } else {
            $colCursor = $startCol + 3;
            foreach ($groups as $grp) {
                $clsList = $grp['classes'] ?? [];
                $span = count($clsList);
                if ($span === 0) {
                    continue;
                }
                if ($span > 1) {
                    $sheet->mergeCells($this->range($colCursor, $hdrRow1, $colCursor + $span - 1, $hdrRow1));
                }
                $sheet->setCellValue($this->cell($colCursor, $hdrRow1), $grp['grade_label'] ?? 'KELAS');
                foreach ($clsList as $clsMeta) {
                    $sheet->setCellValue($this->cell($colCursor, $hdrRow2), $clsMeta['section'] ?? $clsMeta['code']);
                    $colCursor++;
                }
            }
        }

        $sheet->getStyle($this->range($startCol, $hdrRow1, $endCol, $hdrRow2))->applyFromArray([
            'font' => ['name' => 'Arial', 'size' => 8, 'bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9D9D9']],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                'outline' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $currRow = $hdrRow2 + 1;
        $days = $shiftData['days'] ?? [];

        foreach ($days as $day) {
            $slots = $day['slots'] ?? [];
            if (empty($slots)) {
                continue;
            }
            $dayStartRow = $currRow;

            foreach ($slots as $slot) {
                if ((int) $sheet->getRowDimension($currRow)->getRowHeight() <= 0) {
                    $sheet->getRowDimension($currRow)->setRowHeight(13.5);
                }

                $sheet->setCellValueExplicit(
                    $this->cell($startCol + 1, $currRow),
                    (string) ($slot['jp_label'] ?? ''),
                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
                $sheet->setCellValue($this->cell($startCol + 2, $currRow), (string) ($slot['time_range'] ?? ''));

                if (! empty($groups)) {
                    $colCursor = $startCol + 3;
                    foreach ($groups as $gIdx => $grp) {
                        $clsList = $grp['classes'] ?? [];
                        $span = count($clsList);
                        if ($span === 0) {
                            continue;
                        }
                        $grpCell = $slot['group_cells'][$gIdx] ?? null;

                        if ($grpCell && ! empty($grpCell['is_activity'])) {
                            if ($span > 1) {
                                $sheet->mergeCells($this->range($colCursor, $currRow, $colCursor + $span - 1, $currRow));
                            }
                            $actName = (string) ($grpCell['activity_name'] ?? '');
                            $sheet->setCellValue($this->cell($colCursor, $currRow), $actName);
                            $actStyle = [
                                'font' => ['name' => 'Arial', 'size' => 7.5, 'bold' => true, 'italic' => true],
                                'alignment' => [
                                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                                ],
                            ];
                            if (! empty($grpCell['is_highlighted'])) {
                                $actStyle['fill'] = ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']];
                            }
                            $sheet->getStyle($this->range($colCursor, $currRow, $colCursor + $span - 1, $currRow))->applyFromArray($actStyle);
                            $colCursor += $span;
                        } else {
                            foreach ($clsList as $clsMeta) {
                                $item = $slot['cells'][$clsMeta['code']] ?? null;
                                $val = $blankTemplate ? '' : (string) ($item?->teacher_code ?? '');
                                $coord = $this->cell($colCursor, $currRow);
                                if ($val !== '') {
                                    $sheet->setCellValueExplicit($coord, $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                                }
                                if (! $blankTemplate && $item && $item->is_conflict) {
                                    $sheet->getStyle($coord)->applyFromArray([
                                        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EF4444']],
                                        'font' => ['name' => 'Arial', 'size' => 8, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                                    ]);
                                } elseif (! $blankTemplate && $item && $item->isCommonActivity()) {
                                    $sheet->getStyle($coord)->applyFromArray([
                                        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
                                        'font' => ['name' => 'Arial', 'size' => 7.5, 'bold' => true, 'italic' => true],
                                    ]);
                                }
                                $colCursor++;
                            }
                        }
                    }
                }

                $currRow++;
            }

            $dayEndRow = $currRow - 1;
            if ($dayEndRow >= $dayStartRow) {
                if ($dayEndRow > $dayStartRow) {
                    $sheet->mergeCells($this->range($startCol, $dayStartRow, $startCol, $dayEndRow));
                }
                $sheet->setCellValue($this->cell($startCol, $dayStartRow), (string) ($day['day_name'] ?? ''));

                // Styling blok hari (teks HARI vertikal 90 derajat, border tipis & penutup hari tebal)
                $sheet->getStyle($this->range($startCol + 1, $dayStartRow, $endCol, $dayEndRow))->applyFromArray([
                    'font' => ['name' => 'Arial', 'size' => 8],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                    ],
                ]);
                $sheet->getStyle($this->range($startCol, $dayStartRow, $startCol, $dayEndRow))->applyFromArray([
                    'font' => ['name' => 'Arial', 'size' => 8.5, 'bold' => true],
                    'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F3F4F6']],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        'textRotation' => 90,
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                    ],
                ]);
                $sheet->getStyle($this->range($startCol, $dayEndRow, $endCol, $dayEndRow))->getBorders()->getBottom()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM);
            }
        }

        if ($currRow === $hdrRow2 + 1) {
            return $hdrRow2;
        }

        $sheet->getStyle($this->range($startCol, $hdrRow1, $endCol, $currRow - 1))->getBorders()->getOutline()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_MEDIUM);

        return $currRow - 1;
    }

    protected function writeMasterScheduleLegendPanel(
        Worksheet $sheet,
        array $exportData,
        int $startCol,
        int $startRow,
        bool $blankTemplate,
        \App\Models\SchoolSetting $school,
        array $options = []
    ): int {
        $endCol = $startCol + 2;
        $currRow = $startRow;

        // 1. Tabel Kode Guru
        $currRow = $this->writeMasterScheduleLegendHeader($sheet, $startCol, $currRow, ['Kode', 'Nama Guru', 'Mata Pelajaran']);
        $teachers = $exportData['teachers'] ?? collect();
        if ($teachers->isEmpty() && $blankTemplate) {
            for ($i = 1; $i <= 12; $i++) {
                $currRow = $this->writeMasterScheduleLegendRow($sheet, $startCol, $currRow, [(string) $i, '', ''], [true, false, false]);
            }
        } else {
            foreach ($teachers as $t) {
                $currRow = $this->writeMasterScheduleLegendRow(
                    $sheet,
                    $startCol,
                    $currRow,
                    [(string) $t->code, (string) $t->name, (string) $t->subject],
                    [true, false, false]
                );
            }
        }

        $currRow++; // Pemisah antar tabel legenda

        // 2. Tabel Guru Piket
        $currRow = $this->writeMasterScheduleLegendHeader($sheet, $startCol, $currRow, ['No', 'NAMA GURU PIKET', 'HARI']);
        $piketList = $exportData['piket_list'] ?? collect();
        if ($piketList->isEmpty() && $blankTemplate) {
            foreach (['SENIN', 'SELASA', 'RABU', 'KAMIS', "JUM'AT", 'SABTU'] as $idx => $dLabel) {
                $currRow = $this->writeMasterScheduleLegendRow($sheet, $startCol, $currRow, [(string) ($idx + 1), '', $dLabel], [true, false, true]);
            }
        } else {
            foreach ($piketList->values() as $idx => $t) {
                $currRow = $this->writeMasterScheduleLegendRow(
                    $sheet,
                    $startCol,
                    $currRow,
                    [(string) ($idx + 1), (string) $t->name, strtoupper((string) $t->piket_day)],
                    [true, false, true]
                );
            }
        }

        $currRow++; // Pemisah antar tabel legenda

        // 3. Tabel Wali Kelas
        $currRow = $this->writeMasterScheduleLegendHeader($sheet, $startCol, $currRow, ['No', 'NAMA GURU', 'WALI KELAS']);
        $homeroomList = $exportData['homeroom_list'] ?? collect();
        foreach ($homeroomList->values() as $idx => $row) {
            $tName = (string) ($row['teacher_name'] ?? '');
            if ($blankTemplate || $tName === 'Belum Ditentukan') {
                $tName = '';
            }
            $currRow = $this->writeMasterScheduleLegendRow(
                $sheet,
                $startCol,
                $currRow,
                [(string) ($idx + 1), $tName, (string) ($row['class_code'] ?? '')],
                [true, false, true]
            );
        }

        // 4. Blok Tanda Tangan & Identitas Kepala Sekolah (Sumber: Kop Sekolah & Tahun Ajaran)
        $currRow++;
        $city = trim((string) ($school->default_city ?: 'Lemahabang'));
        $printDate = $options['print_date'] ?? null;
        $showDigitalSignature = (bool) ($options['show_digital_signature'] ?? true);
        $titimangsa = $blankTemplate
            ? $city . ', ....................'
            : IndonesianDate::titimangsa($city, $printDate);

        $titleRow = $currRow;
        $sigRows = [
            $titimangsa,
            'Kepala ' . ($school->school_name ?: 'SMP Negeri 2 Lemahabang'),
            '',
            '',
            '',
            trim((string) ($school->headmaster_name ?: '........................................')),
            'NIP. ' . (trim((string) ($school->headmaster_nip ?? '')) ?: '-'),
        ];
        foreach ($sigRows as $idx => $line) {
            $sheet->mergeCells($this->range($startCol + 1, $currRow, $endCol, $currRow));
            $sheet->setCellValue($this->cell($startCol + 1, $currRow), $line);
            $sheet->getStyle($this->cell($startCol + 1, $currRow))->applyFromArray([
                'font' => ['name' => 'Arial', 'size' => 8, 'bold' => $idx === 5, 'underline' => $idx === 5],
                'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT],
            ]);
            $currRow++;
        }

        if (! $blankTemplate && $showDigitalSignature && ! empty($school->headmaster_signature)) {
            $hmNorm = SignatureImageHelper::normalizeInk($school->headmaster_signature);
            $hmImg = $this->createTempImageFromBase64($hmNorm['data_uri'] ?? null);
            if ($hmImg) {
                $drawing = new Drawing();
                $drawing->setPath($hmImg);
                $drawing->setHeight(58);
                $drawing->setCoordinates($this->cell($startCol + 1, $titleRow + 1));
                $drawing->setOffsetX(8);
                $drawing->setOffsetY(4);
                $drawing->setWorksheet($sheet);
            }
        }

        return $currRow - 1;
    }

    protected function writeMasterScheduleLegendHeader(Worksheet $sheet, int $startCol, int $row, array $labels): int
    {
        foreach ($labels as $offset => $text) {
            $sheet->setCellValue($this->cell($startCol + $offset, $row), $text);
        }
        $sheet->getStyle($this->range($startCol, $row, $startCol + 2, $row))->applyFromArray([
            'font' => ['name' => 'Arial', 'size' => 8, 'bold' => true],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9D9D9']],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        return $row + 1;
    }

    protected function writeMasterScheduleLegendRow(Worksheet $sheet, int $startCol, int $row, array $values, array $centerFlags): int
    {
        foreach ($values as $offset => $val) {
            $coord = $this->cell($startCol + $offset, $row);
            $sheet->setCellValueExplicit($coord, (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getStyle($coord)->applyFromArray([
                'font' => ['name' => 'Arial', 'size' => 7.5],
                'alignment' => [
                    'horizontal' => ($centerFlags[$offset] ?? false)
                        ? \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
                        : \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ],
            ]);
        }

        return $row + 1;
    }
}
