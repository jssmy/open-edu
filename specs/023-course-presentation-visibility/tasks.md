---

description: "Task list for Visibilidad de la Presentación del Curso para Estudiantes y Docentes"
---

# Tasks: Visibilidad de la Presentación del Curso para Estudiantes y Docentes

**Input**: Design documents from `/specs/023-course-presentation-visibility/`
**Prerequisites**: [plan.md](file:///Users/jssmy/Documents/projects/open-edu/specs/023-course-presentation-visibility/plan.md), [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/023-course-presentation-visibility/spec.md), [research.md](file:///Users/jssmy/Documents/projects/open-edu/specs/023-course-presentation-visibility/research.md), [data-model.md](file:///Users/jssmy/Documents/projects/open-edu/specs/023-course-presentation-visibility/data-model.md), [contracts/course-viewer-presentation.md](file:///Users/jssmy/Documents/projects/open-edu/specs/023-course-presentation-visibility/contracts/course-viewer-presentation.md)

**Tests**: Se incluyen pruebas Pest (Feature) y Vitest (Frontend) para cubrir estudiante, docente, reanudación y cursos sin lecciones, conforme a la Constitución VII y `quickstart.md`.

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3)
- Include exact file paths in descriptions

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Verificar el estado base de las pruebas existentes antes de iniciar cambios.

- [X] T001 Ejecutar pruebas base del visor en `tests/Feature/Study/SlideCourseViewerTest.php`, `tests/Feature/Scheduling/TeacherClassLessonCompletionTest.php` y `resources/js/__tests__/CourseViewerResume.test.ts`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Exponer `objectives` desde el módulo `Progress` y preparar el estado base de presentación en `CourseViewer.vue`.

**⚠️ CRITICAL**: Ninguna historia de usuario debe completarse sin esta fase.

- [X] T002 [P] Incluir `'objectives' => $course->objectives` en `courseStudyData()` dentro de `app/Modules/Progress/Infrastructure/EloquentProgressRepository.php` y actualizar el tipo de retorno PHPDoc (`description` y `objectives` como `array|string|null`) en `app/Modules/Progress/Domain/ProgressRepository.php` y `app/Modules/Progress/Application/GetCourseProgress.php`
- [X] T003 [P] Agregar `objectives?: RichTextDocument | string | null` a la interfaz `Course` y definir los helpers `hasRichTextContent`, `hasPresentation` y el estado `showingPresentation` en `resources/js/pages/Study/CourseViewer.vue`

**Checkpoint**: El backend entrega `description`, `objectives` e `intro_video_embed_url` tanto para estudiante como para docente, y `CourseViewer.vue` conoce si el curso tiene presentación.

---

## Phase 3: User Story 1 - El estudiante visualiza la presentación del curso en el visor de estudio (Priority: P1) 🎯 MVP

**Goal**: Permitir que el estudiante visualice la presentación del curso (video introductorio, descripción y objetivos configurados) como paso inicial al abrir el visor de estudio.

**Independent Test**: Crear un curso con video, descripción y objetivos, matricular a un estudiante sin avance previo e ingresar a `/courses/{course}/study` verificando que se muestra el paso inicial "Presentación del curso" con sus elementos configurados.

### Tests for User Story 1

- [X] T004 [P] [US1] Agregar prueba Pest en `tests/Feature/Study/SlideCourseViewerTest.php` verificando que `StudyController@show` entrega `description`, `objectives` e `intro_video_embed_url` (y `null` cuando no están definidos) y mantiene el rechazo `403` para usuarios no autorizados
- [X] T005 [P] [US1] Agregar pruebas Vitest en `resources/js/__tests__/CourseViewerResume.test.ts` verificando que un estudiante sin avance previo visualiza el paso inicial "Presentación del curso" con video/descripción/objetivos (solo los definidos) y en modo consulta si el curso finalizó

### Implementation for User Story 1

- [X] T006 [US1] Implementar la tarjeta/diapositiva inicial "Presentación del curso" en `resources/js/pages/Study/CourseViewer.vue` renderizando el `iframe` de `course.intro_video_embed_url`, `description` y `objectives` con `RichTextContent` (solo los campos con contenido) y el botón `Siguiente →` hacia la primera lección

**Checkpoint**: User Story 1 funcional y verificable de forma independiente para estudiantes.

---

## Phase 4: User Story 2 - El docente visualiza la presentación del curso en su visor de clases y proyección (Priority: P1)

**Goal**: Garantizar que el docente visualice la presentación del curso tanto en el visor de clases programadas (modo proyección) como en el visor de autoestudio, manteniendo intactos los controles de lección dictada.

**Independent Test**: Asignar un docente a una oferta académica de un curso con presentación configurada, abrir `/my/classes/{offering}/viewer` y verificar que se muestra el paso inicial "Presentación del curso" y que al avanzar a las lecciones siguen funcionando los controles de marcar/desmarcar lección dictada.

### Tests for User Story 2

- [X] T007 [P] [US2] Agregar prueba Pest en `tests/Feature/Scheduling/TeacherClassLessonCompletionTest.php` verificando que `TeacherClassController@viewer` entrega `description`, `objectives` e `intro_video_embed_url` al docente asignado y mantiene el rechazo `403` para docentes no asignados
- [X] T008 [P] [US2] Agregar prueba Vitest en `resources/js/__tests__/CourseViewerResume.test.ts` verificando que con `isTeacherView: true` sin avance previo se muestra la presentación inicial y al avanzar a las lecciones se conservan los controles de "Marcar completada" / "Desmarcar"

### Implementation for User Story 2

- [X] T009 [US2] Verificar y ajustar en `resources/js/pages/Study/CourseViewer.vue` que la cabecera, el badge de `Modo Docente / Proyección` y la transición desde el paso de presentación hacia las lecciones operen correctamente cuando `isTeacherView` es `true`

**Checkpoint**: User Stories 1 y 2 funcionan independientemente para estudiante y docente.

---

## Phase 5: User Story 3 - Acceso directo sin interferir con la reanudación de lecciones (Priority: P2)

**Goal**: Permitir volver a la presentación del curso en 1 clic desde el temario o navegando atrás desde la lección 1, respetando la reanudación automática en la última lección completada y soportando cursos sin lecciones.

**Independent Test**: Con un usuario que tiene lecciones completadas, abrir el visor y verificar que reanuda en la última lección completada y puede abrir "Presentación del curso" desde el temario; con un curso de 0 lecciones pero con presentación, verificar que muestra la presentación en lugar del estado vacío.

### Tests for User Story 3

- [X] T010 [P] [US3] Agregar pruebas Vitest en `resources/js/__tests__/CourseViewerResume.test.ts` cubriendo: reanudación en última lección completada con acceso en 1 clic a presentación desde temario y `← Anterior` desde lección 1, navegación por teclado `ArrowLeft`/`ArrowRight`, curso sin presentación, y curso con presentación pero sin lecciones

### Implementation for User Story 3

- [X] T011 [US3] Agregar el botón **"Presentación del curso"** al inicio del temario lateral, sincronizar `prevLesson()`, `nextLesson()`, `selectLesson()`, `handleKeydown()` y el watcher de `course.id`, y condicionar el `EmptyState` a `flattenedLessons.length === 0 && !hasPresentation` en `resources/js/pages/Study/CourseViewer.vue`

**Checkpoint**: Todas las historias de usuario (US1, US2, US3) funcionan de forma integrada y sin regresiones.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Formateo, validación integral y verificación final según `quickstart.md`.

- [X] T012 [P] Ejecutar `vendor/bin/pint --dirty --format agent` para asegurar formato PSR-12 en los archivos PHP modificados
- [X] T013 Ejecutar la suite completa afectada (`php artisan test --compact --filter=SlideCourseViewerTest`, `php artisan test --compact --filter=TeacherClassLessonCompletionTest` y `npx vitest run resources/js/__tests__/CourseViewerResume.test.ts`) y validar contra `specs/023-course-presentation-visibility/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias; valida el estado inicial.
- **Foundational (Phase 2)**: Depende de Phase 1; bloquea las historias de usuario. `T002` y `T003` pueden ejecutarse en paralelo.
- **User Stories (Phases 3, 4, 5)**: Dependen de Phase 2.
  - **US1 (P1)** y **US2 (P1)** pueden implementarse en paralelo o secuencialmente; ambas comparten `CourseViewer.vue` en sus tareas de UI (`T006`, `T009`), por lo que sus tareas de test (`T004`, `T005`, `T007`, `T008`) sí son paralelizables.
  - **US3 (P2)** refina la navegación, temario y casos borde sobre `CourseViewer.vue` (`T010`, `T011`).
- **Polish (Phase 6)**: Depende de completar US1, US2 y US3.

### Parallel Opportunities

```bash
# Phase 2 en paralelo (backend vs frontend):
T002: app/Modules/Progress/Infrastructure/EloquentProgressRepository.php (+ Domain/Application PHPDoc)
T003: resources/js/pages/Study/CourseViewer.vue (interfaz y helpers base)

# Tests de US1 y US2 en paralelo:
T004: tests/Feature/Study/SlideCourseViewerTest.php
T007: tests/Feature/Scheduling/TeacherClassLessonCompletionTest.php
T005/T008: resources/js/__tests__/CourseViewerResume.test.ts
```

---

## Implementation Strategy

### MVP First (User Story 1 + User Story 2)

1. Completar Phase 1 y Phase 2 (`T001`–`T003`).
2. Completar Phase 3 (US1: estudiante ve presentación al inicio) y Phase 4 (US2: docente ve presentación en proyección/estudio).
3. Completar Phase 5 (US3: acceso directo desde temario, navegación con teclado y cursos sin lecciones).
4. Ejecutar Phase 6 (`T012`–`T013`) para validar Pint, Pest y Vitest.
