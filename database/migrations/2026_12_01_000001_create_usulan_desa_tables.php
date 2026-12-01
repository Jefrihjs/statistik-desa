<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_usulan_active')) {
                $table->boolean('is_usulan_active')->default(false)->after('is_surat_active');
            }
        });

        Schema::create('usulan_desas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desas')->cascadeOnDelete();
            $table->string('kode_usulan')->unique();
            $table->string('nama_pengusul');
            $table->string('nik', 16);
            $table->string('no_hp', 25)->nullable();
            $table->string('lokasi_dusun')->nullable();
            $table->string('kategori'); // Infrastruktur, Ekonomi & UMKM, Sosial & Budaya, Lingkungan, Pelayanan Publik, Lainnya
            $table->string('judul');
            $table->text('deskripsi');
            $table->string('foto_pendukung')->nullable();
            $table->boolean('is_approved')->default(false); // Tayang setelah diperiksa admin desa
            $table->enum('status', [
                'dikirim',
                'diterima',
                'musdes',
                'rkpdes',
                'dikerjakan',
                'selesai',
                'ditolak'
            ])->default('dikirim');
            $table->text('tanggapan_desa')->nullable();
            $table->unsignedInteger('jumlah_dukungan')->default(0);
            $table->timestamps();
        });

        Schema::create('usulan_dukungans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usulan_desa_id')->constrained('usulan_desas')->cascadeOnDelete();
            $table->string('nama_pendukung');
            $table->string('nik', 16);
            $table->timestamps();

            $table->unique(['usulan_desa_id', 'nik']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan_dukungans');
        Schema::dropIfExists('usulan_desas');
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_usulan_active')) {
                $table->dropColumn('is_usulan_active');
            }
        });
    }
};
