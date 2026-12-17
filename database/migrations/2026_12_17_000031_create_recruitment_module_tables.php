<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_code', 40)->unique();
            $table->enum('source', ['self_register', 'admin_entry', 'existing_migration'])->default('self_register');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Biodata calon (tanpa kolom password)
            $table->string('username', 60);
            $table->string('identity_number', 50)->nullable();
            $table->string('name', 150);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->date('birth_date')->nullable();
            $table->text('address')->nullable();
            $table->string('driver_license_number', 60)->nullable();
            $table->string('driver_license_type', 30)->nullable();
            $table->date('driver_license_expires_at')->nullable();
            $table->string('route_preference', 150)->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->text('applicant_notes')->nullable();

            // Tahapan rekrutmen & checklist penilaian
            $table->enum('status', [
                'submitted',
                'document_review',
                'revision_needed',
                'assessment',
                'passed',
                'contracted',
                'rejected',
            ])->default('submitted');

            $table->boolean('check_physical_id_verified')->default(false);
            $table->enum('check_driving_test', ['pending', 'passed', 'failed', 'waived'])->default('pending');
            $table->boolean('check_orientation_completed')->default(false);
            $table->text('assessment_notes')->nullable();
            $table->text('revision_notes')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('passed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('driver_license_expires_at');
            $table->index('user_id');
        });

        Schema::create('driver_application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_application_id')->constrained('driver_applications')->cascadeOnDelete();
            $table->string('document_type', 40);
            $table->string('disk', 30)->default('local');
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->boolean('is_encrypted')->default(true);
            $table->date('expires_at')->nullable();
            $table->enum('verification_status', ['pending', 'verified', 'revision_needed'])->default('pending');
            $table->string('verification_note', 255)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['driver_application_id', 'document_type'], 'idx_driver_app_doc_type');
        });

        Schema::create('driver_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_number', 60)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('driver_application_id')->nullable()->constrained('driver_applications')->nullOnDelete();
            $table->foreignId('previous_contract_id')->nullable()->constrained('driver_contracts')->nullOnDelete();

            $table->enum('onboarding_channel', ['new_hire', 'existing_migration', 'renewal'])->default('new_hire');
            $table->string('contract_type', 80)->default('Perjanjian Kemitraan Mitra Driver');
            $table->string('route_info', 150)->nullable();
            $table->date('effective_from');
            $table->date('effective_until');

            $table->enum('status', ['draft', 'pending_signature', 'active', 'expired', 'terminated'])->default('pending_signature');
            $table->longText('terms_snapshot')->nullable();

            $table->string('signed_document_disk', 30)->nullable();
            $table->string('signed_document_path', 255)->nullable();
            $table->string('signed_document_name', 255)->nullable();
            $table->string('signed_document_mime', 100)->nullable();
            $table->char('signed_document_sha256', 64)->nullable();
            $table->timestamp('signed_at')->nullable();

            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->foreignId('terminated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('terminated_at')->nullable();
            $table->text('termination_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['effective_until', 'status']);
        });

        Schema::create('driver_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_number', 60)->unique();
            $table->char('verification_token', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('driver_contract_id')->constrained('driver_contracts')->cascadeOnDelete();

            $table->string('title', 150)->default('Sertifikat Mitra Driver Resmi');
            $table->string('holder_name', 150);
            $table->string('holder_identity_number', 60)->nullable();
            $table->string('route_info', 150)->nullable();
            $table->date('issued_at');
            $table->date('valid_until');
            $table->string('signatory_name', 150);
            $table->string('signatory_title', 150);

            $table->enum('status', ['active', 'expired', 'revoked'])->default('active');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('metadata_snapshot')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['valid_until', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_certificates');
        Schema::dropIfExists('driver_contracts');
        Schema::dropIfExists('driver_application_documents');
        Schema::dropIfExists('driver_applications');
    }
};
