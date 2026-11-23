<?php

namespace App\Modules\Volunteering\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyAnswerModel extends Model
{
    protected $table = 'volunteer_survey_answers';

    protected $fillable = [
        'submission_id',
        'survey_question_id',
        'question_prompt',
        'question_type',
        'question_options',
        'question_is_required',
        'answer_value',
    ];

    protected function casts(): array
    {
        return [
            'question_options' => 'array',
            'question_is_required' => 'boolean',
            'answer_value' => 'array',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(SurveySubmissionModel::class, 'submission_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(SurveyQuestionModel::class, 'survey_question_id');
    }
}
