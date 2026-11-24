<?php

namespace App\Modules\Volunteering\Infrastructure\Persistence;

use App\Models\User;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SurveySubmissionModel extends Model
{
    protected $table = 'volunteer_survey_submissions';

    protected $fillable = [
        'teacher_id',
        'course_offering_id',
        'survey_version',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SurveyAnswerModel::class, 'submission_id')->orderBy('id');
    }

    public function request(): HasOne
    {
        return $this->hasOne(VolunteerConstancyRequestModel::class, 'submission_id');
    }
}
