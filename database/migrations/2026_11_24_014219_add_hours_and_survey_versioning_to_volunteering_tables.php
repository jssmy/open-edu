<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('volunteer_constancies', function (Blueprint $table): void {
            $table->decimal('total_hours', 6, 2)->default(0)->after('code');
        });

        Schema::create('volunteer_survey_versions', function (Blueprint $table): void {
            $table->id();
            $table->string('version_code', 24)->unique();
            $table->string('month_key', 6)->index();
            $table->unsignedInteger('sequence');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('volunteer_survey_submissions', function (Blueprint $table): void {
            $table->string('survey_version', 24)->nullable()->after('course_offering_id');
        });
    }

    public function down(): void
    {
        Schema::table('volunteer_survey_submissions', function (Blueprint $table): void {
            $table->dropColumn('survey_version');
        });

        Schema::dropIfExists('volunteer_survey_versions');

        Schema::table('volunteer_constancies', function (Blueprint $table): void {
            $table->dropColumn('total_hours');
        });
    }
};
