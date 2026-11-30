<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_laporan', function (Blueprint $table) {
            $table->decimal('foto_struk_bbm_lebar_mm', 5, 2)
                ->default(38)
                ->after('foto_meter_tinggi_mm');

            $table->decimal('foto_struk_bbm_tinggi_mm', 5, 2)
                ->default(27)
                ->after('foto_struk_bbm_lebar_mm');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_laporan', function (Blueprint $table) {
            $table->dropColumn([
                'foto_struk_bbm_lebar_mm',
                'foto_struk_bbm_tinggi_mm',
            ]);
        });
    }
};
