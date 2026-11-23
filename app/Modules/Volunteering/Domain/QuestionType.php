<?php

namespace App\Modules\Volunteering\Domain;

enum QuestionType: string
{
    case Text = 'text';
    case Rating = 'rating';
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';

    public function requiresOptions(): bool
    {
        return $this === self::SingleChoice || $this === self::MultipleChoice;
    }

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Texto abierto',
            self::Rating => 'Escala de valoración (1 a 5)',
            self::SingleChoice => 'Selección única',
            self::MultipleChoice => 'Selección múltiple',
        };
    }
}
