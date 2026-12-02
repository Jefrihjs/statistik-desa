<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_peta_active')) {
                $table->boolean('is_peta_active')->default(false)->after('is_usulan_active');
            }
        });

        Schema::table('usulan_desas', function (Blueprint $table) {
            if (!Schema::hasColumn('usulan_desas', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('lokasi_dusun');
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });

        Schema::create('peta_wilayahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->unique()->constrained('desas')->cascadeOnDelete();
            $table->decimal('center_lat', 10, 7)->default(-2.8500000); // Default koordinat Belitung Timur
            $table->decimal('center_lng', 10, 7)->default(108.1500000);
            $table->unsignedTinyInteger('zoom_level')->default(14);
            $table->string('geojson_path')->nullable();
            $table->string('warna_batas', 20)->default('#10b981');
            $table->timestamps();
        });

        Schema::create('peta_lokasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desas')->cascadeOnDelete();
            $table->string('nama_lokasi');
            $table->string('kategori'); // pemerintahan, pendidikan_kesehatan, ibadah_umum, wisata_umkm, rawan_bencana
            $table->string('alamat_dusun')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->text('deskripsi')->nullable();
            $table->string('foto')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peta_lokasis');
        Schema::dropIfExists('peta_wilayahs');
        Schema::table('usulan_desas', function (Blueprint $table) {
            if (Schema::hasColumn('usulan_desas', 'latitude')) {
                $table->dropColumn(['latitude', 'longitude']);
            }
        });
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_peta_active')) {
                $table->dropColumn('is_peta_active');
            }
        });
    }
};
