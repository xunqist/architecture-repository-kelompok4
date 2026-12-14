<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eksemplar', function (Blueprint $table) {
            $table->index(
                'status',
                'idx_eksemplar_status'
            );
        });

        Schema::table('detail_peminjaman', function (Blueprint $table) {
            $table->index(
                'tanggal_jatuh_tempo',
                'idx_detail_jatuh_tempo'
            );
        });
    }

    public function down(): void
    {
        Schema::table('detail_peminjaman', function (Blueprint $table) {
            $table->dropIndex('idx_detail_jatuh_tempo');
        });

        Schema::table('eksemplar', function (Blueprint $table) {
            $table->dropIndex('idx_eksemplar_status');
        });
    }
};
