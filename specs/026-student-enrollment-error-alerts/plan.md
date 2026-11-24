# Implementation Plan: Alertas de Inscripción Fallida en Vista de Estudiante

**Branch**: `026-student-enrollment-error-alerts` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/026-student-enrollment-error-alerts/spec.md)

**Input**: Feature specification from `/specs/026-student-enrollment-error-alerts/spec.md`

## Summary

Asegurar que todo intento fallido de inscripción en la vista de estudiante (`Student/MyClasses.vue` y catálogo `/courses` si aplica) muestre de inmediato una alerta modal centrada (`notifyError` vía `AlertDialogHost` / `useAlertDialog.ts`) con el mensaje específico de error devuelto por el backend (cruce de horarios, inscripción duplicada, grupo no disponible/inexistente, curso no publicado/no estudiantil, estudiante inactivo o error inesperado), así como confirmación modal de éxito (`notifySuccess`) cuando la inscripción se complete correctamente. El backend ya valida todas las reglas de negocio en `EloquentEnrollmentRepository::enrollInOffering` y `SelfEnrollStudentInOffering`, por lo que el cambio principal reside en el manejo explícito de `onError` y `onSuccess` en el frontend y su cobertura de pruebas (Vitest + Pest).

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 12) + TypeScript / Vue 3 (Composition API `<script setup>`)
**Primary Dependencies**: Inertia.js v3 (`@inertiajs/vue3`), `useAlertDialog` (`notifyError`, `notifySuccess`), `AlertDialogHost`
**Storage**: PostgreSQL (sin cambios de esquema; `enrollments`, `course_offerings`, `course_sessions`)
**Testing**: Pest (`tests/Feature/Scheduling/StudentSelfEnrollmentTest.php`) y Vitest (`resources/js/__tests__/StudentClasses.test.ts`)
**Target Platform**: Web (SSR + hidratación SPA con Vite)
**Project Type**: Monolito modular Laravel + Inertia Vue
**Performance Goals**: Respuesta modal inmediata (< 50 ms tras respuesta del servidor) sin recarga de página
**Constraints**: Cumplir `REQ-018` (usar `AlertDialog` / `useAlertDialog`, nunca `alert()`/`confirm()` nativos), mantener arquitectura hexagonal y `data-testid` existentes
**Scale/Scope**: Vista `Student/MyClasses.vue` (y `Courses/Index.vue` en autoinscripción) + pruebas unitarias/componente y feature

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS. Las reglas de cruce de horarios y matrícula permanecen exclusivamente en el backend (`Enrollments` / `Scheduling`); el frontend solo presenta los errores y confirmaciones.
- **III. DRY, KISS, YAGNI**: PASS. Se reutiliza `notifyError` y `notifySuccess` de `resources/js/composables/useAlertDialog.ts` sin crear nuevos componentes ni abstracciones.
- **V. Frontend con Vue y Componentes Reutilizables**: PASS. TypeScript estricto con `<script setup>` y composables existentes.
- **VI. Sistema de Diseño & XI. Interfaz y Experiencia de Usuario**: PASS. Usa `AlertDialogHost` (`role="alertdialog"`, foco atrapado, cierre por Escape/Enter y botón único "Entendido") según `REQ-018` y la Constitución XI.
- **VII. Calidad y Pruebas**: PASS. Se añadirán pruebas en Vitest (`StudentClasses.test.ts`) para todos los casos de error (`onError` con `course_offering_id`, `course`, `general` y respaldo genérico) y éxito (`onSuccess`), además de verificar `StudentSelfEnrollmentTest.php` en Pest.

*Post-Design Re-check*: PASS. Sin violaciones ni complejidad adicional que justificar.

## Project Structure

### Documentation (this feature)

```text
specs/026-student-enrollment-error-alerts/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── enrollment-alerts.md
└── checklists/
    └── requirements.md
```

### Source Code (repository root)

```text
app/Modules/Enrollments/
├── Application/SelfEnrollStudentInOffering.php       # Verifica estudiante activo
└── Infrastructure/EloquentEnrollmentRepository.php    # Reglas de negocio y mensajes DomainException

app/Modules/Scheduling/
└── Infrastructure/Http/StudentClassController.php     # Endpoint POST /my/classes/{offering}/enroll

resources/js/
├── composables/useAlertDialog.ts                      # notifyError / notifySuccess existentes
├── pages/Student/MyClasses.vue                        # Manejo onError / onSuccess en enrollInOffering
├── pages/Courses/Index.vue                            # Manejo onError / onSuccess en selfEnroll
└── __tests__/StudentClasses.test.ts                   # Pruebas de alertas modales de error y éxito

tests/Feature/Scheduling/
└── StudentSelfEnrollmentTest.php                      # Cobertura backend de todos los casos de rechazo
```

**Structure Decision**: Se mantiene la estructura modular existente; no se crean nuevos módulos ni tablas.

## Complexity Tracking

No hay violaciones a la Constitución.
