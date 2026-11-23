<?php

namespace App\Modules\Volunteering\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderSurveyQuestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('volunteering.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['required', 'integer', 'exists:volunteer_survey_questions,id'],
        ];
    }
}
