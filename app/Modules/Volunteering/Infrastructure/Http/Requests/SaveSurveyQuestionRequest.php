<?php

namespace App\Modules\Volunteering\Infrastructure\Http\Requests;

use App\Modules\Volunteering\Domain\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSurveyQuestionRequest extends FormRequest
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
            'prompt' => ['required', 'string', 'min:5', 'max:1000'],
            'type' => ['required', Rule::enum(QuestionType::class)],
            'options' => [
                'nullable',
                'array',
                Rule::requiredIf(fn (): bool => in_array(
                    $this->input('type'),
                    [QuestionType::SingleChoice->value, QuestionType::MultipleChoice->value],
                    true,
                )),
                'min:2',
            ],
            'options.*' => ['required', 'string', 'min:1', 'max:255'],
            'is_required' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prompt.required' => 'El enunciado de la pregunta es obligatorio.',
            'prompt.min' => 'El enunciado debe tener al menos 5 caracteres.',
            'options.required' => 'Las preguntas de selección requieren al menos 2 opciones.',
            'options.min' => 'Debes ingresar al menos 2 opciones.',
        ];
    }
}
