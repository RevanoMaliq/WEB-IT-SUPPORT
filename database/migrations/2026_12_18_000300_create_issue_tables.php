<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issues', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->date('reported_at');
            $table->foreignId('location_id')->constrained('locations');
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('category', 30)->default('lainnya');
            $table->string('reporter', 100)->nullable();
            $table->string('title', 200);
            $table->text('problem');
            $table->text('cause')->nullable();
            $table->text('troubleshooting')->nullable();
            $table->text('solution')->nullable();
            $table->string('priority', 20)->default('sedang')->index();
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('issue_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')->constrained('issues')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_from', 20)->nullable();
            $table->string('status_to', 20)->nullable();
            $table->text('note');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_updates');
        Schema::dropIfExists('issues');
    }
};
