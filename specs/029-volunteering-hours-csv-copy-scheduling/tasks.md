---

description: "Task list for 029-volunteering-hours-csv-copy-scheduling"
---

# Tasks: Horas en Constancia, Exportación CSV Versionada, Copia de Cursos y Sesiones por Rango

**Input**: Design documents from `/specs/029-volunteering-hours-csv-copy-scheduling/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/volunteering-scheduling-courses-contracts.md`, `quickstart.md`

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., `US1`, `US2`, `US3`, `US4`)
- Include exact file paths in descriptions

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Verify baseline test suite health for Scheduling, Volunteering, and Courses before schema and feature changes

- [X] T001 Run baseline feature tests (`tests/Feature/Scheduling/`, `tests/Feature/Volunteering/`, `tests/Feature/Courses/`)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Database migrations and persistence models required by US1 and US3

**⚠️ CRITICAL**: Complete before starting US1 and US3 implementation

- [X] T002 Create migration adding `total_hours` (`decimal(6,2)`, default `0`) to `volunteer_constancies`, creating `survey_versions` (`version_code`, `month_key`, `sequence`, `created_at`), and adding `survey_version` (`string(24)`, nullable) to `survey_submissions` in `database/migrations/`
- [X] T003 [P] Create `SurveyVersionModel` in `app/Modules/Volunteering/Infrastructure/Persistence/SurveyVersionModel.php`
- [X] T004 [P] Add `total_hours` to `$fillable`/`$casts` in `app/Modules/Volunteering/Infrastructure/Persistence/VolunteerConstancyModel.php` and `survey_version` to `app/Modules/Volunteering/Infrastructure/Persistence/SurveySubmissionModel.php`

**Checkpoint**: Foundation ready — user stories can proceed in parallel

---

## Phase 3: User Story 1 - Cálculo de Horas Dictadas en Constancias de Voluntariado (Priority: P1) 🎯 MVP

**Goal**: Calculate total workshop hours from non-cancelled `CourseSession` durations (`ends_at - starts_at`), persist `total_hours` on `VolunteerConstancy`, display it in constancy views, and print it on the issued Volunteer Constancy PDF.

**Independent Test**: Schedule an offering with sessions totaling 6 hours, complete the teacher survey and Admin approval, and verify `volunteer_constancies.total_hours` equals `6.00` and the generated PDF includes the total hours.

### Implementation for User Story 1

- [X] T005 [P] [US1] Add `totalHours` property (`float`) to `VolunteerConstancy` domain entity in `app/Modules/Volunteering/Domain/VolunteerConstancy.php`
- [X] T006 [US1] Calculate `total_hours` from non-cancelled `offering.sessions` in `approveConstancyRequest()`, `findConstancyRequestDetail()`, and `listTeacherFinishedOfferings()` in `app/Modules/Volunteering/Infrastructure/EloquentVolunteeringRepository.php`
- [X] T007 [US1] Render `total_hours` in the landscape PDF output in `app/Modules/Volunteering/Infrastructure/VolunteerConstancyPdfGenerator.php`
- [X] T008 [P] [US1] Display `total_hours` in `resources/js/pages/Admin/Volunteering/ConstancyRequestDetail.vue` and `resources/js/pages/Teacher/Volunteering/Index.vue`
- [X] T009 [US1] Add feature test verifying calculated `total_hours` in constancy approval and PDF generation in `tests/Feature/Volunteering/AdminConstancyRequestsTest.php`

**Checkpoint**: User Story 1 is independently testable

---

## Phase 4: User Story 2 - Fechas Calculadas y Generación de Sesiones por Rango en Programación Académica (Priority: P1)

**Goal**: Make `starts_on` and `ends_on` read-only labels calculated from scheduled sessions (`min`/`max` `session_date`) in both backend and UI, and add a date-range generator in "Sesiones individuales programadas" showing each day of the week so the admin can remove non-teaching days.

**Independent Test**: Open `/scheduling`, confirm `starts_on` and `ends_on` are inhibited read-only labels, generate sessions for a 3-day range, confirm each row shows its day of the week (`Lunes`, `Martes`, etc.), delete 1 day, save, and verify `course_offerings.starts_on` and `ends_on` match the remaining first and last session dates.

### Implementation for User Story 2

- [X] T010 [P] [US2] Make `starts_on` and `ends_on` nullable/optional in `app/Modules/Scheduling/Infrastructure/Http/Requests/SaveScheduleRequest.php` (computed server-side from sessions)
- [X] T011 [US2] Derive `starts_on = min(session_date)` and `ends_on = max(session_date)` from `$normalizedSessions` in `app/Modules/Scheduling/Application/SaveSchedule.php`
- [X] T012 [US2] Replace `starts_on` and `ends_on` date inputs with inhibited read-only labels calculated from `form.sessions`, and add the date-range session generator with day-of-week labels and per-session delete button in `resources/js/pages/Scheduling/Index.vue`
- [X] T013 [US2] Add feature tests verifying server-side `starts_on`/`ends_on` calculation from sessions in `tests/Feature/Scheduling/CreateScheduleTest.php` and `tests/Feature/Scheduling/UpdateDeleteScheduleTest.php`

**Checkpoint**: User Stories 1 and 2 are both independently testable

---

## Phase 5: User Story 3 - Exportación CSV de Respuestas de Encuesta ONG con Versión `ddmmyyyy-vN` (Priority: P2)

**Goal**: Generate monthly-resetting `ddmmyyyy-vN` survey versions on every admin question mutation, attach the current version to each `SurveySubmission`, display it in anonymous responses, and stream a UTF-8 CSV export (`codigo_envio,version_encuesta,fecha_envio,pregunta,respuesta`).

**Independent Test**: Mutate survey questions twice in the same month (`ddmmyyyy-v1`, `ddmmyyyy-v2`), submit responses, call `GET /admin/volunteering/responses/export`, and verify the CSV contains one row per answered question with the matching `ddmmyyyy-vN` version and no teacher identity.

### Implementation for User Story 3

- [X] T014 [P] [US3] Add `bumpSurveyVersion()`, `currentSurveyVersion()`, and `exportAnonymousSurveyResponses()` methods to `app/Modules/Volunteering/Domain/VolunteeringRepository.php`
- [X] T015 [US3] Implement monthly-resetting `ddmmyyyy-vN` versioning, version persistence on `submitSurveyAndCreateRequest()`, version exposure in `paginateAnonymousSurveyResponses()`, and export query in `app/Modules/Volunteering/Infrastructure/EloquentVolunteeringRepository.php`
- [X] T016 [US3] Trigger `bumpSurveyVersion()` on question create/update/reorder/toggle/delete in `SaveSurveyQuestion`, `ReorderSurveyQuestions`, `ToggleSurveyQuestionStatus`, `DeleteSurveyQuestion` under `app/Modules/Volunteering/Application/`
- [X] T017 [US3] Add `export()` streaming CSV endpoint (`GET /admin/volunteering/responses/export`) in `app/Modules/Volunteering/Infrastructure/Http/AdminSurveyQuestionController.php` and register route in `routes/web.php`
- [X] T018 [P] [US3] Add `Exportar CSV` button and `survey_version` badge in `resources/js/pages/Admin/Volunteering/SurveyResponses.vue`
- [X] T019 [US3] Add feature tests for `ddmmyyyy-vN` monthly versioning and CSV export content/anonymity in `tests/Feature/Volunteering/AdminSurveyQuestionsTest.php`

**Checkpoint**: User Stories 1, 2, and 3 are independently testable

---

## Phase 6: User Story 4 - Copiar / Duplicar un Curso Existente con Nombre Distinto (Priority: P2)

**Goal**: Allow administrators (`courses.manage`) to duplicate any existing course (draft or published) into a new `draft` course with a distinct, unique name, deep-copying course metadata, cover file, units, lessons, and assessments (with questions and choices).

**Independent Test**: Copy a published course with units, lessons, and an assessment; verify identical name is rejected (`422`); provide a new unique name and verify a new `draft` course is created with all content duplicated independently.

### Implementation for User Story 4

- [X] T020 [P] [US4] Create `CopyCourseRequest` validating unique/distinct `name` (`required|string|max:255`) in `app/Modules/Courses/Infrastructure/Http/Requests/CopyCourseRequest.php`
- [X] T021 [US4] Implement `CopyCourse` use case deep-copying course, cover file, units, lessons, assessments, questions, and choices in `app/Modules/Courses/Application/CopyCourse.php`
- [X] T022 [US4] Add `copy()` action (`POST /courses/{course}/copy`) in `app/Modules/Courses/Infrastructure/Http/CourseController.php` and register route in `routes/web.php`
- [X] T023 [P] [US4] Add `Copiar curso` button and modal (pre-filled with `"{course.name} (Copia)"`) in `resources/js/pages/Courses/Show.vue`
- [X] T024 [US4] Add feature tests for course duplication (name uniqueness validation, deep content copy, independence from original) in `tests/Feature/Courses/CourseManagementTest.php`

**Checkpoint**: All 4 user stories are independently functional

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Formatting, Vite build verification, and full feature test validation

- [X] T025 Run `vendor/bin/pint --dirty --format agent` on all modified PHP files
- [X] T026 Run `npx vite build` to verify TypeScript/Vue compilation and bundle output
- [X] T027 Run `php artisan test --compact tests/Feature/Scheduling/ tests/Feature/Volunteering/ tests/Feature/Courses/`

---

## Dependencies & Execution Order

- **Phase 1 (Setup)** → **Phase 2 (Foundational)** (`T002`–`T004`) → **US1**, **US2**, **US3**, **US4** can execute in parallel by story → **Phase 7 (Polish)**.
- **MVP Scope**: Phase 1 + Phase 2 + User Story 1 (`T001`–`T009`) + User Story 2 (`T010`–`T013`).
