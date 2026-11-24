# Implementation Plan: Ciclo de Vida, Eliminación con Riesgo y Solo Lectura de Evaluaciones Publicadas

**Branch**: `027-assessment-lifecycle-delete-readonly` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/027-assessment-lifecycle-delete-readonly/spec.md)

**Input**: Feature specification from `/specs/027-assessment-lifecycle-delete-readonly/spec.md`

## Summary

Completar el ciclo de vida de las evaluaciones (exámenes) de cursos con estados **Borrador** y **Publicado**:
1. **Inmutabilidad tras publicar**: bloquear en `EloquentAssessmentRepository::update` cualquier edición de una evaluación ya publicada (`is_published = true`) lanzando `DomainException`, y en `Assessments/Edit.vue` mostrar todos los campos y preguntas en modo solo lectura (`readonly`/inhabilitados + `RichTextContent` para texto enriquecido), ocultar acciones de edición/guardado/publicación y mostrar un banner informativo explicando que la evaluación publicada no puede modificarse.
2. **Eliminación con alerta de riesgo y borrado de intentos**: habilitar `EloquentAssessmentRepository::delete` para eliminar evaluaciones (en borrador o publicadas) junto con todos sus intentos y respuestas asociadas dentro de una transacción atómica, y agregar el botón de eliminación con confirmación modal previa de peligro (`requestAlertDialog`, `variant: 'danger'`) tanto en `Courses/Show.vue` como en `Assessments/Edit.vue`.

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 12) + TypeScript / Vue 3 (`<script setup>`)
**Primary Dependencies**: Inertia.js v3, `useAlertDialog` (`requestAlertDialog`, `notifyError`, `notifySuccess`), `RichTextContent`
**Storage**: PostgreSQL (`assessments`, `questions`, `choices`, `attempts`, `attempt_answers`) — sin nuevas migraciones
**Testing**: Pest (`tests/Feature/Assessments/AssessmentManagementTest.php`, `ConcurrentAssessmentUpdateTest.php`) y Vitest (`resources/js/__tests__/`)
**Target Platform**: Web (SSR + SPA Inertia)
**Project Type**: Monolito modular Laravel + Inertia Vue
**Performance Goals**: Eliminación atómica en una transacción; transición inmediata a solo lectura tras publicar
**Constraints**: Cumplir `REQ-018` (alertas vía `AlertDialog`), Constitución I (reglas críticas en backend) y XI (confirmación previa en acciones destructivas)
**Scale/Scope**: Módulo `Assessments` (repositorio) + vistas `Assessments/Edit.vue`, `Courses/Show.vue` y `Input.vue`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS. La regla de inmutabilidad de evaluaciones publicadas y la eliminación atómica de intentos residen en `EloquentAssessmentRepository` (infraestructura del módulo `Assessments`).
- **III. DRY, KISS, YAGNI**: PASS. Se reutiliza `RichTextContent.vue` para mostrar contenido enriquecido en solo lectura y `requestAlertDialog` / `notifySuccess` / `notifyError` existentes.
- **V. Frontend con Vue y Componentes Reutilizables**: PASS. Se extiende `Input.vue` con prop opcional `readonly?: boolean` manteniendo compatibilidad total.
- **VI & XI. Sistema de Diseño y UX**: PASS. Confirmación destructiva obligatoria con `requestAlertDialog` (`variant: 'danger'`) antes de eliminar, nunca `confirm()` nativo.
- **VII. Calidad y Pruebas**: PASS. Se cubren todos los escenarios en Pest (`AssessmentManagementTest.php`) y Vitest.

*Post-Design Re-check*: PASS.

## Project Structure

### Documentation (this feature)

```text
specs/027-assessment-lifecycle-delete-readonly/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── assessment-lifecycle.md
└── checklists/
    └── requirements.md
```

### Source Code (repository root)

```text
app/Modules/Assessments/
├── Infrastructure/EloquentAssessmentRepository.php   # Bloquear update si is_published; eliminar intentos al borrar
└── Infrastructure/Http/AssessmentController.php      # Endpoints update/destroy/publish existentes

resources/js/
├── design-system/Input.vue                           # Soporte prop readonly?: boolean
├── pages/Assessments/Edit.vue                        # Modo solo lectura publicado, badge estado, botón eliminar con riesgo
├── pages/Courses/Show.vue                            # Botón eliminar evaluación con alerta de riesgo y toast de éxito
└── __tests__/AssessmentEdit.test.ts                  # Pruebas de solo lectura y eliminación con alerta de riesgo

tests/Feature/Assessments/
└── AssessmentManagementTest.php                      # Pruebas Pest: bloqueo edición publicada, eliminación con intentos
```

**Structure Decision**: Se mantiene la arquitectura existente sin crear nuevas tablas ni módulos.

## Complexity Tracking

Sin violaciones a la Constitución.
