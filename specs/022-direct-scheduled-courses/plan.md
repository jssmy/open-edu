# Implementation Plan: Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica

**Branch**: `022-direct-scheduled-courses` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/022-direct-scheduled-courses/spec.md)

**Input**: Feature specification from `/specs/022-direct-scheduled-courses/spec.md`

## Summary

Eliminar por completo el catálogo y flujo de categorías de cursos (`course_categories`, `category_id`), el módulo de matrícula administrativa (`/enrollments`, reporte `/reports/enrollments`) y los límites de cupos máximos (`max_capacity`), reemplazando la clasificación por un selector directo de **rol destinatario** (`target_role`) en el curso. Los cursos dirigidos al rol `estudiante` pasan a estar disponibles en **Mis Clases** (`/my/classes`) únicamente después de publicarse su programación académica (`CourseOffering` en estado `publicada` o `en_curso`), permitiendo al estudiante automatricularse y desinscribirse libremente mientras visualiza su horario en `ScheduleCalendar` (FullCalendar) y el backend valida unicidad de grupo por curso y ausencia de cruces de horario mediante `ConflictDetector`. Los cursos dirigidos a otros roles (como `docente`) quedan disponibles en `/courses` al publicarse el curso, sin pasar por Programación Académica.

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 13) + TypeScript / Vue 3 (Inertia.js v3)  
**Primary Dependencies**: `laravel/framework`, `inertiajs/inertia-laravel`, `spatie/laravel-permission`, `@fullcalendar/vue3`, `tailwindcss` v3  
**Storage**: PostgreSQL (migraciones Eloquent para eliminar `course_categories`, `courses.category_id`, `course_offerings.max_capacity` y consolidar `courses.target_role`)  
**Testing**: Pest 4 (`php artisan test --compact`) + Vitest (`npm run test`)  
**Target Platform**: Web application (SSR/SPA con Vite + Inertia.js)  
**Project Type**: Monolito modular con arquitectura hexagonal (`app/Modules/` + `resources/js/`)  
**Performance Goals**: Validación transaccional de cruces y disponibilidad en <200ms sobre consultas indexadas  
**Constraints**: Cumplimiento estricto de la Constitución (arquitectura hexagonal, controladores delgados, reutilización de `ScheduleCalendar`, `CourseCard`, `AlertDialog` y `ConflictDetector`)  
**Scale/Scope**: Módulos `Courses`, `Scheduling`, `Enrollments`, `Reports`, `Identity` y vistas Vue en `Courses/`, `Scheduling/`, `Student/MyClasses.vue` y `layouts/AppLayout.vue`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS — Los casos de uso (`SelfEnrollStudentInOffering`, `SelfUnenrollStudentFromOffering`, actualización de `GetStudentClasses`) viven en `Application/`, las reglas de conflicto en `Domain/` (`ConflictDetector`) y los controladores (`StudentClassController`, `CourseController`, `SchedulingController`) permanecen delgados con `FormRequest`.
- **II. Principios SOLID & III. DRY, KISS, YAGNI**: PASS — Se elimina código muerto (`CourseCategory`, `EnrollmentController` administrativo, `max_capacity`) y se reutilizan `ConflictDetector`, `CourseCard`, `ScheduleCalendar` y `AlertDialog`.
- **IV. Clean Code**: PASS — Código formateado con Laravel Pint y tipado estricto en PHP 8.4 y TypeScript.
- **V. Frontend con Vue & VI. Sistema de Diseño**: PASS — Componentes `<script setup lang="ts">`, tokens institucionales y componentes base existentes.
- **VII. Calidad y Pruebas**: PASS — Se actualizarán/crearán pruebas Feature en Pest para automatrícula, validación de cruces, disponibilidad post-publicación en Programación Académica, eliminación de categorías/matrícula y pruebas Vitest de `MyClasses.vue` / `CourseCard.vue`.
- **VIII. Seguridad**: PASS — Validación de roles y pertenencia en backend; rutas administrativas eliminadas y endpoints de automatrícula protegidos para estudiantes activos.
- **XI. Interfaz y Experiencia de Usuario**: PASS — `ScheduleCalendar` (FullCalendar) para horario del estudiante en `MyClasses.vue` y `AlertDialog` para confirmación de desinscripción.

## Project Structure

### Documentation (this feature)

```text
specs/022-direct-scheduled-courses/
├── plan.md              # Este archivo
├── research.md          # Phase 0: decisiones de consolidación y eliminación
├── data-model.md        # Phase 1: esquema actualizado y reglas de integridad
├── quickstart.md        # Phase 1: guía de validación end-to-end
├── contracts/
│   └── http-contracts.md # Phase 1: endpoints retirados, modificados y nuevos
└── tasks.md             # Phase 2 (/speckit-tasks)
```

### Source Code (repository root)

```text
app/Modules/
├── Courses/
│   ├── Domain/              # CourseRepository (sin category_id, con target_role)
│   ├── Application/         # Eliminar CreateCourseCategory; ajustar CreateCourse/UpdateCourse
│   └── Infrastructure/      # Eliminar CourseCategory, CourseCategoryController, SaveCourseCategoryRequest
├── Scheduling/
│   ├── Domain/              # ConflictDetector, CourseOffering (sin max_capacity)
│   ├── Application/         # GetStudentClasses (incluir availableCourses), SaveSchedule (sin max_capacity)
│   └── Infrastructure/      # StudentClassController (enroll/unenroll), SchedulingController (filtrar target_role=estudiante)
├── Enrollments/
│   ├── Application/         # Retirar EnrollStudent admin; mantener/adaptar SelfEnrollStudentInOffering & SelfUnenroll
│   └── Infrastructure/      # Eliminar EnrollmentController y requests administrativos
├── Reports/
│   └── Infrastructure/      # Eliminar endpoint/vista de reporte de matrículas
└── Identity/
    └── Domain/              # Actualizar PermissionDictionary (retirar enrollments.manage)

database/
├── migrations/              # Nueva migración: drop course_categories, drop category_id, drop max_capacity, add/migrate target_role
└── seeders/                 # Eliminar CourseCategorySeeder; actualizar TeacherCoursesSeeder y RolesAndPermissionsSeeder

resources/js/
├── layouts/AppLayout.vue    # Retirar enlaces de Matrícula y Reporte de Matrículas
├── components/              # CourseCard.vue (sin badge de categoría)
└── pages/
    ├── Courses/             # Index.vue, Edit.vue, Show.vue (selector target_role, sin categorías; eliminar Enrollments.vue)
    ├── Enrollments/         # Eliminar Index.vue
    ├── Scheduling/          # Index.vue (sin cupo máximo)
    └── Student/MyClasses.vue # Horario FullCalendar + cursos disponibles para automatrícula y desinscripción

routes/web.php               # Retirar rutas de categorías, matrículas admin y reporte de matrículas; agregar POST/DELETE /my/classes/{offering}/enroll|unenroll
tests/                       # Actualizar/agregar pruebas Feature/Unit (Pest) y Vitest
```

**Structure Decision**: Se mantiene la estructura monolítica modular hexagonal existente en `app/Modules/` y frontend Inertia + Vue 3 en `resources/js/`, retirando únicamente los artefactos de categorías y matrícula administrativa y extendiendo `Scheduling` (`StudentClassController`, `GetStudentClasses`, `MyClasses.vue`) para la automatrícula estudiantil con validación de cruces.

## Complexity Tracking

No hay violaciones a la Constitución; no se requiere justificación adicional.
