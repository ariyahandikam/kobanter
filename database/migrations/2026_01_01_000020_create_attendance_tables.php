<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('radius_meters')->default(100);
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('attendance_location_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('attendance_location_id')
                ->constrained('attendance_locations')
                ->restrictOnDelete();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->tinyInteger('active_marker')
                ->nullable()
                ->storedAs('CASE WHEN effective_until IS NULL THEN 1 ELSE NULL END');
            $table->timestamps();

            $table->unique(['user_id', 'attendance_location_id', 'effective_from'], 'att_loc_user_from_uq');
            $table->unique(['user_id', 'attendance_location_id', 'active_marker'], 'att_loc_user_active_uq');
            $table->index(['user_id', 'effective_from', 'effective_until'], 'att_loc_user_period_idx');
            $table->index(['attendance_location_id', 'effective_from', 'effective_until'], 'att_loc_period_idx');
        });

        Schema::create('attendance_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 20)->default('fixed'); // fixed | flexible
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(15);
            $table->unsignedSmallInteger('checkin_open_before_minutes')->default(60);
            $table->unsignedTinyInteger('max_sessions_per_day')->default(1);
            $table->unsignedSmallInteger('min_work_minutes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('attendance_schedule_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_schedule_id')
                ->constrained('attendance_schedules')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 (Senin) .. 7 (Minggu)
            $table->unsignedTinyInteger('sequence')->default(1);
            $table->boolean('is_working_day')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->time('latest_check_in')->nullable();
            $table->boolean('crosses_midnight')->default(false);
            $table->timestamps();

            $table->unique(['attendance_schedule_id', 'day_of_week', 'sequence'], 'att_sched_rules_uq');
        });

        Schema::create('attendance_user_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('attendance_schedule_id')
                ->constrained('attendance_schedules')
                ->restrictOnDelete();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->tinyInteger('active_marker')
                ->nullable()
                ->storedAs('CASE WHEN effective_until IS NULL THEN 1 ELSE NULL END');
            $table->timestamps();

            $table->unique(['user_id', 'effective_from'], 'att_user_sched_from_uq');
            $table->unique(['user_id', 'active_marker'], 'att_user_sched_active_uq');
            $table->index(['user_id', 'effective_from', 'effective_until'], 'att_user_sched_period_idx');
        });

        Schema::create('biometric_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('notice_version', 40);
            $table->timestamp('consented_at');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('withdraw_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'withdrawn_at']);
        });

        Schema::create('attendance_face_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('biometric_consent_id')
                ->constrained('biometric_consents')
                ->restrictOnDelete();
            $table->longText('template')->nullable(); // terenkripsi BiometricEncrypter
            $table->string('engine', 60);
            $table->string('model_version', 80);
            $table->decimal('enrollment_liveness_score', 5, 4)->nullable();
            $table->string('reference_photo_path', 255)->nullable(); // private storage terenkripsi
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | revoked
            $table->tinyInteger('approved_marker')
                ->nullable()
                ->storedAs("CASE WHEN status = 'approved' THEN 1 ELSE NULL END");
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoke_reason', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'approved_marker'], 'att_face_approved_uq');
            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        // GPS preflight terpisah penuh dari face challenge
        Schema::create('attendance_geo_preflights', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->char('session_hash', 64);
            $table->string('action', 20); // check_in | check_out
            $table->string('status', 25)->default('in_progress'); // in_progress | passed_inside | passed_boundary | rejected | consumed | expired
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy_m', 7, 2);
            $table->timestamp('gps_time')->nullable();
            $table->foreignId('nearest_location_id')
                ->nullable()
                ->constrained('attendance_locations')
                ->nullOnDelete();
            $table->decimal('distance_m', 9, 2)->nullable();
            $table->string('geo_zone', 15)->nullable(); // inside | boundary | outside
            $table->string('reject_reason', 60)->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'expires_at'], 'att_geo_pf_user_idx');
        });

        // Face challenge sekali pakai, TTL, terikat user + session + geo_preflight
        Schema::create('attendance_challenges', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->char('session_hash', 64);
            $table->string('action', 20); // enroll | check_in | check_out | test
            $table->char('geo_preflight_id', 36)->nullable()->unique();
            $table->json('steps');
            $table->timestamp('expires_at')->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->foreign('geo_preflight_id')
                ->references('id')
                ->on('attendance_geo_preflights')
                ->restrictOnDelete();
            $table->index(['user_id', 'action', 'expires_at'], 'att_ch_user_idx');
        });

        // Log mentah setiap percobaan (immutable)
        Schema::create('attendance_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->char('geo_preflight_id', 36)->nullable()->index();
            $table->char('challenge_id', 36)->nullable()->unique();
            $table->string('action', 20); // check_in | check_out
            $table->string('result', 25); // accepted | pending_review | rejected
            $table->string('reason_code', 60)->nullable();
            $table->timestamp('server_time');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('accuracy_m', 7, 2)->nullable();
            $table->timestamp('gps_time')->nullable();
            $table->foreignId('nearest_location_id')
                ->nullable()
                ->constrained('attendance_locations')
                ->nullOnDelete();
            $table->decimal('distance_m', 9, 2)->nullable();
            $table->string('geo_zone', 15)->nullable(); // inside | boundary | outside
            $table->decimal('face_similarity', 5, 4)->nullable();
            $table->decimal('antispoof_score', 5, 4)->nullable();
            $table->boolean('challenge_passed')->nullable();
            $table->json('client_metrics')->nullable();
            $table->json('fraud_signals')->nullable();
            $table->string('evidence_photo_path', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();

            $table->foreign('geo_preflight_id')
                ->references('id')
                ->on('attendance_geo_preflights')
                ->nullOnDelete();
            $table->foreign('challenge_id')
                ->references('id')
                ->on('attendance_challenges')
                ->nullOnDelete();

            $table->index(['user_id', 'server_time']);
            $table->index(['result', 'server_time']);
        });

        // Sesi absensi kerja — open_marker berbasis status = 'open'
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->date('work_date');
            $table->unsignedTinyInteger('session_no')->default(1);
            $table->foreignId('attendance_schedule_id')
                ->nullable()
                ->constrained('attendance_schedules')
                ->nullOnDelete();
            $table->json('schedule_snapshot')->nullable();
            $table->dateTime('check_in_at');
            $table->dateTime('check_out_at')->nullable();
            $table->foreignId('check_in_event_id')
                ->nullable()
                ->constrained('attendance_events')
                ->nullOnDelete();
            $table->foreignId('check_out_event_id')
                ->nullable()
                ->constrained('attendance_events')
                ->nullOnDelete();
            $table->foreignId('check_in_location_id')
                ->nullable()
                ->constrained('attendance_locations')
                ->nullOnDelete();
            $table->foreignId('check_out_location_id')
                ->nullable()
                ->constrained('attendance_locations')
                ->nullOnDelete();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('work_minutes')->nullable();
            $table->string('status', 20)->default('open'); // open | closed | incomplete
            $table->string('validation_status', 25)->default('valid'); // valid | pending_review | rejected
            $table->boolean('is_flagged')->default(false);
            $table->string('source', 20)->default('face'); // face | gps_poc | manual | correction
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->tinyInteger('open_marker')
                ->nullable()
                ->storedAs("CASE WHEN status = 'open' THEN 1 ELSE NULL END");
            $table->timestamps();

            $table->unique(['user_id', 'work_date', 'session_no'], 'att_sess_user_date_no_uq');
            $table->unique(['user_id', 'open_marker'], 'att_sess_user_open_uq');
            $table->index(['work_date', 'validation_status'], 'att_sess_date_val_idx');
            $table->index(['is_flagged', 'work_date'], 'att_sess_flag_date_idx');
            $table->index(['user_id', 'status'], 'att_sess_user_status_idx');
        });

        Schema::create('attendance_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('attendance_session_id')
                ->nullable()
                ->constrained('attendance_sessions')
                ->nullOnDelete();
            $table->date('work_date');
            $table->string('type', 30); // missing_in | missing_out | wrong_time | other
            $table->dateTime('requested_check_in')->nullable();
            $table->dateTime('requested_check_out')->nullable();
            $table->text('reason');
            $table->string('attachment_path', 255)->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'work_date']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('attendance_session_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')
                ->constrained('attendance_sessions')
                ->restrictOnDelete();
            $table->json('before_data');
            $table->json('after_data');
            $table->text('reason');
            $table->foreignId('changed_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('correction_request_id')
                ->nullable()
                ->constrained('attendance_correction_requests')
                ->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['attendance_session_id', 'created_at'], 'att_rev_sess_idx');
        });

        // CHECK constraints kompatibel MySQL 8.0.16+ & 8.4 LTS
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE attendance_location_user ADD CONSTRAINT chk_loc_user_dates CHECK (effective_until IS NULL OR effective_until >= effective_from)');
            DB::statement('ALTER TABLE attendance_user_schedules ADD CONSTRAINT chk_sched_user_dates CHECK (effective_until IS NULL OR effective_until >= effective_from)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_session_revisions');
        Schema::dropIfExists('attendance_correction_requests');
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('attendance_events');
        Schema::dropIfExists('attendance_challenges');
        Schema::dropIfExists('attendance_geo_preflights');
        Schema::dropIfExists('attendance_face_profiles');
        Schema::dropIfExists('biometric_consents');
        Schema::dropIfExists('attendance_user_schedules');
        Schema::dropIfExists('attendance_schedule_rules');
        Schema::dropIfExists('attendance_schedules');
        Schema::dropIfExists('attendance_location_user');
        Schema::dropIfExists('attendance_locations');
    }
};
