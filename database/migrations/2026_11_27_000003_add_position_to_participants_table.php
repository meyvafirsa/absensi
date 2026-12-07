<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Peserta mengisi sendiri identitas pada surat: Nama, PN, Jabatan,
     * Unit Kerja, dan Branch Office. Master Kode Uker tidak lagi menjadi
     * sumber wajib, sehingga relasi office_unit_id dibuat opsional.
     */
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->string('position', 100)->nullable()->after('name');
            $table->string('uker_code', 100)->change();
            $table->unsignedBigInteger('office_unit_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $table->dropColumn('position');
            $table->string('uker_code', 30)->change();
            $table->unsignedBigInteger('office_unit_id')->nullable(false)->change();
        });
    }
};
