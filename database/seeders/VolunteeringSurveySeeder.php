<?php

namespace Database\Seeders;

use App\Modules\Volunteering\Domain\QuestionType;
use App\Modules\Volunteering\Infrastructure\Persistence\SurveyQuestionModel;
use Illuminate\Database\Seeder;

class VolunteeringSurveySeeder extends Seeder
{
    public function run(): void
    {
        if (SurveyQuestionModel::query()->exists()) {
            return;
        }

        $questions = [
            [
                'prompt' => '¿Cómo calificarías tu experiencia general como docente voluntario en la Asociación Un Día de Esperanza?',
                'type' => QuestionType::Rating->value,
                'options' => null,
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'prompt' => '¿Sentiste que recibiste el acompañamiento y recursos necesarios por parte de la ONG durante el curso?',
                'type' => QuestionType::SingleChoice->value,
                'options' => ['Sí, totalmente', 'Parcialmente', 'No, faltó acompañamiento'],
                'is_required' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'prompt' => '¿Qué aspectos de la coordinación y plataforma te parecieron más valiosos?',
                'type' => QuestionType::MultipleChoice->value,
                'options' => ['Comunicación con el equipo', 'Materiales y aulas', 'Horarios flexibles', 'Compromiso de los estudiantes'],
                'is_required' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'prompt' => 'Comparte recomendaciones o comentarios adicionales para mejorar nuestro programa de voluntariado:',
                'type' => QuestionType::Text->value,
                'options' => null,
                'is_required' => false,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($questions as $question) {
            SurveyQuestionModel::query()->create($question);
        }
    }
}
