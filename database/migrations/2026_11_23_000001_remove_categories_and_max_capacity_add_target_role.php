<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('courses') && ! Schema::hasColumn('courses', 'target_role')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->string('target_role', 64)
                    ->default('estudiante')
                    ->after('status');
                $table->index(['target_role', 'status']);
            });
        }

        if (Schema::hasTable('courses')) {
            if (Schema::hasTable('course_categories') && Schema::hasColumn('courses', 'category_id')) {
                $categories = DB::table('course_categories')->pluck('role_name', 'id');

                DB::table('courses')->select(['id', 'category_id', 'target_audience'])->orderBy('id')->chunkById(100, function ($courses) use ($categories): void {
                    foreach ($courses as $course) {
                        $roleName = $course->category_id !== null
                            ? ($categories[$course->category_id] ?? null)
                            : null;

                        if (! is_string($roleName) || $roleName === '') {
                            $roleName = ($course->target_audience ?? 'student') === 'teacher' ? 'docente' : 'estudiante';
                        }

                        DB::table('courses')->where('id', $course->id)->update(['target_role' => $roleName]);
                    }
                });
            } elseif (Schema::hasColumn('courses', 'target_audience')) {
                DB::table('courses')->where('target_audience', 'teacher')->update(['target_role' => 'docente']);
                DB::table('courses')->where('target_audience', '!=', 'teacher')->update(['target_role' => 'estudiante']);
            }
        }

        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table): void {
                if (Schema::hasColumn('courses', 'category_id')) {
                    $table->dropConstrainedForeignId('category_id');
                }
                if (Schema::hasColumn('courses', 'target_audience')) {
                    $table->dropIndex(['target_audience', 'status']);
                    $table->dropColumn('target_audience');
                }
            });
        }

        Schema::dropIfExists('course_categories');

        if (Schema::hasTable('course_offerings') && Schema::hasColumn('course_offerings', 'max_students')) {
            Schema::table('course_offerings', function (Blueprint $table): void {
                $table->dropColumn('max_students');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('course_offerings') && ! Schema::hasColumn('course_offerings', 'max_students')) {
            Schema::table('course_offerings', function (Blueprint $table): void {
                $table->unsignedInteger('max_students')->default(30)->after('ends_on');
            });
        }

        if (! Schema::hasTable('course_categories')) {
            Schema::create('course_categories', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('slug', 140)->unique();
                $table->string('role_name', 64)->default('estudiante')->index();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table): void {
                if (! Schema::hasColumn('courses', 'category_id')) {
                    $table->foreignId('category_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('course_categories')
                        ->restrictOnDelete();
                }
                if (! Schema::hasColumn('courses', 'target_audience')) {
                    $table->string('target_audience', 20)->default('student')->after('status');
                    $table->index(['target_audience', 'status']);
                }
                if (Schema::hasColumn('courses', 'target_role')) {
                    $table->dropIndex(['target_role', 'status']);
                    $table->dropColumn('target_role');
                }
            });
        }
    }
};
