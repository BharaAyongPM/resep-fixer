<?php

// database/migrations/2025_11_10_100000_add_no_rawat_to_resep_fixer_logs.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('resep_fixer_logs', function (Blueprint $t) {
            $t->string('no_rawat', 32)->nullable()->after('date_prefix');
            $t->index('no_rawat');
        });
    }

    public function down(): void
    {
        Schema::table('resep_fixer_logs', function (Blueprint $t) {
            $t->dropIndex(['no_rawat']);
            $t->dropColumn('no_rawat');
        });
    }
};
