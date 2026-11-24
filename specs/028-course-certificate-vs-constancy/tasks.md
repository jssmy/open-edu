---

description: "Task list for 028-course-certificate-vs-constancy"
---

# Tasks: Diferenciación entre Certificado Opcional de Curso y Constancia Obligatoria de Voluntariado Docente

**Input**: Design documents from `/specs/028-course-certificate-vs-constancy/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/certificate-and-constancy-contracts.md`, `quickstart.md`

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., `US1`, `US2`, `US3`)
- Include exact file paths in descriptions

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Confirm baseline test suite health and migration readiness before modifying course defaults and volunteering eligibility

- [X] T001 Run existing course and volunteering feature tests (`tests/Feature/Courses/CourseCategoriesCertificatesEnrollmentTest.php` and `tests/Feature/Volunteering/`) to record baseline status

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Database schema and model defaults that all user stories depend on

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T002 Create migration to change `courses.issues_certificate` column default from `true` to `false` in `database/migrations/`
- [X] T003 [P] Update `Course::$attributes['issues_certificate']` default to `false` in `app/Modules/Courses/Infrastructure/Models/Course.php`
- [X] T004 [P] Update `CourseFactory` default `'issues_certificate' => false` in `database/factories/Modules/Courses/Infrastructure/Models/CourseFactory.php`

**Checkpoint**: Foundation ready — user story implementation can now begin in parallel

---

## Phase 3: User Story 1 - Configuración Opcional de Certificado al Crear/Editar Curso y Emisión al Participante (Priority: P1) 🎯 MVP

**Goal**: Make `issues_certificate` default to `false` (unchecked) on new courses, lock course editing once `status === 'published'`, and emit Course Certificates only when `issues_certificate === true` for any enrolled learner (student or self-enrolled teacher in training).

**Independent Test**: Create a draft course without checking `issues_certificate`, confirm it persists as `false`; publish the course and verify `GET /courses/{course}/edit` and `PUT /courses/{course}` return `403` and the Edit button is hidden in UI; complete a course with `issues_certificate = false` and another with `issues_certificate = true` as both student and self-enrolled teacher, verifying only `issues_certificate = true` issues a Certificate.

### Implementation for User Story 1

- [X] T005 [P] [US1] Change `'issues_certificate' => false` default in `EloquentCourseRepository::createCourse()` and reject updates when `status === 'published'` in `EloquentCourseRepository::updateCourse()` in `app/Modules/Courses/Infrastructure/EloquentCourseRepository.php`
- [X] T006 [P] [US1] Deny `update()` when `$course->status === CourseStatus::Published->value` in `app/Modules/Courses/Infrastructure/Policies/CoursePolicy.php`
- [X] T007 [P] [US1] Update fallback `issues_certificate ?? false` in `edit()` and `show()` in `app/Modules/Courses/Infrastructure/Http/CourseController.php`
- [X] T008 [P] [US1] Update fallback `issues_certificate ?? false` in `app/Modules/Progress/Application/GetCourseProgress.php`, `app/Modules/Progress/Infrastructure/EloquentProgressRepository.php`, and `app/Modules/Scheduling/Application/GetStudentClasses.php`
- [X] T009 [P] [US1] Set `issues_certificate: props.course?.issues_certificate ?? false` in `resources/js/pages/Courses/Edit.vue`
- [X] T010 [P] [US1] Hide the `Editar curso` action when `course.status === 'published'` in `resources/js/pages/Courses/Show.vue`
- [X] T011 [US1] Add/update feature tests for default `issues_certificate = false`, published course edit lock (`403`), and conditional certificate issuance for students and self-enrolled teachers in `tests/Feature/Courses/CourseCategoriesCertificatesEnrollmentTest.php`

**Checkpoint**: User Story 1 is fully functional and testable independently

---

## Phase 4: User Story 2 - Constancia de Voluntariado Incondicional para el Docente que Dicta el Taller (Priority: P1)

**Goal**: Enable the NGO experience survey and Volunteer Constancy request flow unconditionally for any teacher assigned to a `CourseOffering` as soon as they complete 100% of active lessons/units in that offering (`lesson_progress` with `course_offering_id`), regardless of `course.issues_certificate` or `ends_on`, keeping Admin approval mandatory before issuing the constancy PDF.

**Independent Test**: Assign a teacher to a `CourseOffering` of a course with `issues_certificate = false`; verify survey is blocked while any active lesson is incomplete; mark 100% of active lessons completed for that `course_offering_id`; verify the teacher can submit the NGO survey on `/my/volunteering/offerings/{courseOffering}/survey` (creating a `pending` request) and, after Admin approval, download the Volunteer Constancy PDF.

### Implementation for User Story 2

- [X] T012 [US2] Update `listTeacherFinishedOfferings()` and `getOfferingContextForTeacher()` in `app/Modules/Volunteering/Infrastructure/EloquentVolunteeringRepository.php` to evaluate 100% completion of active (`is_archived = false`) course lessons in `lesson_progress` for `course_offering_id` (independent of `course.issues_certificate` and `ends_on`)
- [X] T013 [US2] Update `SubmitVolunteerSurvey` validation message/guard in `app/Modules/Volunteering/Application/SubmitVolunteerSurvey.php` to require 100% completion of assigned workshop units/lessons before submitting the NGO survey
- [X] T014 [P] [US2] Update teacher constancies listing UI in `resources/js/pages/Teacher/Volunteering/Index.vue` to display completed/total lessons progress (`100%`) and survey/constancy status for eligible workshops
- [X] T015 [US2] Add feature tests verifying unconditional Volunteer Constancy eligibility at 100% unit/lesson completion (even when `issues_certificate = false` and before `ends_on`), survey requirement, and Admin approval in `tests/Feature/Volunteering/TeacherVolunteeringSurveyTest.php`

**Checkpoint**: User Stories 1 AND 2 both work independently

---

## Phase 5: User Story 3 - Separación Clara entre Constancia de Voluntariado (Dictado) y Certificado de Curso/Capacitación (Participación) (Priority: P2)

**Goal**: Ensure a teacher who both takes internal ONG training courses (self-enrolled) and teaches student workshops receives distinct documents and UI flows: Course Certificates (only when `issues_certificate = true`) for training courses taken, and Volunteer Constancies (via survey + admin approval) for workshops taught—never cross-issuing.

**Independent Test**: With one teacher user, complete a `docente`-category training course (`issues_certificate = true`) to obtain a **Certificado** PDF, and complete teaching 100% of a student workshop (`issues_certificate = false`) + survey + Admin approval to obtain a **Constancia de Voluntariado** PDF; verify both PDFs and UI views remain strictly separated and neither role grants the other's document.

### Implementation for User Story 3

- [X] T016 [P] [US3] Verify and enforce in `app/Modules/Progress/Infrastructure/EloquentProgressRepository.php` (`issueCertificate`) that teaching a `CourseOffering` never grants a Course Certificate (requires active learner `Enrollment`)
- [X] T017 [P] [US3] Verify `resources/js/pages/Study/CourseViewer.vue` and `resources/js/pages/Courses/Show.vue` clearly label Course Certificates ("Certificado") for learners and never confuse them with Volunteer Constancies
- [X] T018 [US3] Add end-to-end feature test for a dual-role teacher (taking an ONG training course with/without certificate vs. teaching a workshop and obtaining a Volunteer Constancy) in `tests/Feature/Volunteering/TeacherVolunteeringSurveyTest.php`

**Checkpoint**: All user stories are independently functional and cleanly separated

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Code formatting, frontend build verification, and end-to-end validation

- [X] T019 Run `vendor/bin/pint --dirty --format agent` on all modified PHP files
- [X] T020 Run `npm run build` to verify TypeScript/Vue compilation without errors
- [X] T021 Run `php artisan test --compact tests/Feature/Courses/CourseCategoriesCertificatesEnrollmentTest.php tests/Feature/Volunteering/` and validate scenarios in `specs/028-course-certificate-vs-constancy/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — starts immediately.
- **Foundational (Phase 2)**: Depends on Setup — BLOCKS all user stories.
- **User Story 1 (Phase 3)**: Depends on Phase 2 (`T002`–`T004`).
- **User Story 2 (Phase 4)**: Depends on Phase 2 (`T002`–`T004`); independent of US1.
- **User Story 3 (Phase 5)**: Depends on US1 and US2 completion for full end-to-end verification.
- **Polish (Phase 6)**: Depends on all desired user stories being complete.

### Parallel Opportunities

- In **Phase 2**: `T003` (`Course.php`) and `T004` (`CourseFactory.php`) can run in parallel with `T002` (migration).
- In **Phase 3 (US1)**: `T005`, `T006`, `T007`, `T008`, `T009`, `T010` touch separate files and can all run in parallel before `T011`.
- In **Phase 4 (US2)**: `T014` (Vue UI) can run in parallel with `T012`–`T013` (backend) before `T015`.
- In **Phase 5 (US3)**: `T016` and `T017` can run in parallel before `T018`.

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1 & Phase 2 (default `issues_certificate = false`).
2. Complete Phase 3 (`US1`: optional certificate default `false`, published course edit lock, conditional certificate issuance).
3. **STOP and VALIDATE**: Run `tests/Feature/Courses/CourseCategoriesCertificatesEnrollmentTest.php`.

### Incremental Delivery

1. Deliver `US1` (Course Certificate optional & immutable post-publish).
2. Deliver `US2` (Teacher Volunteer Constancy at 100% units/lessons + survey + admin approval, independent of `issues_certificate`).
3. Deliver `US3` (Strict separation verification between training certificates and volunteer constancies) + Phase 6 Polish.
