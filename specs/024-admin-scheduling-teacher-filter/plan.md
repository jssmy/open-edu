# Implementation Plan: Programación Académica Global con Filtro y Color por Docente

**Branch**: `024-admin-scheduling-teacher-filter` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/024-admin-scheduling-teacher-filter/spec.md)
**Input**: Feature specification from `/specs/024-admin-scheduling-teacher-filter/spec.md`

## Summary

Eliminar el banner superior "Gestión por docente" y su selector en `/scheduling`, cambiar el comportamiento por defecto del backend (`SchedulingController::index`) para mostrar las programaciones de todos los docentes al ingresar sin filtro, reubicar el filtro por docente dentro de la barra de filtros existente (afectando tanto al calendario como a la tabla) y dotar a `useScheduleCalendar` / `ScheduleCalendar` de un modo de coloreado determinista por docente (`colorBy = 'teacher'`) exclusivo para la vista administrativa, manteniendo intacto el coloreado por curso en `/my/schedule`.

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 12) + TypeScript / Vue 3 (`<script setup>`)  
**Primary Dependencies**: Inertia.js v3, FullCalendar (`@fullcalendar/vue3`), Tailwind CSS v4, Pest (backend tests), Vitest + `@vue/test-utils` (frontend tests)  
**Storage**: PostgreSQL / SQLite (sin cambios de esquema; `course_offerings` y `course_sessions` ya almacenan `teacher_id`)  
**Testing**: `php artisan test --compact` (Pest) + `npx vitest run` (Vitest)  
**Target Platform**: Web application (desktop & responsive)  
**Project Type**: Monolito modular Laravel + Inertia Vue 3  
**Performance Goals**: Renderizado y filtrado inmediato en `/scheduling` manteniendo el límite existente de 500 ofertas en calendario y paginación de 10 filas en tabla  
**Constraints**: No alterar el comportamiento de coloreado por curso en `/my/schedule` (`REQ-021`); usar componentes del sistema de diseño (`Select`/`SearchableSelect`, `Button`, `ScheduleCalendar`); seguir arquitectura hexagonal y convenciones de `AGENTS.md`  
**Scale/Scope**: 1 controlador (`SchedulingController`), 1 composable (`useScheduleCalendar.ts`), 1 componente base (`ScheduleCalendar.vue`), 1 página (`Scheduling/Index.vue`) y 2–3 archivos de pruebas

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS — El cambio en backend es únicamente de presentación/consulta en `SchedulingController::index` (eliminando el default al primer docente); no se introduce lógica de negocio ni acoplamientos nuevos.
- **II. Principios SOLID**: PASS — `useScheduleCalendar` parametriza la estrategia de agrupación cromática (`course` vs `teacher`) sin duplicar el mapeo de eventos.
- **III. DRY, KISS, YAGNI**: PASS — Se reutiliza el composable `useScheduleCalendar`, el componente `ScheduleCalendar` y la barra de filtros existente con `useListFilters`. No se crean tablas ni columnas nuevas en BD.
- **IV. Clean Code**: PASS — Se mantienen tipos estrictos en TypeScript, nombres descriptivos y formateo con Pint/ESLint.
- **V. Frontend con Vue y Componentes Reutilizables**: PASS — `<script setup lang="ts">`, props tipadas (`colorBy?: 'course' | 'teacher'`), lógica en composable.
- **VI. Sistema de Diseño**: PASS — Paleta accesible con contraste blanco (`#ffffff`) sobre tonos oscuros y componentes del sistema de diseño.
- **VII. Calidad y Pruebas**: PASS — Se actualizan pruebas Feature en Pest (`SchedulingTeacherFilterTest.php`) y pruebas unitarias/componentes en Vitest (`SchedulingIndex.test.ts`, `ScheduleCalendar.test.ts`).
- **VIII. Seguridad**: PASS — Se conserva `Gate::authorize('scheduling.manage')` en `SchedulingController::index`.
- **XI. Interfaz y Experiencia de Usuario**: PASS — Usa `FullCalendar` (`ScheduleCalendar`), `Table`, `Pagination` y `useListFilters` sincronizado en URL (`?teacher=`).

## Project Structure

### Documentation (this feature)

```text
specs/024-admin-scheduling-teacher-filter/
├── plan.md              # This file
├── research.md          # Phase 0 research decisions
├── data-model.md        # Phase 1 entities & color mapping model
├── quickstart.md        # Phase 1 validation guide
├── contracts/           # Phase 1 UI/Inertia prop contracts
│   └── scheduling-ui-contract.md
└── tasks.md             # Phase 2 output (/speckit-tasks)
```

### Source Code (repository root)

```text
app/Modules/Scheduling/Infrastructure/Http/
└── SchedulingController.php                      # Default teacher filter = '' (all teachers)

resources/js/
├── composables/
│   └── useScheduleCalendar.ts                    # Add colorBy: 'course' | 'teacher' & deterministic teacher palette
├── design-system/
│   └── ScheduleCalendar.vue                      # Accept colorBy prop (default 'course')
└── pages/Scheduling/
    └── Index.vue                                 # Remove "Gestión por docente" banner; add teacher filter to filter bar; pass color-by="teacher"

tests/Feature/
└── SchedulingTeacherFilterTest.php               # Assert default shows all teachers; ?teacher=id filters

resources/js/__tests__/
├── SchedulingIndex.test.ts                       # Assert no banner, teacher filter in bar, modal trigger present
└── ScheduleCalendar.test.ts                      # Assert teacher-based color assignment & teacher name display
```

**Structure Decision**: Se modifica exclusivamente la capa HTTP del módulo `Scheduling` y los componentes frontend de calendario/programación existentes, sin crear nuevos módulos ni migraciones.

## Complexity Tracking

No hay desviaciones de la constitución ni complejidad adicional que justificar.
