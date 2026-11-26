# Implementation Plan: Alumnos Inscritos y Exámenes Rendidos por Clase para Docentes

**Branch**: `031-teacher-class-students-exams` | **Date**: 2026-11-26 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/031-teacher-class-students-exams/spec.md)

**Input**: Feature specification from `specs/031-teacher-class-students-exams/spec.md`

## Summary

Permitir que un docente autenticado, desde su listado de clases asignadas (`/my/classes`), acceda al listado paginado y buscable de estudiantes inscritos en una clase (`CourseOffering`) específica, visualice un resumen de evaluaciones rendidas por alumno y consulte el detalle de las evaluaciones publicadas del curso de esa clase (estado, calificación, resultado y acceso en modo solo lectura al último intento completado). Se reutilizan `SchedulePolicy::viewOwn`, los modelos modulares existentes (`CourseOffering`, `Enrollment`, `Student`, `Assessment`, `Attempt`) y la vista de solo lectura `Assessments/Review.vue`, manteniendo la arquitectura hexagonal por módulos y los componentes del sistema de diseño (`Table`, `Pagination`, `Badge`, `EmptyState`, `useListFilters`).

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 13.17, Inertia Laravel 3.7) · TypeScript 6.0 (Vue 3.5, Inertia Vue 3.11)  
**Primary Dependencies**: `spatie/laravel-permission` 8.3, `tailwindcss` 4.0, `@inertiajs/vue3`, sistema de diseño interno (`resources/js/design-system/`)  
**Storage**: PostgreSQL / SQLite (Eloquent ORM en capa de infraestructura, sin nuevas migraciones requeridas)  
**Testing**: Pest 4 (`pestphp/pest` 4.7) para pruebas Feature/Unit/Arch; Vitest (`vitest` 5.1) + `vue-tsc` + ESLint + Laravel Pint  
**Target Platform**: Aplicación Web SPA monolítica (Laravel + Inertia.js v3 + Vue 3)  
**Project Type**: Monolito modular con arquitectura hexagonal (`app/Modules/*` + `resources/js/*`)  
**Performance Goals**: Paginación en servidor (15 registros por página por defecto), consultas agregadas sin N+1 para progreso y resumen de exámenes  
**Constraints**: Cero edición de calificaciones o matrículas por parte del docente; vistas estrictamente acotadas a la clase asignada y únicamente al último intento completado  
**Scale/Scope**: 2 nuevas vistas Inertia para docente (`Teacher/ClassStudents.vue` y `Teacher/ClassStudentAssessments.vue` o vista integrada acotada), reutilización de `Assessments/Review.vue`, ~2 casos de uso en `Scheduling`/`Assessments`, 3 rutas protegidas bajo `scheduling.view-own`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación Pre-Diseño | Evaluación Post-Diseño |
|---|---|---|
| **I. Monolito Modular con Arquitectura Hexagonal** | Cumple. Controladores delgados que delegan a casos de uso (`GetClassStudents`, `GetClassStudentAssessments`) sin lógica de negocio en controladores ni Vue. | Cumple. Los casos de uso consultan datos en infraestructura/aplicación y devuelven DTOs/arrays tipados hacia Inertia. |
| **II. Principios SOLID** | Cumple. Responsabilidad única separando el listado de alumnos de la clase y el detalle de evaluaciones del alumno en la clase. | Cumple. Sin interfaces innecesarias ni clases sobrecargadas. |
| **III. DRY, KISS, YAGNI** | Cumple. Se reutiliza `SchedulePolicy::viewOwn`, `Assessments/Review.vue`, `Table`, `Pagination` y `useListFilters`. | Cumple. No se crean tablas nuevas ni duplicados de la vista de revisión de exámenes. |
| **IV. Clean Code** | Cumple. Tipado estricto en PHP 8.4 y TypeScript, validado con Pint, `vue-tsc` y ESLint. | Cumple. |
| **V. Frontend con Vue y Componentes Reutilizables** | Cumple. `<script setup lang="ts">`, props tipados, composables existentes. | Cumple. |
| **VI. Sistema de Diseño** | Cumple. Uso exclusivo de `AppLayout`, `Table`, `Pagination`, `Badge`, `Button`, `Card`, `EmptyState`, `IconButton`. | Cumple. |
| **VII. Calidad y Pruebas** | Cumple. Pruebas Pest Feature cubriendo autorización (docente asignado por oferta o sesión vs no asignado), paginación, búsqueda, estado vacío y solo último intento completado. | Cumple. |
| **VIII. Seguridad** | Cumple. Autorización en backend mediante `SchedulePolicy::viewOwn` y verificación de pertenencia del estudiante a la `CourseOffering` y del examen al curso de la oferta. | Cumple. Cierra brecha de privacidad entre ofertas y cursos distintos. |
| **IX–XII. Errores, Dependencias, UX, IA** | Cumple. Cero dependencias nuevas; listado tabular con `Table` + `Pagination` + `useListFilters` en URL (`?q=&page=`), estados vacíos diferenciados. | Cumple. |

## Project Structure

### Documentation (this feature)

```text
specs/031-teacher-class-students-exams/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
│   └── routes.md        # Contratos HTTP/Inertia para docente por clase
└── tasks.md             # Phase 2 output (/speckit-tasks command)
```

### Source Code (repository root)

```text
app/Modules/Scheduling/
├── Application/
│   ├── GetClassStudents.php              # Caso de uso: alumnos inscritos en la clase + progreso + resumen exámenes
│   └── GetClassStudentAssessments.php    # Caso de uso: evaluaciones del curso de la clase para un alumno inscrito
└── Infrastructure/
    └── Http/
        └── TeacherClassController.php    # Nuevos métodos: students(), studentAssessments(), reviewStudentAssessment()

app/Modules/Assessments/
└── Infrastructure/
    ├── Http/AssessmentController.php     # Soporte opcional de contexto de clase o delegación desde TeacherClassController
    └── Policies/AssessmentPolicy.php     # Asegurar autorización docente por oferta/sesión cuando corresponda

resources/js/pages/Teacher/
├── Classes.vue                           # Agregar acción "Ver Alumnos" en cada tarjeta de clase
├── ClassStudents.vue                     # Tabla paginada y buscable de alumnos inscritos en la clase
└── ClassStudentAssessments.vue           # Evaluaciones del curso de la clase rendidas por el alumno + enlace a revisión

routes/web.php                            # Rutas bajo can:scheduling.view-own para alumnos de clase y sus exámenes

tests/Feature/Scheduling/
└── TeacherClassStudentsExamsTest.php     # Pruebas Pest Feature de flujo completo y autorización
```

**Structure Decision**: Se mantiene el monolito modular existente ubicando los casos de uso y endpoints de clase docente en `App\Modules\Scheduling` (en `TeacherClassController` y `Application/`), reutilizando las entidades de `Enrollments`, `Students`, `Progress` y `Assessments`, y la página `Assessments/Review.vue` para la revisión de solo lectura.

## Complexity Tracking

> No hay violaciones a la Constitución que requieran justificación.
