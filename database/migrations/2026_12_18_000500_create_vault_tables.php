<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vault_entries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('category', 20)->index();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('username', 150)->nullable();
            $table->string('access_url', 255)->nullable();
            $table->text('secret');            // terenkripsi (AES-256 + HMAC)
            $table->text('secret_notes')->nullable(); // terenkripsi
            $table->string('pic', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('access_level', 10)->default('staff');
            $table->timestamp('password_changed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vault_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_entry_id')->nullable()->constrained('vault_entries')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vault_access_logs');
        Schema::dropIfExists('vault_entries');
    }
};
