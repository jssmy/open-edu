---

description: "Task list for Programación Académica Global con Filtro y Color por Docente"
---

# Tasks: Programación Académica Global con Filtro y Color por Docente

**Input**: Design documents from `/specs/024-admin-scheduling-teacher-filter/`  
**Prerequisites**: [plan.md](file:///Users/jssmy/Documents/projects/open-edu/specs/024-admin-scheduling-teacher-filter/plan.md), [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/024-admin-scheduling-teacher-filter/spec.md), [research.md](file:///Users/jssmy/Documents/projects/open-edu/specs/024-admin-scheduling-teacher-filter/research.md), [data-model.md](file:///Users/jssmy/Documents/projects/open-edu/specs/024-admin-scheduling-teacher-filter/data-model.md), [scheduling-ui-contract.md](file:///Users/jssmy/Documents/projects/open-edu/specs/024-admin-scheduling-teacher-filter/contracts/scheduling-ui-contract.md)

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3)
- Exact file paths are included in every task description.

---

## Phase 1: Setup (Baseline Verification)

**Purpose**: Confirm current test suite baseline before modifying scheduling files

- [X] T001 Run existing scheduling tests to establish baseline in `tests/Feature/SchedulingTeacherFilterTest.php` and `resources/js/__tests__/SchedulingIndex.test.ts`

---

## Phase 2: User Story 1 - Vista global por defecto sin banner de "Gestión por docente" (Priority: P1) 🎯 MVP

**Goal**: Eliminar el banner "Gestión por docente" y su selector superior en `/scheduling`, mostrar por defecto las programaciones de todos los docentes y mantener la creación desde el modal "Nueva programación" seleccionando al docente dentro del modal.

**Independent Test**: Ingresar a `GET /scheduling` sin parámetro `teacher` y comprobar que `filters.teacher` es `''`, se devuelven ofertas de todos los docentes, no existe el banner "Gestión por docente" ni `#schedule-teacher-select`, y el botón "Nueva programación" abre el modal con selección de docente.

- [X] T002 [P] [US1] Update `SchedulingController::index` to default `teacher` filter to empty (`null` / `''`) instead of the first active teacher in `app/Modules/Scheduling/Infrastructure/Http/SchedulingController.php`
- [X] T003 [P] [US1] Remove the "Gestión por docente" banner and `#schedule-teacher-select` while preserving the "Nueva programación" button and modal teacher selection in `resources/js/pages/Scheduling/Index.vue`
- [X] T004 [P] [US1] Update feature tests so `GET /scheduling` without `teacher` param asserts `filters.teacher === ''` and returns all teachers' offerings in `tests/Feature/SchedulingTeacherFilterTest.php`
- [X] T005 [US1] Update component test to assert "Gestión por docente" and `#schedule-teacher-select` are absent while "Nueva programación" remains present in `resources/js/__tests__/SchedulingIndex.test.ts` (depends on T003)

**Checkpoint**: User Story 1 delivers the global default view without the teacher banner and with modal-based teacher selection.

---

## Phase 3: User Story 2 - Color único por docente en los bloques del calendario (Priority: P1)

**Goal**: Asignar un color determinista único por docente (con contraste legible y nombre del docente visible en cada bloque) en el calendario administrativo `/scheduling`, sin alterar `/my/schedule`.

**Independent Test**: Renderizar `ScheduleCalendar` con `colorBy="teacher"` y bloques de al menos 2 docentes distintos; verificar que sesiones del mismo docente comparten color, docentes distintos reciben colores distintos y el título incluye el nombre del docente.

- [X] T006 [US2] Add `colorBy: 'course' | 'teacher' = 'course'` parameter and deterministic teacher color mapping (by `teacherId`, fallback by `teacherName` and neutral `#475569` when unassigned) in `resources/js/composables/useScheduleCalendar.ts`
- [X] T007 [US2] Add optional `colorBy?: 'course' | 'teacher'` prop (default `'course'`) and pass it to `useScheduleCalendar` in `resources/js/design-system/ScheduleCalendar.vue` (depends on T006)
- [X] T008 [US2] Pass `color-by="teacher"` to `<ScheduleCalendar>` in `resources/js/pages/Scheduling/Index.vue` (depends on T007)
- [X] T009 [P] [US2] Add Vitest unit/component tests for `colorBy="teacher"` deterministic colors, distinct teachers, teacher name display, and `colorBy="course"` default in `resources/js/__tests__/ScheduleCalendar.test.ts` (depends on T007)

**Checkpoint**: Admin calendar items are color-coded deterministically per teacher while `/my/schedule` retains course coloring.

---

## Phase 4: User Story 3 - Filtro opcional por docente (Priority: P2)

**Goal**: Integrar el selector de filtro por docente (`#filter-teacher`) dentro de la barra de filtros existente en `/scheduling` para filtrar tanto el calendario como la tabla, con opción "Todos los docentes" por defecto.

**Independent Test**: Seleccionar un docente en `#filter-teacher` dentro de la barra de filtros y verificar que `filters.teacher` se envía en la consulta y filtra calendario y tabla; limpiar filtros restablece `filters.teacher = ''`.

- [X] T010 [US3] Add `#filter-teacher` (`Select` / `SearchableSelect` with `"Todos los docentes"` default `''`) to the filter bar and include `filters.teacher` in `hasTableFilters` and `resetTableFilters` in `resources/js/pages/Scheduling/Index.vue` (depends on T003)
- [X] T011 [P] [US3] Assert `#filter-teacher` presence inside the filter form and filter-reset behavior in `resources/js/__tests__/SchedulingIndex.test.ts` (depends on T010)
- [X] T012 [P] [US3] Verify `?teacher={id}` filters offerings and calendar blocks in `tests/Feature/SchedulingTeacherFilterTest.php` (depends on T002)

**Checkpoint**: All 3 user stories are implemented and independently testable.

---

## Phase 5: Polish & Cross-Cutting Concerns

**Purpose**: Formatting, full test verification, and production asset build

- [X] T013 [P] Run Laravel Pint formatting on modified PHP files via `vendor/bin/pint --dirty --format agent`
- [X] T014 Run Pest feature tests (`php artisan test --compact tests/Feature/SchedulingTeacherFilterTest.php tests/Feature/Scheduling/ScheduleCourseColorTest.php`)
- [X] T015 Run Vitest frontend tests (`npx vitest run resources/js/__tests__/SchedulingIndex.test.ts resources/js/__tests__/ScheduleCalendar.test.ts`)
- [X] T016 Run Vite production build (`npx vite build`) and verify quickstart scenarios in `specs/024-admin-scheduling-teacher-filter/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: No dependencies — baseline check.
- **Phase 2 (US1)**: Depends on Phase 1. T002, T003, T004 can run in parallel.
- **Phase 3 (US2)**: T006 → T007 → T008 & T009. Can run in parallel with US1 backend/tests (`T002`, `T004`).
- **Phase 4 (US3)**: T010 depends on T003 (`Scheduling/Index.vue` cleanup); T011 and T012 run after their respective implementation tasks.
- **Phase 5 (Polish)**: Depends on Phases 2, 3, and 4 completion.

### Parallel Opportunities

```bash
# Phase 2 parallel batch:
T002: app/Modules/Scheduling/Infrastructure/Http/SchedulingController.php
T003: resources/js/pages/Scheduling/Index.vue
T004: tests/Feature/SchedulingTeacherFilterTest.php

# Phase 3 + Phase 2 overlap:
T006: resources/js/composables/useScheduleCalendar.ts (independent of T002/T004)
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1 (baseline) + Phase 2 (US1).
2. Validate `GET /scheduling` shows all teachers by default with no banner and working modal teacher selection.

### Incremental Delivery

1. Deliver US1 (global default + banner removal).
2. Deliver US2 (deterministic unique teacher colors in admin calendar).
3. Deliver US3 (teacher filter integrated in filter bar).
4. Run Phase 5 checks (Pint, Pest, Vitest, Vite build).
