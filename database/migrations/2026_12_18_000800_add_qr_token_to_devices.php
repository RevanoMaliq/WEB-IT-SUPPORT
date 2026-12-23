<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // Token acak untuk QR code label perangkat (/lapor/p/{token}). Tidak berurutan agar inventaris tidak bisa ditebak.
            $table->string('qr_token', 20)->nullable()->unique()->after('asset_code');
        });

        DB::table('devices')->whereNull('qr_token')->orderBy('id')->pluck('id')->each(function ($id) {
            DB::table('devices')->where('id', $id)->update(['qr_token' => \App\Models\Device::newQrToken()]);
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};
