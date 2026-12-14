<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE denda
            ADD CONSTRAINT uq_pengembalian_jenis_denda
            UNIQUE (id_pengembalian, jenis_denda)
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE denda
            DROP INDEX uq_pengembalian_jenis_denda
        ");
    }
};
