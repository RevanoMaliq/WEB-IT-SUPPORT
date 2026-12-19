<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 40)->unique();
            $table->string('name', 150);
            $table->foreignId('category_id')->constrained('device_categories');
            $table->foreignId('location_id')->constrained('locations');
            $table->string('room', 100)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('serial_number', 100)->nullable()->index();
            $table->text('specifications')->nullable();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('mac_address', 17)->nullable();
            $table->string('assigned_to', 100)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('condition', 30)->default('baik')->index();
            $table->string('status', 30)->default('aktif')->index();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->string('vendor', 150)->nullable();
            $table->date('warranty_until')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('device_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 30);
            $table->text('description');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_histories');
        Schema::dropIfExists('devices');
    }
};
