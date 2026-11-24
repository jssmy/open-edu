# Implementation Plan: Horas en Constancia, Exportación CSV Versionada, Copia de Cursos y Sesiones por Rango

**Branch**: `029-volunteering-hours-csv-copy-scheduling` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/029-volunteering-hours-csv-copy-scheduling/spec.md)

**Input**: Feature specification from `/specs/029-volunteering-hours-csv-copy-scheduling/spec.md`

## Summary

Implementar cuatro mejoras operativas integradas: (1) cálculo automático de horas dictadas desde las sesiones programadas en la **Constancia de Voluntariado** y su PDF; (2) cálculo automático e inhibición de campos manuales de fecha inicio/fin en **Programación Académica** junto con generador de sesiones por rango de fechas mostrando el día de la semana para descartar días; (3) versionado mensual `ddmmyyyy-vN` de la encuesta ONG y exportación CSV anónima por respuesta; y (4) duplicación completa de cursos existentes con validación de nombre distinto y único en estado borrador.

## Technical Context

**Language/Version**: PHP 8.4, TypeScript 5.x  
**Primary Dependencies**: Laravel 12/13, Inertia.js v3, Vue 3 (Composition API `<script setup>`), Tailwind CSS v3  
**Storage**: PostgreSQL / SQLite (testing), `Storage::disk('local')` para PDFs y portadas copiadas  
**Testing**: Pest 4 (`php artisan test --compact`), Laravel Pint (`vendor/bin/pint --dirty --format agent`)  
**Target Platform**: Aplicación web monolítica modular  
**Project Type**: Web application (Monolito Modular Hexagonal `app/Modules/` + SPA Vue 3 `resources/js/`)  
**Performance Goals**: Exportación CSV en streaming (`streamDownload`) sin cargar grandes volúmenes en memoria; consultas sin N+1  
**Constraints**: Arquitectura Hexagonal estricta; CSV anónimo sin identidad docente; copia de cursos en transacción atómica  
**Scale/Scope**: Módulos `Volunteering`, `Scheduling`, `Courses`, `database/migrations/` y vistas Vue en `Admin/Volunteering/`, `Scheduling/` y `Courses/`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS — Cada funcionalidad vive en su módulo correspondiente (`Volunteering`, `Scheduling`, `Courses`) sin acoplamiento indebido.
- **II. Principios SOLID**: PASS — Nuevo caso de uso dedicado `CopyCourse` en `Courses\Application` y exportación CSV vía caso de uso/repositorio en `Volunteering`.
- **III. DRY, KISS, YAGNI**: PASS — Generación de sesiones por rango en el formulario existente sin endpoints superfluos; cálculo de fechas y horas desde la única fuente de verdad (`course_sessions`).
- **IV. Clean Code & Pint**: PASS — Validado con Pint y TypeScript.
- **V. Frontend con Vue & VI. Sistema de Diseño**: PASS — Reutiliza `Modal`, `Input`, `Button`, `Badge`, `Alert` del sistema de diseño.
- **VII. Calidad y Pruebas**: PASS — Pruebas Feature en Pest para los 4 flujos.
- **VIII. Seguridad**: PASS — Rutas protegidas por `can:volunteering.manage`, `can:scheduling.manage` y `can:courses.manage`; CSV con escape seguro y anonimato garantizado.

**Post-Design Re-check**: PASS — Sin violaciones ni complejidad injustificada.

## Project Structure

### Documentation (this feature)

```text
specs/029-volunteering-hours-csv-copy-scheduling/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── volunteering-scheduling-courses-contracts.md
└── tasks.md             # Generado por /speckit-tasks
```

### Source Code (repository root)

```text
app/Modules/
├── Courses/
│   ├── Application/CopyCourse.php
│   └── Infrastructure/Http/CourseController.php + Requests/CopyCourseRequest.php
├── Scheduling/
│   ├── Application/SaveSchedule.php
│   └── Infrastructure/Http/Requests/SaveScheduleRequest.php
└── Volunteering/
    ├── Domain/VolunteerConstancy.php + VolunteeringRepository.php
    ├── Application/ExportSurveyResponsesCsv.php + SaveSurveyQuestion.php (+ Reorder/Toggle/Delete)
    └── Infrastructure/
        ├── EloquentVolunteeringRepository.php
        ├── VolunteerConstancyPdfGenerator.php
        ├── Persistence/SurveyVersionModel.php + SurveySubmissionModel.php + VolunteerConstancyModel.php
        └── Http/AdminSurveyQuestionController.php

database/migrations/                           # total_hours en volunteer_constancies, survey_versions, survey_version en survey_submissions
routes/web.php                                 # POST /courses/{course}/copy, GET /admin/volunteering/responses/export
resources/js/pages/
├── Courses/Show.vue                           # Botón y modal Copiar curso
├── Scheduling/Index.vue                       # Labels calculados starts_on/ends_on + generador rango con día de semana
└── Admin/Volunteering/
    ├── SurveyResponses.vue                    # Botón Exportar CSV + badge versión
    └── ConstancyRequestDetail.vue             # Mostrar total_hours

tests/Feature/
├── Courses/
├── Scheduling/
└── Volunteering/
```

**Structure Decision**: Se mantiene la arquitectura hexagonal existente en `app/Modules/` y vistas Inertia/Vue en `resources/js/pages/`.

## Complexity Tracking

> Sin violaciones a la Constitución.
