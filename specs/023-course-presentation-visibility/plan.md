# Implementation Plan: Visibilidad de la Presentación del Curso para Estudiantes y Docentes

**Branch**: `023-course-presentation-visibility` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/023-course-presentation-visibility/spec.md)

**Input**: Feature specification from `/specs/023-course-presentation-visibility/spec.md`

## Summary

Habilitar la visualización de la presentación del curso (video introductorio, descripción y objetivos definidos por el administrador/gestor) dentro del visor `Study/CourseViewer.vue` tanto para estudiantes como para docentes (en modo proyección/dictado de clase y en modo estudio personal). La presentación se integrará como el paso inicial (`step` de bienvenida) al comienzo del recorrido antes de la primera lección del temario, manteniendo intacto el conteo de progreso y la reanudación automática en la última lección completada cuando ya existe avance.

## Technical Context

**Language/Version**: PHP 8.4 (Backend) · TypeScript + Vue 3 `<script setup lang="ts">` (Frontend)  
**Primary Dependencies**: Laravel 12/13, Inertia.js v3, Spatie Laravel Permission, Tailwind CSS v3, `RichTextContent` (Tiptap/ProseMirror), `IntroductoryVideo` VO  
**Storage**: PostgreSQL (sin cambios de esquema; `courses.description`, `courses.objectives`, `courses.intro_video_provider`, `courses.intro_video_id` ya existen)  
**Testing**: Pest 4 (`php artisan test --compact`) para backend Feature/Unit · Vitest + `@vue/test-utils` (`npx vitest run`) para componentes Vue  
**Target Platform**: Aplicación web monolítica modular (navegadores desktop y móviles)  
**Project Type**: Web application (Laravel Modular Monolith + Inertia Vue SPA)  
**Performance Goals**: Renderizado inmediato de la presentación sin consultas adicionales N+1; carga diferida (`loading="lazy"`) del `iframe` de video  
**Constraints**: Cumplir CSP existente para embeds de YouTube/Vimeo; respetar `REQ-036` (posicionamiento en la última lección completada cuando hay avance); no contar la presentación como lección en `course.progress`  
**Scale/Scope**: Afecta a `Progress` (`EloquentProgressRepository`, `GetCourseProgress`), `Scheduling` (`TeacherClassController` ya envía `intro_video_embed_url`), y `resources/js/pages/Study/CourseViewer.vue`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principio | Estado | Evaluación |
|-----------|--------|------------|
| **I. Monolito Modular con Arquitectura Hexagonal** | PASS | Se amplía el contrato de lectura existente en `Progress` (`EloquentProgressRepository::courseStudyData` y `GetCourseProgress`) sin acoplar dominio/aplicación a Eloquent ni duplicar lógica en controladores. |
| **II. Principios SOLID** | PASS | Cada capa conserva su responsabilidad: repositorio lee `objectives`, `IntroductoryVideo` resuelve embed URLs, `CourseViewer.vue` presenta el paso inicial. |
| **III. DRY, KISS, YAGNI y Separation of Concerns** | PASS | Se reutiliza `RichTextContent.vue` para descripción/objetivos y el mismo patrón de `iframe` seguro de `Courses/Show.vue`, sin crear tablas, endpoints ni dependencias nuevas. |
| **IV. Clean Code** | PASS | Estado de paso activo explícito y tipado en TypeScript; sin condicionales duplicados ni código muerto; validado con Pint y linters. |
| **V. Frontend con Vue y Componentes Reutilizables** | PASS | Vue 3 Composition API `<script setup lang="ts">`, props tipadas, reutilización de `RichTextContent`, `Card`, `Badge`, `Button`. |
| **VI. Sistema de Diseño** | PASS | Uso exclusivo de tokens y componentes del sistema de diseño (`Card`, `Badge`, `Button`, `EmptyState`). |
| **VII. Calidad y Pruebas** | PASS | Se cubren escenarios de estudiante, docente (proyección y autoestudio), cursos sin lecciones, cursos sin presentación y reanudación en Pest y Vitest. |
| **VIII. Seguridad** | PASS | Se mantienen `CoursePolicy`, `CourseOfferingPolicy` (`viewOwn`) y la validación estricta de `IntroductoryVideo` + CSP. |
| **IX. Gestión de Errores y Registros** | PASS | Campos opcionales/nulos manejados de forma segura sin renderizar reproductores rotos ni secciones vacías. |
| **X. Gestión de Dependencias** | PASS | Cero dependencias nuevas. |
| **XI. Interfaz y Experiencia de Usuario** | PASS | Navegación accesible por teclado (`ArrowLeft`/`ArrowRight`), botón en temario, soporte responsive y estados vacíos claros. |
| **XII. Desarrollo Asistido por IA** | PASS | Alineado con `spec.md` y notas de Obsidian (`REQ-016`, `REQ-020`, `REQ-036`). |

**Post-Design Re-Check**: PASS — El diseño de Fase 1 confirma que no hay violaciones ni complejidad innecesaria.

## Project Structure

### Documentation (this feature)

```text
specs/023-course-presentation-visibility/
├── plan.md              # Este archivo (/speckit-plan)
├── research.md          # Fase 0: decisiones de diseño y análisis de código existente
├── data-model.md        # Fase 1: DTOs y modelo de estado del visor
├── quickstart.md        # Fase 1: guía de validación end-to-end
├── contracts/           # Fase 1: contrato de props Inertia para Study/CourseViewer
│   └── course-viewer-presentation.md
├── checklists/
│   └── requirements.md
└── spec.md
```

### Source Code (repository root)

```text
app/
└── Modules/
    └── Progress/
        ├── Application/
        │   └── GetCourseProgress.php              # Docblock/contrato con objectives
        ├── Domain/
        │   └── ProgressRepository.php             # Contrato courseStudyData()
        └── Infrastructure/
            ├── EloquentProgressRepository.php     # Incluir 'objectives' => $course->objectives
            └── Http/
                └── StudyController.php            # Ya envía intro_video_embed_url

resources/
└── js/
    ├── pages/
    │   └── Study/
    │       └── CourseViewer.vue                   # Paso inicial "Presentación del curso" + temario + navegación
    └── __tests__/
        └── CourseViewerResume.test.ts             # Pruebas de paso inicial, presentación y reanudación

tests/
└── Feature/
    └── Progress/ (o Study / Scheduling existente) # Pruebas Pest para estudiante y docente con objectives/description/intro_video_embed_url
```

**Structure Decision**: Se mantiene la estructura modular existente (`app/Modules/Progress` + `app/Modules/Scheduling` + `resources/js/pages/Study/CourseViewer.vue`) sin introducir nuevos módulos ni rutas.

## Complexity Tracking

No hay violaciones a la Constitución; no se requiere justificación adicional.
