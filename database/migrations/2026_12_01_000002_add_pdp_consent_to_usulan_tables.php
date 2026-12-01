<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('usulan_desas', function (Blueprint $table) {
            if (!Schema::hasColumn('usulan_desas', 'pdp_agreed_at')) {
                $table->timestamp('pdp_agreed_at')->nullable()->after('jumlah_dukungan');
            }
        });

        Schema::table('usulan_dukungans', function (Blueprint $table) {
            if (!Schema::hasColumn('usulan_dukungans', 'pdp_agreed_at')) {
                $table->timestamp('pdp_agreed_at')->nullable()->after('nik');
            }
        });
    }

    public function down(): void
    {
        Schema::table('usulan_desas', function (Blueprint $table) {
            if (Schema::hasColumn('usulan_desas', 'pdp_agreed_at')) {
                $table->dropColumn('pdp_agreed_at');
            }
        });

        Schema::table('usulan_dukungans', function (Blueprint $table) {
            if (Schema::hasColumn('usulan_dukungans', 'pdp_agreed_at')) {
                $table->dropColumn('pdp_agreed_at');
            }
        });
    }
};
