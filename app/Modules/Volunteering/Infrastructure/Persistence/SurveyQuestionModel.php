<?php

namespace App\Modules\Volunteering\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestionModel extends Model
{
    protected $table = 'volunteer_survey_questions';

    protected $fillable = [
        'prompt',
        'type',
        'options',
        'is_required',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
