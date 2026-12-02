<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('peta_layers', function (Blueprint $table) {$table->id();
            $table->foreignId('desa_id')->constrained('desas')->cascadeOnDelete();$table->string('nama_layer'); // Contoh: Batas Desa Selinsing, Batas Dusun I, Batas RT 001
            $table->string('jenis_layer')->default('rt'); // desa, dusun, rt, jalan, lahan, lainnya$table->text('deskripsi')->nullable();
            $table->longText('geojson_data'); // Simpan JSON GeoJSON langsung agar cepat & fleksibel$table->string('warna', 20)->default('#10b981');
            $table->decimal('opacity', 3, 2)->default(0.25);
            $table->boolean('is_active')->default(true);$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peta_layers');
    }
};
