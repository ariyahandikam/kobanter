<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_face_profiles', function (Blueprint $table) {
            $table->boolean('duplicate_suspect')->default(false)->after('status')->index();
            $table->foreignId('duplicate_matched_user_id')
                ->nullable()
                ->after('duplicate_suspect')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('duplicate_matched_profile_id')
                ->nullable()
                ->after('duplicate_matched_user_id')
                ->constrained('attendance_face_profiles')
                ->nullOnDelete();
            $table->decimal('duplicate_similarity', 5, 4)->nullable()->after('duplicate_matched_profile_id');
            $table->string('duplicate_override_reason', 255)->nullable()->after('duplicate_similarity');
            $table->json('quality_metrics')->nullable()->after('enrollment_liveness_score');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_face_profiles', function (Blueprint $table) {
            $table->dropForeign(['duplicate_matched_user_id']);
            $table->dropForeign(['duplicate_matched_profile_id']);
            $table->dropColumn([
                'duplicate_suspect',
                'duplicate_matched_user_id',
                'duplicate_matched_profile_id',
                'duplicate_similarity',
                'duplicate_override_reason',
                'quality_metrics',
            ]);
        });
    }
};
