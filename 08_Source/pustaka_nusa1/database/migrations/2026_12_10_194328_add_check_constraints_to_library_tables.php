<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Masa pinjam harus lebih dari 0.
        DB::statement("
            ALTER TABLE aturan_sirkulasi
            ADD CONSTRAINT chk_masa_pinjam
            CHECK (masa_pinjam_hari > 0)
        ");

        // Tarif denda per hari harus lebih dari 0.
        DB::statement("
            ALTER TABLE aturan_sirkulasi
            ADD CONSTRAINT chk_tarif_denda_per_hari
            CHECK (tarif_denda_per_hari > 0)
        ");

        // Tanggal selesai harus setelah tanggal mulai.
        DB::statement("
            ALTER TABLE tahun_ajaran
            ADD CONSTRAINT chk_tanggal_tahun_ajaran
            CHECK (tanggal_selesai > tanggal_mulai)
        ");

        // Status pembayaran harus sesuai dengan tanggal bayar.
        DB::statement("
            ALTER TABLE denda
            ADD CONSTRAINT chk_status_tanggal_bayar
            CHECK (
                (
                    status_bayar = 'Dibayar'
                    AND tanggal_bayar IS NOT NULL
                )
                OR
                (
                    status_bayar <> 'Dibayar'
                    AND tanggal_bayar IS NULL
                )
            )
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE denda
            DROP CHECK chk_status_tanggal_bayar
        ");

        DB::statement("
            ALTER TABLE tahun_ajaran
            DROP CHECK chk_tanggal_tahun_ajaran
        ");

        DB::statement("
            ALTER TABLE aturan_sirkulasi
            DROP CHECK chk_tarif_denda_per_hari
        ");

        DB::statement("
            ALTER TABLE aturan_sirkulasi
            DROP CHECK chk_masa_pinjam
        ");
    }
};
