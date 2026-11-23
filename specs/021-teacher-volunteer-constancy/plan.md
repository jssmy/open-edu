# Implementation Plan: Constancia de Voluntariado Docente y Encuesta de Experiencia ONG

**Branch**: `021-teacher-volunteer-constancy` | **Date**: 2026-11-22 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/021-teacher-volunteer-constancy/spec.md)

**Input**: Feature specification from `/specs/021-teacher-volunteer-constancy/spec.md`

## Summary

Implementar un nuevo módulo de dominio (`Volunteering`) dentro del monolito modular Laravel + Inertia/Vue 3 para gestionar:
1. **Encuestas de experiencia ONG (Admin)**: CRUD completo, reordenamiento con `vuedraggable`, activación/desactivación y eliminación de preguntas (`texto abierto`, `escala de valoración 1-5`, `selección única`, `selección múltiple`).
2. **Flujo de Constancia de Voluntariado (Docente)**: Vista dedicada `"Constancias de Voluntariado"` donde el docente visualiza sus cursos programados (`course_offerings`) en estado `finished`, responde la encuesta activa (persistiendo una **copia inmutable / snapshot** de cada pregunta junto a su respuesta) y genera automáticamente una solicitud en estado `pending`. Si una solicitud es `rejected`, el docente ve el motivo y puede volver a enviar la encuesta para generar una nueva solicitud.
3. **Bandeja de Solicitudes y Emisión PDF (Admin)**: Listado paginado en servidor con filtros (`Table`, `Pagination`, `useListFilters`), vista de detalle con lectura de respuestas desde los snapshots históricos, y acciones de aprobación (emisión de PDF nativo horizontal almacenado en `storage/app/private/volunteer-constancies/` con `file_url` en BD) o rechazo con motivo.

## Technical Context

**Language/Version**: PHP 8.3/8.4 (Laravel 13.17, Inertia.js v3 `inertiajs/inertia-laravel ^3.7`), TypeScript 6.0, Vue 3.5 (`<script setup lang="ts">`, `@inertiajs/vue3 ^3.11`)  
**Primary Dependencies**: `spatie/laravel-permission ^8.3`, `vuedraggable ^4.1.0`, Tailwind CSS v4 (`@tailwindcss/vite ^4.0.0`), generador PDF nativo en PHP (mismo patrón sin dependencias externas que `CertificatePdfGenerator`)  
**Storage**: PostgreSQL (en producción) / SQLite en entorno de pruebas si aplica, gestionado con migraciones Laravel versionadas; archivos PDF almacenados en `Storage::disk('local')` bajo `volunteer-constancies/{code}.pdf`  
**Testing**: Pest 4 (`pestphp/pest ^4.7`, Feature, Unit, Arch), Vitest (`vitest ^5.1.0`), Laravel Pint (`laravel/pint ^1.27`), ESLint + `vue-tsc`  
**Target Platform**: Aplicación web monolítica modular (Linux/macOS server + navegadores modernos desktop/móvil)  
**Project Type**: Monolito Modular Web (Laravel + Inertia.js + Vue 3)  
**Performance Goals**: Listados paginados en servidor (15 registros/página), consultas sin N+1 (eager loading), generación síncrona de PDF < 200 ms  
**Constraints**: Arquitectura Hexagonal estricta (`Domain` y `Application` sin dependencias de Eloquent, Facades ni Vue), autorización en backend mediante Policies/Gates y permisos Spatie, UI cumpliendo sistema de diseño (sin `alert`/`confirm` nativos, `vuedraggable` para reordenar, `Table` + `Pagination` + `useListFilters` + `IconButton` + `AlertDialog`)  
**Scale/Scope**: ~5 nuevas tablas, 1 nuevo módulo `app/Modules/Volunteering`, 3 controladores delgados, 4 páginas Vue principales (2 Admin + 2 Docente)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Evaluación Pre-Diseño | Evaluación Post-Diseño |
|---|---|---|
| **I. Monolito Modular con Arquitectura Hexagonal** | PASS: Nuevo módulo `app/Modules/Volunteering/` con capas `Domain`, `Application`, `Infrastructure`. `Domain`/`Application` puros en PHP; controladores delgados con FormRequests. | PASS: Verificado en `data-model.md` y `contracts/http-endpoints.md`. |
| **II. Principios SOLID** | PASS: Casos de uso de propósito único (`CreateSurveyQuestion`, `SubmitVolunteerSurvey`, `ApproveConstancyRequest`, `RejectConstancyRequest`, etc.) e inyección de puertos por constructor. | PASS |
| **III. DRY, KISS, YAGNI** | PASS: Sin dependencias externas para PDF; reutiliza el patrón de métricas Type 1 de `CertificatePdfGenerator` y los componentes base del sistema de diseño. | PASS |
| **IV. Clean Code** | PASS: Enums tipados (`QuestionType`, `ConstancyRequestStatus`), PHPDoc con array shapes, Pint + ESLint + `vue-tsc`. | PASS |
| **V. Frontend con Vue y Componentes Reutilizables** | PASS: `<script setup lang="ts">`, tipos TypeScript explícitos, composables (`useListFilters`). | PASS |
| **VI. Sistema de Diseño** | PASS: Uso obligatorio de tokens y componentes base existentes (`Table`, `Pagination`, `IconButton`, `AlertDialog`, `Modal`, `Badge`, `Button`). | PASS |
| **VII. Calidad y Pruebas** | PASS: Pruebas Unit (reglas de dominio/transiciones), Feature (endpoints, snapshots, autorización, PDF) y Arch (dependencias hexagonales). | PASS |
| **VIII. Seguridad** | PASS: Permisos dedicados en `PermissionDictionary`, Policies en backend, validación en FormRequests, descarga autorizada de PDFs privados. | PASS |
| **IX. Gestión de Errores y Registros** | PASS: `Auditor` para eventos críticos (`survey.submitted`, `constancy.approved`, `constancy.rejected`), excepciones de dominio explícitas. | PASS |
| **X. Gestión de Dependencias** | PASS: Cero nuevas dependencias Composer o NPM. | PASS |
| **XI. Interfaz y Experiencia de Usuario** | PASS: `vuedraggable` con asa accesible para reordenar preguntas; `Table` + `Pagination` + `useListFilters` + `IconButton` en solicitudes; `AlertDialog` para eliminar/rechazar; páginas dedicadas (sin editores en modal). | PASS |
| **XII. Desarrollo Asistido por IA** | PASS: Sigue el flujo Spec Kit (`specify` → `clarify` → `plan` → `tasks` → `implement`). | PASS |

## Project Structure

### Documentation (this feature)

```text
specs/021-teacher-volunteer-constancy/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
│   └── http-endpoints.md
└── tasks.md             # Phase 2 output (/speckit-tasks command - NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
app/Modules/Volunteering/
├── Domain/
│   ├── ConstancyRequestStatus.php
│   ├── QuestionType.php
│   ├── SurveyQuestion.php
│   ├── SurveySubmission.php
│   ├── SurveyAnswer.php
│   ├── VolunteerConstancyRequest.php
│   ├── VolunteerConstancy.php
│   ├── VolunteeringRepository.php
│   └── ConstancyPdfGenerator.php
├── Application/
│   ├── SaveSurveyQuestion.php
│   ├── ReorderSurveyQuestions.php
│   ├── ToggleSurveyQuestionStatus.php
│   ├── DeleteSurveyQuestion.php
│   ├── ListSurveyQuestions.php
│   ├── ListTeacherFinishedOfferings.php
│   ├── SubmitVolunteerSurvey.php
│   ├── ListConstancyRequests.php
│   ├── GetConstancyRequestDetail.php
│   ├── ApproveConstancyRequest.php
│   └── RejectConstancyRequest.php
└── Infrastructure/
    ├── EloquentVolunteeringRepository.php
    ├── VolunteerConstancyPdfGenerator.php
    ├── Persistence/
    │   ├── SurveyQuestionModel.php
    │   ├── SurveySubmissionModel.php
    │   ├── SurveyAnswerModel.php
    │   ├── VolunteerConstancyRequestModel.php
    │   └── VolunteerConstancyModel.php
    └── Http/
        ├── AdminSurveyQuestionController.php
        ├── AdminConstancyRequestController.php
        ├── TeacherVolunteeringController.php
        └── Requests/
            ├── SaveSurveyQuestionRequest.php
            ├── ReorderSurveyQuestionsRequest.php
            ├── SubmitVolunteerSurveyRequest.php
            └── RejectConstancyRequestFormRequest.php

database/
├── migrations/
│   └── 2026_11_22_000001_create_volunteering_tables.php
├── factories/
│   └── (factories para pruebas)
└── seeders/
    └── VolunteeringSurveySeeder.php

resources/js/pages/
├── Admin/Volunteering/
│   ├── SurveyQuestions.vue
│   ├── ConstancyRequests.vue
│   └── ConstancyRequestDetail.vue
└── Teacher/Volunteering/
    ├── Index.vue
    └── SurveyForm.vue

tests/
├── Unit/Volunteering/
└── Feature/Volunteering/
```

**Structure Decision**: Se adopta la arquitectura de monolito modular existente en `app/Modules/` creando el módulo autocontenido `Volunteering` con separación estricta `Domain` / `Application` / `Infrastructure`, migraciones en `database/migrations/`, vistas Inertia en `resources/js/pages/` y pruebas en `tests/Unit/Volunteering/` y `tests/Feature/Volunteering/`.

## Complexity Tracking

> No hay violaciones a la Constitución; no se requieren justificaciones adicionales.
