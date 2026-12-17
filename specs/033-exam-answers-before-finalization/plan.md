# Implementation Plan: Visibilidad de Respuestas Marcadas antes de Finalizar el Examen

**Branch**: `033-exam-answers-before-finalization` | **Date**: 2026-12-17 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/033-exam-answers-before-finalization/spec.md)
**Input**: Feature specification from `/specs/033-exam-answers-before-finalization/spec.md`

## Summary

Asegurar que, mientras una evaluación no haya sido finalizada por el participante (`isFinalized === false`), no se expongan las respuestas marcadas ni la corrección en la vista de revisión (`/assessments/{id}/review`) ni en la vista de toma (`/assessments/{id}/take`, donde cada intento inicia limpio sin guardado parcial al recargar). Una vez finalizada la evaluación, el participante visualiza sus respuestas marcadas y su corrección definitiva. Los docentes que revisan evaluaciones de estudiantes conservan acceso completo de solo lectura.

## Technical Context

**Language/Version**: PHP 8.4, TypeScript, Vue 3 (`<script setup>`)
**Primary Dependencies**: Laravel 12, Inertia.js v3, Tailwind CSS
**Storage**: PostgreSQL (sin cambios de esquema; reutiliza `assessments`, `attempts`, `attempt_answers`, `assessment_finalizations`)
**Testing**: Pest (`php artisan test --compact tests/Feature/Assessments/`)
**Target Platform**: Web (monolito modular Laravel + Inertia Vue)
**Project Type**: Modular monolith web application
**Performance Goals**: Sin consultas adicionales relevantes; reutiliza `participantAttemptSummary` ya calculado en `AssessmentController::review`
**Constraints**: Regla de ocultamiento garantizada en backend (no solo en frontend) conforme a Constitución VIII (Seguridad)
**Scale/Scope**: Cambios acotados a `AssessmentController::review`, `Review.vue`, y pruebas Pest en `tests/Feature/Assessments/`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: Cumple. No introduce microservicios ni dependencias en Dominio/Aplicación; la lógica de finalización ya vive en `AssessmentRepository::participantAttemptSummary`.
- **II. Principios SOLID**: Cumple. Cambios acotados a presentación/controlador.
- **III. DRY, KISS, YAGNI**: Cumple. Reutiliza `participantAttemptSummary` y `EmptyState` del sistema de diseño sin crear tablas ni endpoints nuevos.
- **IV. Clean Code**: Cumple. Se validará con `vendor/bin/pint --dirty --format agent`.
- **V. Frontend con Vue y Componentes Reutilizables**: Cumple. Usa `<script setup>`, TypeScript y `EmptyState` / `Alert` / `Button`.
- **VI. Sistema de Diseño**: Cumple. Usa componentes base (`EmptyState`, `Alert`, `Button`, `Badge`).
- **VII. Calidad y Pruebas**: Cumple. Se agregarán pruebas Feature en Pest cubriendo todos los escenarios y casos límite.
- **VIII. Seguridad**: Cumple. El backend omite `questions` (con `student_answer` y `is_correct`) en el payload Inertia cuando `$isLearner && ! $summary['is_finalized']`.

## Project Structure

### Documentation (this feature)

```text
specs/033-exam-answers-before-finalization/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── review-visibility.md
└── checklists/
    └── requirements.md
```

### Source Code (repository root)

```text
app/Modules/Assessments/Infrastructure/Http/AssessmentController.php
resources/js/pages/Assessments/Review.vue
tests/Feature/Assessments/EarlyExamFinalizationTest.php
```

**Structure Decision**: Se modifican únicamente los archivos existentes del módulo `Assessments` y su vista `Review.vue` (plus pruebas Feature en `tests/Feature/Assessments/`), manteniendo intacto `Take.vue` que ya inicia limpio sin guardado parcial.

## Complexity Tracking

No hay violaciones a la Constitución que requieran justificación.
