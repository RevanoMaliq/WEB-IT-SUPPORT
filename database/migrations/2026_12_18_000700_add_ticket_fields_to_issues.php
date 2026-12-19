<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tiket karyawan: laporan masalah dari karyawan non-IT masuk sebagai Permasalahan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->string('source', 20)->default('internal')->after('code')->index();
            $table->string('reporter_department', 100)->nullable()->after('reporter');
            $table->string('reporter_contact', 100)->nullable()->after('reporter_department');
            $table->string('tracking_pin', 10)->nullable()->after('reporter_contact');
        });
        Schema::table('issue_updates', function (Blueprint $table) {
            $table->boolean('is_public')->default(false)->after('note');
            $table->boolean('from_reporter')->default(false)->after('is_public');
        });
    }

    public function down(): void
    {
        Schema::table('issue_updates', fn (Blueprint $t) => $t->dropColumn(['is_public', 'from_reporter']));
        Schema::table('issues', fn (Blueprint $t) => $t->dropColumn(['source', 'reporter_department', 'reporter_contact', 'tracking_pin']));
    }
};
