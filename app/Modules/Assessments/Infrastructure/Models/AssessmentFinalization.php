<?php

namespace App\Modules\Assessments\Infrastructure\Models;

use App\Models\User;
use App\Modules\Students\Infrastructure\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable $finalized_at
 */
#[Fillable(['assessment_id', 'student_id', 'user_id', 'finalized_at'])]
class AssessmentFinalization extends Model
{
    protected function casts(): array
    {
        return [
            'finalized_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Assessment, $this> */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
