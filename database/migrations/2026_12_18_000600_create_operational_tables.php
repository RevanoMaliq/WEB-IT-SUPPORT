<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('type', 20)->default('preventif');
            $table->foreignId('location_id')->constrained('locations');
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->date('scheduled_date')->index();
            $table->date('performed_date')->nullable();
            $table->string('status', 20)->default('dijadwalkan')->index();
            $table->json('checklist')->nullable();
            $table->text('actions')->nullable();
            $table->string('condition_after', 30)->nullable();
            $table->decimal('cost', 15, 2)->default(0);
            $table->date('next_schedule_date')->nullable();
            $table->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('kb_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('kb_categories');
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('summary', 500)->nullable();
            $table->longText('body');
            $table->string('tags')->nullable();
            $table->string('status', 20)->default('published')->index();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('kb_article_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kb_article_id')->constrained('kb_articles')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('title', 200);
            $table->string('summary', 500)->nullable();
            $table->longText('body');
            $table->string('change_note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->date('date')->index();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('category', 30)->index();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('status', 20)->default('selesai');
            $table->text('follow_up')->nullable();
            $table->foreignId('issue_id')->nullable()->constrained('issues')->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
        Schema::dropIfExists('kb_article_versions');
        Schema::dropIfExists('kb_articles');
        Schema::dropIfExists('maintenances');
    }
};
