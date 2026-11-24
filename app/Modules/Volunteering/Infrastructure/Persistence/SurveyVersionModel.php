<?php

namespace App\Modules\Volunteering\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

class SurveyVersionModel extends Model
{
    public $timestamps = false;

    protected $table = 'volunteer_survey_versions';

    protected $fillable = [
        'version_code',
        'month_key',
        'sequence',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
