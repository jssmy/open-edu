# Contract: Visibilidad de Respuestas en Revisión y Toma de Examen

**Feature**: `033-exam-answers-before-finalization`

## 1. `GET /assessments/{assessment}/take` (`AssessmentController::take`)

- **Autorización**: `Gate::authorize('take', $assessment)` (deniega con `403` si `isFinalized === true`).
- **Props Inertia (`Assessments/Take`)**:
  - `assessment.questions[*]`: `{ id, statement, points, choices: [{ id, text }] }`.
  - No incluye respuestas de intentos anteriores ni selecciones parciales no enviadas.

## 2. `GET /assessments/{assessment}/review` (`AssessmentController::review`)

- **Autorización**: `Gate::authorize('viewResults', $assessment)`.
- **Regla de payload para participante (`$isLearner === true`)**:
  - Cuando `! $summary['is_finalized']`:
    - `questions`: `[]` (no se exponen enunciados con `student_answer` ni `choices[*].is_correct` en la respuesta Inertia).
    - `isFinalized`: `false`
    - `canFinalize`: `true` si `attemptsUsed >= 1 && !hasInProgress`
    - `canContinue`: `true` si `$latestAttempt?->status === 'in_progress'`
  - Cuando `$summary['is_finalized'] === true`:
    - `questions`: lista completa con `student_answer` (`choice_id`, `is_correct`) y `choices[*].is_correct`.
    - `isFinalized`: `true`
- **Regla de payload para docente/admin revisor (`$isLearner === false`)**:
  - Mantiene `questions` completas con `student_answer` y `choices[*].is_correct` para intentos completados/enviados, sin restricción por `isFinalized`.

## 3. UI `resources/js/pages/Assessments/Review.vue`

- Si `!attempt`: muestra `EmptyState` *"Evaluación aún no iniciada"*.
- Si `canContinue`: muestra `EmptyState` *"Revisión no disponible mientras el examen esté en curso"* con enlace a `/assessments/{id}/take`.
- Si `isStudent && !isFinalized`: muestra `EmptyState` *"Revisión de respuestas disponible al finalizar el examen"* explicando que aún tiene intentos disponibles y puede rendir otro intento o finalizar el examen para ver sus respuestas marcadas (con enlaces/acciones a `/assessments/{id}/take` y/o botón de finalizar si `canFinalize`).
- Si `!isStudent || isFinalized`: muestra el desglose completo de preguntas, respuestas marcadas y corrección.
