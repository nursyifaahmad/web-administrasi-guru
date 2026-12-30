<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->text('bot_token')->nullable();
            $table->string('chat_id', 100)->nullable();
            $table->string('thread_id', 40)->nullable();
            $table->boolean('notify_on_bug')->default(true);
            $table->boolean('notify_on_suggestion')->default(true);
            $table->boolean('notify_on_maintenance')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('feedback_reports', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 32)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 30)->default('bug');
            $table->string('priority', 20)->default('normal');
            $table->string('module_area', 100)->nullable();
            $table->string('title', 180);
            $table->text('description');
            $table->string('screenshot_path', 255)->nullable();
            $table->string('status', 20)->default('new');
            $table->text('admin_reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable();
            $table->timestamp('telegram_sent_at')->nullable();
            $table->text('telegram_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'idx_jg_feedback_status_created');
            $table->index(['user_id', 'created_at'], 'idx_jg_feedback_user_created');
        });

        Schema::create('maintenance_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->string('title', 150)->default('JurnalGuru Sedang dalam Pemeliharaan (Maintenance)');
            $table->text('message')->nullable();
            $table->timestamp('estimated_end_at')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_settings');
        Schema::dropIfExists('feedback_reports');
        Schema::dropIfExists('telegram_settings');
    }
};
