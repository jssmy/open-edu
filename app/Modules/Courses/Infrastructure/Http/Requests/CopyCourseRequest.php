<?php

namespace App\Modules\Courses\Infrastructure\Http\Requests;

use App\Modules\Courses\Infrastructure\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CopyCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('courses.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $name = mb_strtolower(trim((string) $this->input('name', '')));
                if ($name === '') {
                    return;
                }

                /** @var Course|null $sourceCourse */
                $sourceCourse = $this->route('course');
                if ($sourceCourse !== null && mb_strtolower(trim($sourceCourse->name)) === $name) {
                    $validator->errors()->add('name', 'El nombre de la copia debe ser distinto al del curso original.');

                    return;
                }

                $exists = Course::query()
                    ->whereRaw('LOWER(name) = ?', [$name])
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('name', 'Ya existe otro curso con ese nombre.');
                }
            },
        ];
    }
}
