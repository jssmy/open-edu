---

description: "Task list for 030-constancy-detail-hide-survey"
---

# Tasks: Ocultar Respuestas de Encuesta en el Detalle de Solicitud de Constancia

**Input**: Design documents from `/specs/030-constancy-detail-hide-survey/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `quickstart.md`

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (`US1`)

---

## Phase 1: Setup

- [X] T001 Verify baseline test pass for `tests/Feature/Volunteering/AdminConstancyRequestsTest.php`

---

## Phase 2: User Story 1 - Detalle de Solicitud de Constancia sin Exposición de Respuestas de Encuesta (Priority: P1) 🎯 MVP

**Goal**: Remove the `"Encuesta de Experiencia ONG"` card and any survey links/references from `ConstancyRequestDetail.vue`, keeping `/admin/volunteering/requests/{id}` focused exclusively on the constancy request while anonymous surveys and CSV export remain in `/admin/volunteering/responses`.

**Independent Test**: Open `/admin/volunteering/requests/{id}` as Administrator and verify no survey card, questions, or answers are rendered or returned in Inertia props, while `/admin/volunteering/responses` and `/admin/volunteering/responses/export` remain fully functional.

### Implementation for User Story 1

- [X] T002 [US1] Remove the `"Encuesta de Experiencia ONG"` card, unused `Alert` import, and survey response link from `resources/js/pages/Admin/Volunteering/ConstancyRequestDetail.vue`
- [X] T003 [US1] Verify and assert in `tests/Feature/Volunteering/AdminConstancyRequestsTest.php` that `/admin/volunteering/requests/{id}` omits `answers` and `submission` data while `/admin/volunteering/responses` and CSV export remain independent

---

## Phase 3: Polish & Cross-Cutting Concerns

- [X] T004 Run `npx vite build` to verify TypeScript/Vue compilation without unused import issues
- [X] T005 Run `php artisan test --compact tests/Feature/Volunteering/` to confirm all volunteering tests pass
