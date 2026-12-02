<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('peta_layers', function (Blueprint $table) {
            if (!Schema::hasColumn('peta_layers', 'jenis_layer')) {
                $table->string('jenis_layer')->default('rt')->after('nama_layer');
            }
            if (!Schema::hasColumn('peta_layers', 'deskripsi')) {
                $table->text('deskripsi')->nullable()->after('jenis_layer');
            }
            if (!Schema::hasColumn('peta_layers', 'geojson_data')) {
                $table->longText('geojson_data')->nullable()->after('deskripsi');
            }
            if (!Schema::hasColumn('peta_layers', 'warna')) {
                $table->string('warna', 20)->default('#10b981')->after('geojson_data');
            }
            if (!Schema::hasColumn('peta_layers', 'opacity')) {
                $table->decimal('opacity', 3, 2)->default(0.25)->after('warna');
            }
            if (!Schema::hasColumn('peta_layers', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('opacity');
            }
        });
    }

    public function down(): void
    {
        //
    }
};
