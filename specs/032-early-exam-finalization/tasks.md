---

description: "Task list for 032-early-exam-finalization implementation"
---

# Tasks: Finalización Voluntaria Temprana de Exámenes

**Input**: Design documents from `/specs/032-early-exam-finalization/`
**Prerequisites**: plan.md (required), spec.md (required for user stories), research.md, data-model.md, contracts/

**Tests**: Se incluyen pruebas Feature en Pest conforme al Principio VII de la Constitución de Open-Edu.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3)
- Include exact file paths in descriptions

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Esquema de base de datos para registrar finalizaciones tempranas

- [X] T001 Create migration for `assessment_finalizations` table (`assessment_id` FK `cascadeOnDelete`, nullable `student_id` FK `cascadeOnDelete`, nullable `user_id` FK `cascadeOnDelete`, `finalized_at` timestamp, `unique(['assessment_id', 'student_id'])`, `unique(['assessment_id', 'user_id'])`) in `database/migrations/2026_11_26_000001_create_assessment_finalizations_table.php` and run `php artisan migrate`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Modelo, contrato de repositorio, lógica de finalización y autorización base requeridos por todas las historias

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T002 [P] Create `AssessmentFinalization` Eloquent model (`$fillable`: `assessment_id`, `student_id`, `user_id`, `finalized_at`; cast `finalized_at` => `datetime`) in `app/Modules/Assessments/Infrastructure/Models/AssessmentFinalization.php` and add `finalizations(): HasMany` relation in `app/Modules/Assessments/Infrastructure/Models/Assessment.php`
- [X] T003 [P] Add `finalizeForParticipant`, `isFinalizedForParticipant`, and `participantAttemptSummary` methods to `AssessmentRepository` interface in `app/Modules/Assessments/Domain/AssessmentRepository.php`
- [X] T004 Implement `finalizeForParticipant` (idempotent `firstOrCreate`, rejecting when `submitted_count < 1` or an `in_progress` attempt exists), `isFinalizedForParticipant` (`exists(assessment_finalizations) || submitted_count >= max_attempts`), and `participantAttemptSummary` in `app/Modules/Assessments/Infrastructure/EloquentAssessmentRepository.php` (depends on T002, T003)
- [X] T005 Add `finalize(User $user, Assessment $assessment): bool` and update `take(User $user, Assessment $assessment): bool` to deny when `isFinalizedForParticipant` is true in `app/Modules/Assessments/Infrastructure/Policies/AssessmentPolicy.php` (depends on T004)

**Checkpoint**: Base de persistencia, reglas de repositorio y autorización listas.

---

## Phase 3: User Story 1 - Finalizar el examen voluntariamente tras el intento 1 o cualquier intento intermedio (Priority: P1) 🎯 MVP

**Goal**: Permitir al participante finalizar voluntariamente un examen con intentos restantes desde Resultados o Revisión, previa confirmación modal, bloqueando nuevos intentos.

**Independent Test**: Configurar un examen con 3 intentos, enviar el intento 1, confirmar "Finalizar examen" en Resultados o Revisión y verificar que el examen queda en estado Finalizado y `/assessments/{id}/take` responde con acceso denegado.

### Implementation for User Story 1

- [X] T006 [US1] Create `FinalizeAssessment` application use case validating participant identity and invoking `AssessmentRepository::finalizeForParticipant` in `app/Modules/Assessments/Application/FinalizeAssessment.php`
- [X] T007 [US1] Register `POST /assessments/{assessment}/finalize` (`assessments.finalize`) in `routes/web.php` and implement `finalize(Request $request, Assessment $assessment, FinalizeAssessment $finalize)` in `app/Modules/Assessments/Infrastructure/Http/AssessmentController.php` (depends on T005, T006)
- [X] T008 [US1] Update `AssessmentController::results()` and `AssessmentController::review()` to pass `isFinalized`, `canFinalize`, `attemptsUsed`, and `maxAttempts` props in `app/Modules/Assessments/Infrastructure/Http/AssessmentController.php` (depends on T004, T005)
- [X] T009 [P] [US1] Add **Finalizar examen** button, attempt counter (`attemptsUsed / maxAttempts`), `requestAlertDialog` confirmation modal (warning variant), and finalized status banner in `resources/js/pages/Assessments/Results.vue`
- [X] T010 [P] [US1] Add **Finalizar examen** button, attempt counter (`attemptsUsed / maxAttempts`), `requestAlertDialog` confirmation modal (warning variant), and finalized status badge in `resources/js/pages/Assessments/Review.vue`
- [X] T011 [US1] Write Pest feature tests for early finalization, idempotency, blocking `/take` and `/attempts` after finalization, and rejecting finalization with 0 submitted attempts or active `in_progress` attempt in `tests/Feature/Assessments/EarlyExamFinalizationTest.php` (depends on T007, T008)

**Checkpoint**: User Story 1 funcional y verificable de forma independiente (MVP).

---

## Phase 4: User Story 2 - Conservar la opción de rendir nuevos intentos mientras no se decida finalizar (Priority: P2)

**Goal**: Garantizar que si el participante no finaliza manualmente tras el intento 1, conserva sus intentos restantes, y que al agotar el último intento el examen se finaliza automáticamente.

**Independent Test**: Enviar el intento 1 de un examen con 3 intentos sin pulsar finalizar, verificar que el intento 2 sigue habilitado, y al enviar el último intento verificar que pasa automáticamente a estado Finalizado.

### Implementation for User Story 2

- [X] T012 [US2] Ensure `AssessmentController::results()` and `AssessmentPolicy::take()` keep `canTake = true` while `attemptsUsed < maxAttempts && !isFinalized` and report `isFinalized = true` automatically when `attemptsUsed >= maxAttempts` in `app/Modules/Assessments/Infrastructure/Http/AssessmentController.php` and `app/Modules/Assessments/Infrastructure/Policies/AssessmentPolicy.php`
- [X] T013 [US2] Add Pest feature test cases verifying remaining attempt preservation when not finalizing and automatic finalization when exhausting `max_attempts` in `tests/Feature/Assessments/EarlyExamFinalizationTest.php` (depends on T012)

**Checkpoint**: User Stories 1 y 2 operativas sin regresiones en el flujo de múltiples intentos.

---

## Phase 5: User Story 3 - Visibilidad del estado finalizado y calificación consolidada (Priority: P3)

**Goal**: Reflejar el estado Finalizado en el visor del curso y condicionar la elegibilidad de certificado/progreso del curso a que las evaluaciones aprobadas estén finalizadas.

**Independent Test**: En un curso con lecciones al 100% y examen de 3 intentos aprobado en el intento 1, comprobar que el certificado se habilita recién al finalizar el examen y que `CourseViewer.vue` muestra el badge `Finalizado` sin botón `Rendir`.

### Implementation for User Story 3

- [X] T014 [P] [US3] Update `EloquentProgressRepository::hasPassedAllPublishedAssessments` to require that each assessment is finalized (`exists(assessment_finalizations)` or `submitted_count >= max_attempts`) and that its **latest submitted attempt** has `passed = true` (instead of `BOOL_OR(passed)`) in `app/Modules/Progress/Infrastructure/EloquentProgressRepository.php`
- [X] T015 [P] [US3] Update `StudyController::show()` to expose `is_finalized`, `attempts_used`, and `max_attempts` for each published assessment in `app/Modules/Progress/Infrastructure/Http/StudyController.php`
- [X] T016 [US3] Update `CourseViewer.vue` to render a `Finalizado` `Badge` and hide the `Rendir` button when `assessment.is_finalized` is true (preserving `Ver notas`) in `resources/js/pages/Study/CourseViewer.vue` (depends on T015)
- [X] T017 [US3] Add Pest feature test cases for certificate eligibility gating before vs. after early finalization, latest-submitted-attempt consolidated pass/fail rule, automatic finalization for `max_attempts = 1`, and `CourseViewer` assessment status props in `tests/Feature/Assessments/EarlyExamFinalizationTest.php` (depends on T014, T015)

**Checkpoint**: Todas las historias de usuario integradas y verificables de extremo a extremo.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Formateo, pruebas integrales y verificación final

- [X] T018 [P] Run `vendor/bin/pint --dirty --format agent` on all modified PHP files
- [ ] T019 Run `php artisan test --compact tests/Feature/Assessments/` and `npm test && npm run build` to verify all backend tests, frontend tests, and Vite build

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias — inicia inmediatamente.
- **Foundational (Phase 2)**: Depende de Phase 1 — bloquea las fases US1, US2 y US3.
- **User Story 1 (Phase 3)**: Depende de Phase 2.
- **User Story 2 (Phase 4)**: Depende de Phase 2 (puede ejecutarse tras US1 o en paralelo una vez lista la base).
- **User Story 3 (Phase 5)**: Depende de Phase 2 (T014 y T015 son paralelizables).
- **Polish (Phase 6)**: Depende de completar las historias deseadas.

### Parallel Opportunities

- `T002` y `T003` pueden ejecutarse en paralelo.
- `T009` (`Results.vue`) y `T010` (`Review.vue`) pueden ejecutarse en paralelo.
- `T014` (`EloquentProgressRepository.php`) y `T015` (`StudyController.php`) pueden ejecutarse en paralelo.

---

## Parallel Example: User Story 1

```bash
# Ejecutar en paralelo las actualizaciones de UI de US1:
Task: "T009 [P] [US1] Add Finalizar examen button & confirmation modal in resources/js/pages/Assessments/Results.vue"
Task: "T010 [P] [US1] Add Finalizar examen button & confirmation modal in resources/js/pages/Assessments/Review.vue"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Completar Phase 1 (migración) y Phase 2 (modelo, repositorio y política).
2. Completar Phase 3 (US1: caso de uso, endpoint, `Results.vue`, `Review.vue` y pruebas Feature).
3. Validar US1 de forma independiente antes de avanzar a US2 y US3.
