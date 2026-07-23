<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // INI DIBUAT DI DB LOKAL (default connection), BUKAN SIMRS
        Schema::create('resep_fixer_logs', function (Blueprint $t) {
            $t->id();
            $t->string('old_no_resep', 32);
            $t->string('new_no_resep', 32);
            $t->string('date_prefix', 8); // YYYYMMDD (buat referensi cepat)
            $t->timestamp('changed_at');
            $t->unsignedBigInteger('changed_by')->nullable();
            $t->json('meta')->nullable(); // optional
            $t->index('old_no_resep');
            $t->index('new_no_resep');
            $t->index('date_prefix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep_fixer_logs');
    }
};
