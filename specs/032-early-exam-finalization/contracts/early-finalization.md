# Interface Contracts: Finalización Voluntaria Temprana de Exámenes

**Feature**: `032-early-exam-finalization` | **Date**: 2026-11-26

## 1. HTTP Endpoint: Finalizar Examen

### `POST /assessments/{assessment}/finalize`
- **Route Name**: `assessments.finalize`
- **Middleware**: `auth`, `verified` (mismo grupo autenticado que `assessments.take` / `assessments.attempts.store`)
- **Authorization**: `AssessmentPolicy::finalize`
  - Requiere matrícula activa en el curso, evaluación publicada y curso publicado y no eliminado.
- **Request Body**: Ninguno requerido (CSRF token estándar de Inertia/Laravel).
- **Behavior**:
  - Si el participante ya finalizó el examen (registro previo o `submitted_count >= max_attempts`), responde de forma idempotente con éxito.
  - Si el participante tiene un intento `in_progress`, rechaza con error de validación (`422` / redirect back with errors).
  - Si el participante no tiene ningún intento `submitted`, rechaza con error de validación (`422` / redirect back with errors).
  - En caso válido, crea el registro en `assessment_finalizations` y redirige atrás (`back()`) con mensaje flash `success`: `"Examen finalizado correctamente."`.

---

## 2. Inertia Props Contracts

### `Assessments/Results.vue`
Props adicionales/actualizados enviados por `AssessmentController::results`:
```ts
isFinalized?: boolean;        // true si finalizó voluntariamente o agotó max_attempts
canFinalize?: boolean;        // true si hasSubmittedAttempt && !isFinalized && !hasInProgressAttempt && canTake
attemptsUsed?: number;        // cantidad de intentos enviados
maxAttempts?: number;         // assessment.max_attempts
```
- **Reglas de presentación**:
  - Si `hasInProgressAttempt`: muestra alerta de evaluación en curso con enlace a `/assessments/{id}/take`.
  - Si `!hasInProgressAttempt && isFinalized && result`: muestra estado **Finalizado** (badge/alerta informativa) y **oculta** el botón "Rendir nuevo intento" y "Finalizar examen".
  - Si `!hasInProgressAttempt && !isFinalized && canTake && result`: muestra alerta de intentos disponibles (`attemptsUsed` de `maxAttempts`), botón **Rendir nuevo intento** y botón **Finalizar examen** (que dispara `requestAlertDialog` antes de `POST /assessments/{id}/finalize`).

### `Assessments/Review.vue`
Props adicionales/actualizados enviados por `AssessmentController::review`:
```ts
isFinalized?: boolean;
canFinalize?: boolean;
attemptsUsed?: number;
maxAttempts?: number;
```
- **Reglas de presentación**:
  - Si `isStudent && canFinalize`: muestra el botón **Finalizar examen** junto a la información de intentos (`attemptsUsed / maxAttempts`) con confirmación `requestAlertDialog`.
  - Si `isFinalized`: muestra indicador/badge **Finalizado** y oculta acciones de nuevo intento.

### `Study/CourseViewer.vue`
Props actualizados en `course.assessments[]` enviados por `StudyController::show`:
```ts
assessments: {
    id: number;
    title: string;
    total_score: number;
    is_finalized: boolean;
    attempts_used: number;
    max_attempts: number;
}[];
```
- **Reglas de presentación**:
  - Si `assessment.is_finalized`: muestra badge `Finalizado` y oculta el botón `Rendir`, manteniendo el enlace `Ver notas`.
  - Si `!assessment.is_finalized && !isFinishedCourse`: mantiene el botón `Rendir` y `Ver notas`.
