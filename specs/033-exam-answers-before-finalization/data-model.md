# Data Model: Visibilidad de Respuestas Marcadas antes de Finalizar el Examen

**Feature**: `033-exam-answers-before-finalization`
**Date**: 2026-12-17

No se requieren nuevas tablas ni migraciones de base de datos. La regla de visibilidad se apoya en las entidades existentes del módulo `Assessments`:

## Entidades Involucradas

### 1. `Assessment`
- `id`: identificador de la evaluación
- `max_attempts`: número máximo de intentos permitidos
- `is_published`: estado de publicación

### 2. `Attempt`
- `id`: identificador del intento
- `assessment_id`: referencia a `Assessment`
- `student_id` / `user_id`: participante propietario del intento
- `attempt_number`: número secuencial del intento
- `status`: `'in_progress' | 'submitted'`
- `score`, `passed`, `started_at`, `submitted_at`

### 3. `AttemptAnswer`
- `attempt_id`: referencia a `Attempt`
- `question_id`: referencia a `Question`
- `choice_id`: alternativa marcada por el participante

### 4. `AssessmentFinalization`
- `assessment_id`: referencia a `Assessment`
- `student_id` / `user_id`: participante que finalizó anticipadamente
- `finalized_at`: marca temporal de finalización

## Regla de Estado Derivado (Participante)

- `isFinalized = hasEarlyFinalization || (maxAttempts > 0 && attemptsUsed >= maxAttempts)`
- **Estado `No finalizado` (`isFinalized === false`)**:
  - `AssessmentController::take`: entrega preguntas y opciones sin respuestas previas.
  - `AssessmentController::review` (cuando `$isLearner === true`): no expone `questions` con `student_answer` ni `choices[*].is_correct`.
- **Estado `Finalizado` (`isFinalized === true`)**:
  - `AssessmentController::take`: denegado (`403` vía `AssessmentPolicy::take`).
  - `AssessmentController::review`: expone `questions` completas con `student_answer` y `choices[*].is_correct`.
