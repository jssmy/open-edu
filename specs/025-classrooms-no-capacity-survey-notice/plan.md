# Implementation Plan: Aulas sin Cupos y Banner Informativo Post-Encuesta ONG

**Branch**: `025-classrooms-no-capacity-survey-notice` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/025-classrooms-no-capacity-survey-notice/spec.md)  
**Input**: Feature specification from `/specs/025-classrooms-no-capacity-survey-notice/spec.md`

## Summary

1. **Aulas sin cupos (`Scheduling`)**: Eliminar la exposición, validación y visualización de capacidad/cupos en el módulo de gestión de aulas (`/scheduling/classrooms`) y en los selectores de programación académica (`/scheduling`, `/scheduling/pending`), manteniendo compatibilidad con registros existentes en base de datos.
2. **Banner informativo y anonimato de encuesta ONG (`Volunteering`)**: Mostrar un banner de alerta (`Alert.vue` del sistema de diseño) tanto en el formulario de encuesta ONG (antes de enviar) como inmediatamente después de enviar la encuesta y solicitar el certificado/constancia (vía flash de sesión en la redirección), indicando que la encuesta es anónima y no influye en la emisión del reconocimiento. Además, desvincular las respuestas de la encuesta de la vista de detalle de solicitud del docente (`/admin/volunteering/requests/{id}`) y exponerlas de forma anónima en una vista dedicada (`/admin/volunteering/responses`).

## Technical Context

**Language/Version**: PHP 8.4, TypeScript 5.x, Vue 3 (`<script setup lang="ts">`)  
**Primary Dependencies**: Laravel 12/13, Inertia.js v3, Tailwind CSS v3, Spatie Laravel Permission  
**Storage**: PostgreSQL (Eloquent ORM en capa de infraestructura)  
**Testing**: Pest 4 (Feature & Unit tests), Vitest (componentes Vue)  
**Target Platform**: Web application (SPA con Inertia.js)  
**Project Type**: Monolito Modular con Arquitectura Hexagonal (`app/Modules/` + `resources/js/`)  
**Performance Goals**: Respuesta estándar de aplicación web (<200ms en consultas paginadas)  
**Constraints**: Respetar sistema de diseño (`Alert.vue`, `Table.vue`, `Modal.vue`), arquitectura hexagonal y reglas de autorización en backend (`can:scheduling.manage`, `can:volunteering.manage`, `can:volunteering.request`)  
**Scale/Scope**: 2 módulos afectados (`Scheduling`, `Volunteering`), ~12 archivos entre backend, frontend y pruebas.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS — Cambios acotados a los módulos `Scheduling` y `Volunteering`, respetando casos de uso en `Application/`, puertos en `Domain/` y controladores/repositorios en `Infrastructure/`.
- **II-IV. SOLID, DRY, KISS, YAGNI, Clean Code**: PASS — Se reutiliza `Alert.vue` del sistema de diseño y `HandleInertiaRequests` para el flash; no se crean migraciones destructivas innecesarias ni abstracciones extra.
- **V-VI. Vue + TypeScript + Sistema de Diseño**: PASS — Uso exclusivo de componentes del sistema de diseño (`Alert.vue`, `Table.vue`, `Card.vue`, `Pagination.vue`) y props tipadas en TypeScript.
- **VII-VIII. Calidad, Pruebas y Seguridad**: PASS — Se actualizan y agregan pruebas Pest y Vitest; la autorización por permisos en backend se mantiene estricta y el anonimato en administración se garantiza desde las consultas/proyecciones del servidor.

*Re-check post-Phase 1*: PASS — Todos los contratos y modelos de datos respetan la separación hexagonal y el sistema de diseño sin violaciones.

## Project Structure

### Documentation (this feature)

```text
specs/025-classrooms-no-capacity-survey-notice/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── ui-and-http-contracts.md
└── tasks.md             # (/speckit-tasks)
```

### Source Code (repository root)

```text
app/
├── Http/Middleware/HandleInertiaRequests.php
└── Modules/
    ├── Scheduling/
    │   ├── Application/ManageClassrooms.php
    │   ├── Domain/ScheduleRepository.php
    │   └── Infrastructure/Http/
    │       ├── ClassroomController.php
    │       ├── SchedulingController.php
    │       └── Requests/SaveClassroomRequest.php
    └── Volunteering/
        ├── Application/
        │   ├── GetConstancyRequestDetail.php
        │   └── ListAnonymousSurveyResponses.php
        ├── Domain/VolunteeringRepository.php
        └── Infrastructure/
            ├── EloquentVolunteeringRepository.php
            └── Http/
                ├── AdminSurveyQuestionController.php (o AdminSurveyResponseController.php)
                └── TeacherVolunteeringController.php

resources/js/pages/
├── Scheduling/
│   ├── Classrooms.vue
│   ├── Index.vue
│   └── Pending.vue
├── Teacher/Volunteering/
│   ├── Index.vue
│   └── SurveyForm.vue
└── Admin/Volunteering/
    ├── ConstancyRequestDetail.vue
    ├── SurveyQuestions.vue
    └── SurveyResponses.vue

tests/Feature/
├── Scheduling/
│   └── ClassroomPeriodTest.php
└── Volunteering/
    ├── AdminConstancyRequestsTest.php
    └── TeacherVolunteeringSurveyTest.php
```

**Structure Decision**: Se mantiene la estructura modular hexagonal existente en `app/Modules/{Scheduling,Volunteering}` y las páginas Inertia en `resources/js/pages/`.

## Complexity Tracking

No hay violaciones a la Constitución; no se requiere justificación adicional.
