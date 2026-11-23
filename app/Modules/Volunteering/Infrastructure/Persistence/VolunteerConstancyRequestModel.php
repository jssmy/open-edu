<?php

namespace App\Modules\Volunteering\Infrastructure\Persistence;

use App\Models\User;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VolunteerConstancyRequestModel extends Model
{
    protected $table = 'volunteer_constancy_requests';

    protected $fillable = [
        'teacher_id',
        'course_offering_id',
        'submission_id',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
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

    public function submission(): BelongsTo
    {
        return $this->belongsTo(SurveySubmissionModel::class, 'submission_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function constancy(): HasOne
    {
        return $this->hasOne(VolunteerConstancyModel::class, 'request_id');
    }
}
