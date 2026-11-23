<?php

namespace App\Modules\Volunteering\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitVolunteerSurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('volunteering.request') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
        ];
    }
}
