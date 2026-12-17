---

description: "Task list for Visibilidad de Respuestas Marcadas antes de Finalizar el Examen"
---

# Tasks: Visibilidad de Respuestas Marcadas antes de Finalizar el Examen

**Input**: Design documents from `/specs/033-exam-answers-before-finalization/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/review-visibility.md`

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2)
- Include exact file paths in descriptions

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Confirmar el estado base de pruebas y archivos del módulo `Assessments` antes de aplicar cambios.

- [x] T001 Verificar ejecución base de pruebas de evaluaciones con `php artisan test --compact tests/Feature/Assessments/`

---

## Phase 2: User Story 1 - Restricción de visibilidad de respuestas marcadas mientras el examen no está finalizado (Priority: P1) 🎯 MVP

**Goal**: Impedir que un participante vea sus respuestas marcadas o la corrección en `/assessments/{id}/review` mientras la evaluación no esté finalizada, manteniendo `/assessments/{id}/take` limpio al iniciar nuevos intentos y conservando el acceso completo para docentes revisores.

**Independent Test**: Un participante envía el intento 1 de una evaluación de 2+ intentos sin finalizarla; al abrir `/assessments/{id}/review` recibe `questions = []` y ve un `EmptyState` explicativo; al finalizar la evaluación ve todas sus respuestas marcadas y su corrección; un docente revisor sigue viendo las respuestas del estudiante en todo momento.

### Implementation for User Story 1

- [x] T002 [US1] Ocultar `questions` (respuestas marcadas y corrección) en `AssessmentController::review` cuando `$isLearner && ! $summary['is_finalized']` en `app/Modules/Assessments/Infrastructure/Http/AssessmentController.php`
- [x] T003 [P] [US1] Agregar `EmptyState` en `resources/js/pages/Assessments/Review.vue` cuando `isStudent && !isFinalized` (después de `canContinue`) informando que las respuestas marcadas estarán disponibles al finalizar el examen, con acciones para continuar/rendir nuevo intento o finalizar
- [x] T004 [US1] Agregar pruebas Feature en `tests/Feature/Assessments/EarlyExamFinalizationTest.php` verificando: (a) participante no finalizado ve `questions = []` en `/assessments/{id}/review`, (b) participante finalizado ve sus respuestas marcadas y corrección en `/assessments/{id}/review`, y (c) docente revisor ve las respuestas del alumno aunque el alumno no haya finalizado

**Checkpoint**: User Story 1 implementada y verificada de forma independiente.

---

## Phase 3: User Story 2 - Selección de respuestas durante un intento en curso sin guardado parcial (Priority: P2)

**Goal**: Garantizar que durante un intento `in_progress` en `/assessments/{id}/take`, las preguntas inicien limpias sin pre-cargar respuestas previas ni persistir selecciones parciales al recargar la página.

**Independent Test**: Un participante inicia un intento en `/assessments/{id}/take`, verifica que no recibe respuestas previas en el payload de Inertia y que al recargar sin enviar el formulario permanece limpio.

### Implementation for User Story 2

- [x] T005 [US2] Verificar en `tests/Feature/Assessments/EarlyExamFinalizationTest.php` que `GET /assessments/{id}/take` en un intento `in_progress` o nuevo intento no expone respuestas marcadas previas en `assessment.questions`

**Checkpoint**: User Stories 1 y 2 verificadas de forma independiente.

---

## Phase 4: Polish & Cross-Cutting Concerns

**Purpose**: Formateo, validación integral de pruebas y verificación de `quickstart.md`.

- [x] T006 Ejecutar `vendor/bin/pint --dirty --format agent` para asegurar estilo PSR-12/Laravel Pint en archivos PHP modificados
- [x] T007 Ejecutar la suite completa del módulo `php artisan test --compact tests/Feature/Assessments/` y validar los escenarios de `specs/033-exam-answers-before-finalization/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: Sin dependencias, se ejecuta primero.
- **Phase 2 (US1)**: Depende de Phase 1. `T002` y `T003` pueden ejecutarse en paralelo al estar en archivos distintos (`AssessmentController.php` y `Review.vue`); `T004` depende de `T002`.
- **Phase 3 (US2)**: Depende de Phase 1; puede ejecutarse en paralelo o después de `T004`.
- **Phase 4 (Polish)**: Depende de que `T002`–`T005` estén completos.

### Parallel Example: User Story 1

```bash
# Backend y frontend de US1 en paralelo:
Task: "T002 [US1] Ocultar questions en AssessmentController::review"
Task: "T003 [P] [US1] Agregar EmptyState en Review.vue"
```

### Implementation Strategy

- **MVP First**: Completar Phase 2 (US1) ya entrega el control de visibilidad completo en backend y frontend.
- **Incremental**: Phase 3 (US2) agrega cobertura explícita de regresión sobre `/take` y Phase 4 valida formato y suite completa.
