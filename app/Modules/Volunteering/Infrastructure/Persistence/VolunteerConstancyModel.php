<?php

namespace App\Modules\Volunteering\Infrastructure\Persistence;

use App\Models\User;
use App\Modules\Scheduling\Infrastructure\Models\CourseOffering;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VolunteerConstancyModel extends Model
{
    protected $table = 'volunteer_constancies';

    protected $fillable = [
        'request_id',
        'teacher_id',
        'course_offering_id',
        'code',
        'total_hours',
        'file_url',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'total_hours' => 'float',
            'issued_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(VolunteerConstancyRequestModel::class, 'request_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }
}
