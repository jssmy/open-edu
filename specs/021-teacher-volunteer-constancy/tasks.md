---

description: "Actionable, dependency-ordered task list for Constancia de Voluntariado Docente y Encuesta de Experiencia ONG"
---

# Tasks: Constancia de Voluntariado Docente y Encuesta de Experiencia ONG

**Input**: Design documents from `/specs/021-teacher-volunteer-constancy/`  
**Prerequisites**: [plan.md](file:///Users/jssmy/Documents/projects/open-edu/specs/021-teacher-volunteer-constancy/plan.md), [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/021-teacher-volunteer-constancy/spec.md), [research.md](file:///Users/jssmy/Documents/projects/open-edu/specs/021-teacher-volunteer-constancy/research.md), [data-model.md](file:///Users/jssmy/Documents/projects/open-edu/specs/021-teacher-volunteer-constancy/data-model.md), [http-endpoints.md](file:///Users/jssmy/Documents/projects/open-edu/specs/021-teacher-volunteer-constancy/contracts/http-endpoints.md)

**Tests**: Se incluyen pruebas unitarias y Feature con Pest 4 conforme al Principio VII de la Constitución de Open-Edu.

**Organization**: Las tareas están agrupadas por historia de usuario (`US1`, `US2`, `US3`) para permitir implementación y validación independiente.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias incompletas)
- **[Story]**: Historia de usuario asociada (`US1`, `US2`, `US3`)

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Inicializar la estructura del módulo `Volunteering`, permisos RBAC y migración de base de datos.

- [X] T001 Create modular hexagonal directory structure (`Domain/`, `Application/`, `Infrastructure/Persistence/`, `Infrastructure/Http/Requests/`) in `app/Modules/Volunteering/`
- [X] T002 [P] Register `volunteering.manage` and `volunteering.request` permissions in `app/Modules/Identity/Domain/PermissionDictionary.php`
- [X] T003 [P] Create migration for `volunteer_survey_questions`, `volunteer_survey_submissions`, `volunteer_survey_answers`, `volunteer_constancy_requests`, and `volunteer_constancies` (with constraints: `type` string(32), `status` string(24) indexed, `code` string(64) unique, `file_url` string(255) not null, `survey_question_id` nullable `nullOnDelete`) in `database/migrations/2026_11_22_000001_create_volunteering_tables.php`
- [X] T004 Update role-permission seeder to assign `volunteering.manage` to `administrador` and `volunteering.request` to `docente` in `database/seeders/RolesAndPermissionsSeeder.php` (depends on T002)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Entidades de dominio puras, enumeraciones, modelos Eloquent, puerto de repositorio y proveedor de inyección.

**⚠️ CRITICAL**: Ninguna historia de usuario debe iniciar antes de completar esta fase.

- [X] T005 [P] Create `QuestionType` enum (`text`, `rating`, `single_choice`, `multiple_choice`) in `app/Modules/Volunteering/Domain/QuestionType.php`
- [X] T006 [P] Create `ConstancyRequestStatus` enum (`pending`, `approved`, `rejected`) with transition helpers in `app/Modules/Volunteering/Domain/ConstancyRequestStatus.php`
- [X] T007 [P] Create pure domain entities `SurveyQuestion`, `SurveySubmission`, `SurveyAnswer`, `VolunteerConstancyRequest`, and `VolunteerConstancy` in `app/Modules/Volunteering/Domain/`
- [X] T008 [P] Define `VolunteeringRepository` and `ConstancyPdfGenerator` ports in `app/Modules/Volunteering/Domain/VolunteeringRepository.php` and `app/Modules/Volunteering/Domain/ConstancyPdfGenerator.php`
- [X] T009 [P] Create Eloquent models (`SurveyQuestionModel`, `SurveySubmissionModel`, `SurveyAnswerModel`, `VolunteerConstancyRequestModel`, `VolunteerConstancyModel`) with relationships and casts in `app/Modules/Volunteering/Infrastructure/Persistence/` (depends on T003)
- [X] T010 Implement `EloquentVolunteeringRepository` in `app/Modules/Volunteering/Infrastructure/EloquentVolunteeringRepository.php` and bind ports in `app/Providers/AppServiceProvider.php` (depends on T007, T008, T009)
- [X] T011 [P] Create `VolunteeringSurveySeeder` with initial NGO experience survey questions in `database/seeders/VolunteeringSurveySeeder.php` (depends on T009)

**Checkpoint**: Fundación lista; las historias de usuario `US1`, `US2` y `US3` pueden implementarse de forma ordenada o en paralelo.

---

## Phase 3: User Story 1 - Administración de Preguntas de Encuesta sobre la ONG (Priority: P1) 🎯 MVP

**Goal**: Permitir al Administrador crear, editar, reordenar con arrastrar y soltar (`vuedraggable`), activar/desactivar y eliminar preguntas de encuesta ONG sin afectar respuestas históricas.

**Independent Test**: Iniciar sesión como `administrador`, abrir `/admin/volunteering/questions`, crear preguntas de los 4 tipos, reordenarlas, desactivar/eliminar una y comprobar que persiste en BD y bloquea acceso a `docente` / `estudiante`.

### Tests for User Story 1

- [X] T012 [P] [US1] Write Feature tests for admin survey question CRUD, validation (`prompt` min 5 chars, `options` min 2 items for choice types), reordering, toggle, deletion, and 403 authorization for non-admins in `tests/Feature/Volunteering/AdminSurveyQuestionsTest.php`

### Implementation for User Story 1

- [X] T013 [P] [US1] Implement `ListSurveyQuestions`, `SaveSurveyQuestion`, `ReorderSurveyQuestions`, `ToggleSurveyQuestionStatus`, and `DeleteSurveyQuestion` use cases in `app/Modules/Volunteering/Application/`
- [X] T014 [P] [US1] Create `SaveSurveyQuestionRequest` (`prompt` required|string|min:5, `type` in `QuestionType`, `options` required_if single/multiple choice min:2, `is_required` boolean, `is_active` boolean) and `ReorderSurveyQuestionsRequest` (`ordered_ids` required|array) in `app/Modules/Volunteering/Infrastructure/Http/Requests/`
- [X] T015 [US1] Implement thin `AdminSurveyQuestionController` (`index`, `store`, `update`, `reorder`, `toggle`, `destroy`) in `app/Modules/Volunteering/Infrastructure/Http/AdminSurveyQuestionController.php` (depends on T013, T014)
- [X] T016 [US1] Register `admin.volunteering.questions.*` routes with `can:volunteering.manage` middleware in `routes/web.php` (depends on T015)
- [X] T017 [US1] Create `resources/js/pages/Admin/Volunteering/SurveyQuestions.vue` using `vuedraggable` with accessible drag handle (`aria-label`), question form (supports `text`, `rating`, `single_choice`, `multiple_choice`), `IconButton` actions, and `AlertDialog` delete confirmation (depends on T016)
- [X] T018 [US1] Add "Encuestas ONG" navigation item for `volunteering.manage` in `resources/js/layouts/AppLayout.vue` (depends on T016)

**Checkpoint**: User Story 1 completamente funcional y verificable de forma independiente.

---

## Phase 4: User Story 2 - Respuesta de Encuesta ONG por el Docente y Envío de Solicitud (Priority: P1)

**Goal**: Habilitar al Docente una vista dedicada `"Constancias de Voluntariado"` para sus cursos programados en estado `finished`, responder la encuesta ONG guardando una copia inmutable de cada pregunta y crear automáticamente la solicitud en estado `pending`.

**Independent Test**: Con un docente asignado a un `CourseOffering` `finished`, responder la encuesta en `/teacher/volunteering/offerings/{courseOffering}/survey`, verificar en BD la copia snapshot en `volunteer_survey_answers`, la solicitud `pending` en `volunteer_constancy_requests` y el bloqueo de envíos duplicados.

### Tests for User Story 2

- [X] T019 [P] [US2] Write Unit tests for survey submission rules (finished offering check, active questions check, required answers validation, no duplicate pending/approved requests, allow resubmit after rejected) in `tests/Unit/Volunteering/SubmitVolunteerSurveyTest.php`
- [X] T020 [P] [US2] Write Feature tests for `/teacher/volunteering`, `/teacher/volunteering/offerings/{courseOffering}/survey`, immutable question snapshot persistence after admin question edit/delete, and ensuring teachers cannot obtain course certificates for taught offerings in `tests/Feature/Volunteering/TeacherVolunteeringSurveyTest.php`

### Implementation for User Story 2

- [X] T021 [P] [US2] Implement `ListTeacherFinishedOfferings` and `SubmitVolunteerSurvey` (persists `SurveySubmission`, immutable question snapshot per `SurveyAnswer`, and `pending` `VolunteerConstancyRequest` inside DB transaction + `Auditor` log) in `app/Modules/Volunteering/Application/`
- [X] T022 [P] [US2] Create `SubmitVolunteerSurveyRequest` in `app/Modules/Volunteering/Infrastructure/Http/Requests/SubmitVolunteerSurveyRequest.php`
- [X] T023 [US2] Implement thin `TeacherVolunteeringController` (`index`, `survey`, `submit`) verifying offering ownership and `OfferingStatus::Finished` in `app/Modules/Volunteering/Infrastructure/Http/TeacherVolunteeringController.php` (depends on T021, T022)
- [X] T024 [US2] Register `teacher.volunteering.*` routes with `can:volunteering.request` middleware in `routes/web.php` (depends on T023)
- [X] T025 [P] [US2] Create `resources/js/pages/Teacher/Volunteering/Index.vue` listing finished scheduled courses, request status badges (`pending`, `approved`, `rejected` with `rejection_reason`), survey action, and constancy download action (depends on T024)
- [X] T026 [P] [US2] Create `resources/js/pages/Teacher/Volunteering/SurveyForm.vue` rendering active NGO survey questions (`text`, `rating` 1-5, `single_choice`, `multiple_choice`) with inline validation errors and loading state (depends on T024)
- [X] T027 [US2] Add "Constancias de Voluntariado" navigation item for `volunteering.request` in `resources/js/layouts/AppLayout.vue` (depends on T024)

**Checkpoint**: User Story 2 funcional; el docente puede responder encuestas y generar solicitudes con snapshots inmutables.

---

## Phase 5: User Story 3 - Módulo de Aprobación de Solicitudes y Emisión de Constancia PDF (Priority: P1)

**Goal**: Proveer al Administrador una bandeja paginada de solicitudes, vista de detalle con lectura de snapshots históricos, acciones de aprobar (emitiendo PDF oficial de la ONG) o rechazar con motivo, y descarga segura del PDF para el docente y el administrador.

**Independent Test**: Como Administrador, filtrar solicitudes en `/admin/volunteering/requests`, abrir el detalle de una solicitud cuya pregunta maestra fue editada posteriormente (verificando que muestra el texto original), aprobarla para generar el PDF y descargar la constancia como Docente y como Administrador.

### Tests for User Story 3

- [X] T028 [P] [US3] Write Feature tests for admin constancy request listing (pagination + `?q=&status=` filters), detail view showing immutable snapshot, approval generating PDF + `VolunteerConstancy`, rejection with `rejection_reason`, and authorized/unauthorized PDF download in `tests/Feature/Volunteering/AdminConstancyRequestsTest.php`

### Implementation for User Story 3

- [X] T029 [P] [US3] Implement `VolunteerConstancyPdfGenerator` (A4 landscape native PDF with `Asociación Un Día de Esperanza`, teacher full name, course name, offering `starts_on`–`ends_on`, `issued_at`, and unique verification `code` stored in `Storage::disk('local')` under `volunteer-constancies/{code}.pdf`) in `app/Modules/Volunteering/Infrastructure/VolunteerConstancyPdfGenerator.php`
- [X] T030 [P] [US3] Implement `ListConstancyRequests`, `GetConstancyRequestDetail`, `ApproveConstancyRequest` (transactional approval + PDF generation + `VolunteerConstancy` creation + `Auditor` log), and `RejectConstancyRequest` (`rejection_reason` min 5 chars + `Auditor` log) in `app/Modules/Volunteering/Application/` (depends on T029)
- [X] T031 [P] [US3] Create `RejectConstancyRequestFormRequest` (`rejection_reason` required|string|min:5) in `app/Modules/Volunteering/Infrastructure/Http/Requests/RejectConstancyRequestFormRequest.php`
- [X] T032 [US3] Implement thin `AdminConstancyRequestController` (`index`, `show`, `approve`, `reject`) and secure `download` action in `TeacherVolunteeringController` / `AdminConstancyRequestController` in `app/Modules/Volunteering/Infrastructure/Http/` (depends on T030, T031)
- [X] T033 [US3] Register `admin.volunteering.requests.*` (`can:volunteering.manage`) and `volunteering.constancies.download` routes in `routes/web.php` (depends on T032)
- [X] T034 [P] [US3] Create `resources/js/pages/Admin/Volunteering/ConstancyRequests.vue` using `Table`, `Pagination`, `useListFilters` (`?q=&status=&page=`), `Badge`, and `IconButton` with `aria-label` and tooltip (depends on T033)
- [X] T035 [P] [US3] Create `resources/js/pages/Admin/Volunteering/ConstancyRequestDetail.vue` displaying teacher/offering info, historical survey snapshot answers, Approve action, Reject modal/dialog with reason (`AlertDialog` / form), and constancy PDF download button (depends on T033)
- [X] T036 [US3] Add "Solicitudes de Constancia" navigation item for `volunteering.manage` in `resources/js/layouts/AppLayout.vue` (depends on T033)

**Checkpoint**: Flujo completo end-to-end operativo desde la creación de preguntas hasta la descarga de la constancia PDF aprobada.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Verificación de arquitectura hexagonal, calidad de código, tipado y documentación.

- [X] T037 [P] Add Architecture test verifying `App\Modules\Volunteering\Domain` and `Application` have zero dependencies on Eloquent or Laravel Facades in `tests/Arch/VolunteeringArchitectureTest.php`
- [X] T038 Run `vendor/bin/pint --dirty --format agent`, `npm run typecheck`, `npm run lint`, and `php artisan test --compact tests/Feature/Volunteering tests/Unit/Volunteering tests/Arch/VolunteeringArchitectureTest.php`
- [X] T039 Validate end-to-end scenarios against [quickstart.md](file:///Users/jssmy/Documents/projects/open-edu/specs/021-teacher-volunteer-constancy/quickstart.md) and update Obsidian requirement note if requested

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias; inicia de inmediato.
- **Foundational (Phase 2)**: Depende de Setup (Phase 1); **BLOQUEA** todas las historias de usuario (`US1`, `US2`, `US3`).
- **User Story 1 (Phase 3)**: Depende de Phase 2. Independiente de US2 y US3.
- **User Story 2 (Phase 4)**: Depende de Phase 2. Puede desarrollarse en paralelo con US1 (usa `SurveyQuestion` de Phase 2).
- **User Story 3 (Phase 5)**: Depende de Phase 2. Puede desarrollarse en paralelo con US1/US2 (usa `VolunteerConstancyRequest` y `SurveyAnswer` de Phase 2).
- **Polish (Phase 6)**: Depende de completar US1, US2 y US3.

### Parallel Opportunities

- En **Phase 1**: `T002` y `T003` en paralelo.
- En **Phase 2**: `T005`, `T006`, `T007`, `T008` en paralelo; luego `T009`, `T010`, `T011`.
- En **US1**: `T012`, `T013`, `T014` en paralelo; luego `T015` → `T016` → `T017` + `T018`.
- En **US2**: `T019`, `T020`, `T021`, `T022` en paralelo; luego `T023` → `T024` → `T025` + `T026` + `T027`.
- En **US3**: `T028`, `T029`, `T030`, `T031` en paralelo; luego `T032` → `T033` → `T034` + `T035` + `T036`.

---

## Parallel Example: User Story 1

```bash
# Lanzar en paralelo pruebas, casos de uso y form requests de US1:
Task: "T012 [P] [US1] Write Feature tests in tests/Feature/Volunteering/AdminSurveyQuestionsTest.php"
Task: "T013 [P] [US1] Implement use cases in app/Modules/Volunteering/Application/"
Task: "T014 [P] [US1] Create FormRequests in app/Modules/Volunteering/Infrastructure/Http/Requests/"
```

---

## Implementation Strategy

### MVP First (User Story 1 → User Story 2 → User Story 3)

1. Completar **Phase 1 (Setup)** + **Phase 2 (Foundational)**.
2. Completar **Phase 3 (US1)** y validar administración de preguntas ONG.
3. Completar **Phase 4 (US2)** y validar encuesta docente con snapshot inmutable + solicitud automática.
4. Completar **Phase 5 (US3)** y validar bandeja de aprobación + emisión y descarga de PDF.
5. Ejecutar **Phase 6 (Polish)**: Pint, `vue-tsc`, ESLint y Pest.
