<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('gender', 15)->nullable(); // L | P
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();
            $table->date('joined_at')->nullable();
            $table->string('photo_path', 255)->nullable(); // private storage
            $table->string('driver_license_number', 60)->nullable();
            $table->string('route_info', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Pendaftaran mandiri TANPA kolom password (sesuai FASE 1 Revisi 3)
        Schema::create('registration_requests', function (Blueprint $table) {
            $table->id();
            $table->string('username', 60)->index();
            $table->string('identity_number', 50)->nullable()->index();
            $table->string('name', 150);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->foreignId('user_category_id')
                ->constrained('user_categories')
                ->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->string('identity_check', 20)->default('unverified'); // unverified | verified | mismatch
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('created_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('registration_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_request_id')
                ->constrained('registration_requests')
                ->cascadeOnDelete();
            $table->string('document_type', 50); // ktp | kartu_kobanter | sim | lainnya
            $table->string('disk', 30)->default('local');
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64);
            $table->boolean('is_encrypted')->default(true);
            $table->string('verification', 20)->default('pending'); // pending | valid | invalid
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('purge_after')->nullable()->index();
            $table->timestamps();

            $table->index(['registration_request_id', 'verification'], 'reg_docs_req_ver_idx');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50)->default('general')->index();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string'); // string | integer | float | boolean | json
            $table->string('label', 150)->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('module', 50);
            $table->string('event', 100);
            $table->string('auditable_type', 150)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['module', 'event', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('registration_documents');
        Schema::dropIfExists('registration_requests');
        Schema::dropIfExists('user_profiles');
    }
};
