<?php

namespace App\Modules\Courses\Application;

use App\Modules\Assessments\Infrastructure\Models\Assessment;
use App\Modules\Courses\Domain\CourseStatus;
use App\Modules\Courses\Infrastructure\Models\Course;
use App\Modules\Courses\Infrastructure\Models\Lesson;
use App\Modules\Courses\Infrastructure\Models\Unit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class CopyCourse
{
    public function __invoke(int $sourceCourseId, string $newName): int
    {
        return DB::transaction(function () use ($sourceCourseId, $newName): int {
            /** @var Course $source */
            $source = Course::query()
                ->with(['units.lessons', 'assessments.questions.choices'])
                ->findOrFail($sourceCourseId);

            $copiedCoverPath = null;
            if ($source->cover_path !== null && Storage::disk('local')->exists($source->cover_path)) {
                $extension = pathinfo($source->cover_path, PATHINFO_EXTENSION);
                $targetPath = 'course-covers/'.Str::uuid().($extension !== '' ? ".{$extension}" : '');
                if (Storage::disk('local')->copy($source->cover_path, $targetPath)) {
                    $copiedCoverPath = $targetPath;
                }
            }

            $copy = Course::query()->create([
                'name' => trim($newName),
                'description' => $source->description,
                'objectives' => $source->objectives,
                'intro_video_provider' => $source->intro_video_provider,
                'intro_video_id' => $source->intro_video_id,
                'status' => CourseStatus::Draft->value,
                'target_role' => $source->effectiveRoleName(),
                'issues_certificate' => (bool) $source->issues_certificate,
                'cover_path' => $copiedCoverPath,
                'cover_mime' => $copiedCoverPath !== null ? $source->cover_mime : null,
            ]);

            foreach ($source->units as $unit) {
                $copiedUnit = Unit::query()->create([
                    'course_id' => $copy->id,
                    'title' => $unit->title,
                    'position' => $unit->position,
                ]);

                foreach ($unit->lessons as $lesson) {
                    Lesson::query()->create([
                        'unit_id' => $copiedUnit->id,
                        'title' => $lesson->title,
                        'position' => $lesson->position,
                        'content_type' => $lesson->content_type,
                        'content' => $lesson->content,
                        'is_archived' => (bool) $lesson->is_archived,
                    ]);
                }
            }

            foreach ($source->assessments as $assessment) {
                /** @var Assessment $copiedAssessment */
                $copiedAssessment = Assessment::query()->create([
                    'course_id' => $copy->id,
                    'title' => $assessment->title,
                    'description' => $assessment->description,
                    'max_attempts' => $assessment->max_attempts,
                    'passing_score' => $assessment->passing_score,
                    'total_score' => $assessment->total_score,
                    'is_published' => false,
                ]);

                foreach ($assessment->questions as $question) {
                    $copiedQuestion = $copiedAssessment->questions()->create([
                        'statement' => $question->statement,
                        'type' => $question->type,
                        'points' => $question->points,
                        'position' => $question->position,
                    ]);

                    foreach ($question->choices as $choice) {
                        $copiedQuestion->choices()->create([
                            'text' => $choice->text,
                            'is_correct' => (bool) $choice->is_correct,
                        ]);
                    }
                }
            }

            return (int) $copy->id;
        });
    }
}
