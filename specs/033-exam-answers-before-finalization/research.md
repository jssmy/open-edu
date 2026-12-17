# Research: Visibilidad de Respuestas Marcadas antes de Finalizar el Examen

**Feature**: `033-exam-answers-before-finalization`
**Date**: 2026-12-17

## Hallazgos del Análisis Técnico

### 1. Estado actual de `/assessments/{id}/take` (`AssessmentController::take` + `Take.vue`)
- **Decision**: Mantener el comportamiento actual de `take` sin pre-cargar ni persistir respuestas parciales en servidor antes del envío.
- **Rationale**: `AssessmentController::take` retorna únicamente las preguntas y opciones sin `student_answer` ni selecciones previas, y `Take.vue` inicializa `useForm({ answers: {} })` vacío. Esto cumple directamente con Q1=A (el nuevo intento inicia limpio) y Q2=A (sin guardado parcial al recargar).
- **Alternatives considered**: Agregar un endpoint de autoguardado en `in_progress`, descartado por decisión explícita del usuario (Q2: A).

### 2. Brecha actual en `/assessments/{id}/review` (`AssessmentController::review` + `Review.vue`)
- **Decision**: Restringir la exposición de `questions` (respuestas marcadas por el participante y `is_correct` de alternativas) en `AssessmentController::review` cuando `$isLearner && ! $summary['is_finalized']`, y mostrar en `Review.vue` un `EmptyState` explicativo mientras `!isFinalized` para participantes (`isStudent`).
- **Rationale**: Actualmente `AssessmentController::review` solo oculta `is_correct` cuando `$latestAttempt?->status === 'in_progress'` (`$isCompleted = false`), y `Review.vue` solo bloquea la vista cuando `canContinue` es `true`. Sin embargo, si el participante envió el intento 1 de 2 (`status = 'submitted'`, `isFinalized = false`), `review` actualmente expone `student_answer` y `choices[*].is_correct` en el payload de Inertia y en la UI. Bloquearlo en el backend (enviando `questions => []` o sin `student_answer`/`is_correct`) y en el frontend (`EmptyState` cuando `isStudent && !isFinalized`) garantiza seguridad real (Constitution VIII) y consistencia visual.
- **Alternatives considered**: Ocultar únicamente en Vue con `v-if="isFinalized"`. Descartado porque los datos sensibles (`student_answer` y `is_correct`) seguirían viajando en la respuesta JSON/Inertia de `/assessments/{id}/review`.

### 3. Diferenciación entre participante y docente revisor
- **Decision**: Aplicar la restricción únicamente cuando `$isLearner` es `true` (estudiante o docente cursante consultando su propio intento). Los docentes o administradores que consultan `/assessments/{id}/review?student_id={studentId}` (`$isLearner === false`) conservan acceso completo de solo lectura a las respuestas marcadas por el estudiante.
- **Rationale**: Cumple `FR-006` y mantiene intacta la funcionalidad de revisión docente de `REQ-025` / `REQ-027`.
- **Alternatives considered**: Bloquear también al docente hasta que el alumno finalice; descartado porque el docente necesita dar seguimiento pedagógico en cualquier momento.
