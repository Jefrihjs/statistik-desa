<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('permohonan_surats', function (Blueprint $table) {
            if (!Schema::hasColumn('permohonan_surats', 'pdp_agreed_at')) {
                $table->timestamp('pdp_agreed_at')->nullable()->after('file_surat_jadi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_surats', function (Blueprint $table) {
            if (Schema::hasColumn('permohonan_surats', 'pdp_agreed_at')) {
                $table->dropColumn('pdp_agreed_at');
            }
        });
    }
};
