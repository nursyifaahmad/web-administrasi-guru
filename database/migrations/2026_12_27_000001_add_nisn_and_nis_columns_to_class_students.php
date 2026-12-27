<?php

use App\Models\ClassStudent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_students', function (Blueprint $table) {
            if (! Schema::hasColumn('class_students', 'nisn')) {
                $table->string('nisn', 20)->nullable()->index()->after('order_number');
            }
            if (! Schema::hasColumn('class_students', 'nis')) {
                $table->string('nis', 30)->nullable()->index()->after('nisn');
            }
        });

        // Backfill otomatis dari kolom nis_nisn lama (tanpa menghapus data asli)
        DB::table('class_students')
            ->select(['id', 'nis_nisn', 'nisn', 'nis'])
            ->whereNotNull('nis_nisn')
            ->whereRaw("TRIM(nis_nisn) != ''")
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    if (trim((string) ($row->nisn ?? '')) !== '' || trim((string) ($row->nis ?? '')) !== '') {
                        continue;
                    }

                    $parsed = ClassStudent::parseCombinedNisNisn((string) $row->nis_nisn);
                    if ($parsed['nisn'] !== null || $parsed['nis'] !== null) {
                        DB::table('class_students')
                            ->where('id', $row->id)
                            ->update([
                                'nisn' => $parsed['nisn'],
                                'nis' => $parsed['nis'],
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('class_students', function (Blueprint $table) {
            if (Schema::hasColumn('class_students', 'nis')) {
                $table->dropIndex(['nis']);
                $table->dropColumn('nis');
            }
            if (Schema::hasColumn('class_students', 'nisn')) {
                $table->dropIndex(['nisn']);
                $table->dropColumn('nisn');
            }
        });
    }
};
