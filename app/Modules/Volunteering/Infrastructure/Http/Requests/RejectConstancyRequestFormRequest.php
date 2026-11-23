<?php

namespace App\Modules\Volunteering\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectConstancyRequestFormRequest extends FormRequest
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
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Debes indicar el motivo del rechazo.',
            'rejection_reason.min' => 'El motivo del rechazo debe tener al menos 5 caracteres.',
        ];
    }
}
