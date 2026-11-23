<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_survey_questions', function (Blueprint $table) {
            $table->id();
            $table->text('prompt');
            $table->string('type', 32);
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('volunteer_survey_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });

        Schema::create('volunteer_survey_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('volunteer_survey_submissions')->cascadeOnDelete();
            $table->foreignId('survey_question_id')->nullable()->constrained('volunteer_survey_questions')->nullOnDelete();
            $table->text('question_prompt');
            $table->string('question_type', 32);
            $table->json('question_options')->nullable();
            $table->boolean('question_is_required');
            $table->json('answer_value');
            $table->timestamps();
        });

        Schema::create('volunteer_constancy_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->foreignId('submission_id')->unique()->constrained('volunteer_survey_submissions')->cascadeOnDelete();
            $table->string('status', 24)->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['teacher_id', 'course_offering_id']);
        });

        Schema::create('volunteer_constancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->unique()->constrained('volunteer_constancy_requests')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_offering_id')->constrained('course_offerings')->cascadeOnDelete();
            $table->string('code', 64)->unique();
            $table->string('file_url', 255);
            $table->timestamp('issued_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_constancies');
        Schema::dropIfExists('volunteer_constancy_requests');
        Schema::dropIfExists('volunteer_survey_answers');
        Schema::dropIfExists('volunteer_survey_submissions');
        Schema::dropIfExists('volunteer_survey_questions');
    }
};
