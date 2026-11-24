---

description: "Task list for Aulas sin Cupos y Banner Informativo Post-Encuesta ONG"
---

# Tasks: Aulas sin Cupos y Banner Informativo Post-Encuesta ONG

**Input**: Design documents from `/specs/025-classrooms-no-capacity-survey-notice/`  
**Prerequisites**: `plan.md` (required), `spec.md` (required), `research.md`, `data-model.md`, `contracts/ui-and-http-contracts.md`, `quickstart.md`

**Organization**: Tasks are grouped by user story (`US1` and `US2`, both Priority P1) to enable independent implementation and testing.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (`[US1]`, `[US2]`)
- Every task includes exact file paths.

---

## Phase 1: Setup & Baseline

**Purpose**: Confirmar el estado base de pruebas en los módulos afectados antes de aplicar cambios.

- [x] T001 Verificar que las pruebas actuales de programación y voluntariado pasan con `php artisan test --compact tests/Feature/Scheduling/ tests/Feature/Volunteering/`

---

## Phase 2: User Story 1 - Gestión de Aulas sin Concepto de Cupos (Priority: P1) 🎯 MVP

**Goal**: Eliminar la solicitud, validación, proyección y visualización de cupos/capacidad en el módulo de gestión de aulas y en los selectores de programación académica.

**Independent Test**: Ingresar a `/scheduling/classrooms`, listar, crear y editar un aula verificando que no existe columna ni campo de capacidad, y comprobar en `/scheduling` que los selectores de aula muestran únicamente el nombre sin `(X cupos)`.

### Implementation for User Story 1

- [x] T002 [P] [US1] Eliminar la regla de validación `'capacity'` en `app/Modules/Scheduling/Infrastructure/Http/Requests/SaveClassroomRequest.php` dejando únicamente `'name'` (`required|string|max:120|unique`) e `'is_active'` (`sometimes|boolean`)
- [x] T003 [P] [US1] Dejar de asignar `'capacity'` desde entrada de usuario en `app/Modules/Scheduling/Application/ManageClassrooms.php` (y actualizar la firma PHPDoc en `app/Modules/Scheduling/Domain/ScheduleRepository.php` si aplica)
- [x] T004 [P] [US1] Omitir `'capacity'` de la proyección Inertia en `app/Modules/Scheduling/Infrastructure/Http/ClassroomController.php` (`index`)
- [x] T005 [P] [US1] Omitir `'capacity'` en las consultas y props de aulas en `app/Modules/Scheduling/Infrastructure/Http/SchedulingController.php`
- [x] T006 [P] [US1] Eliminar la columna `Capacidad`, el slot `#cell-capacity`, el campo `Capacidad (opcional)` del modal y la propiedad `capacity` del formulario/tipo en `resources/js/pages/Scheduling/Classrooms.vue`
- [x] T007 [P] [US1] Eliminar el sufijo `(${c.capacity} cupos)` y el campo `capacity` del tipo `classrooms` en `resources/js/pages/Scheduling/Index.vue` y `resources/js/pages/Scheduling/Pending.vue`

### Tests for User Story 1

- [x] T008 [US1] Actualizar y ampliar las pruebas en `tests/Feature/Scheduling/ClassroomPeriodTest.php` para verificar creación/edición de aulas solo con `name` e `is_active` y ausencia de `capacity` en las props de `/scheduling/classrooms` y `/scheduling`
- [x] T009 [P] [US1] Verificar en `resources/js/__tests__/SchedulingIndex.test.ts` que las opciones de aula no muestran texto de cupos y que el suite Vitest pasa

**Checkpoint**: User Story 1 queda completa y verificable de forma independiente.

---

## Phase 3: User Story 2 - Banner Informativo y Anonimato de Encuesta ONG (Priority: P1)

**Goal**: Mostrar el banner de alerta (`Alert.vue`) indicando que la encuesta ONG es anónima y no influye en la emisión del certificado/constancia tanto antes de enviar la encuesta como inmediatamente tras enviarla, y desvincular la identidad del docente de las respuestas de encuesta en el módulo administrativo.

**Independent Test**: Completar y enviar la encuesta ONG desde `/teacher/volunteering/offerings/{id}/survey` verificando el banner antes y después del envío (y que desaparece al recargar `/teacher/volunteering`), y comprobar en `/admin/volunteering/requests/{id}` y `/admin/volunteering/responses` que las respuestas no exponen identidad del docente.

### Implementation for User Story 2

- [x] T010 [P] [US2] Compartir `flash.survey_notice` en `app/Http/Middleware/HandleInertiaRequests.php` y enviarlo como `->with('survey_notice', true)` al redirigir en `app/Modules/Volunteering/Infrastructure/Http/TeacherVolunteeringController.php` (`submit`)
- [x] T011 [P] [US2] Mostrar `<Alert variant="info">` con el mensaje de anonimato y no influencia en la emisión del certificado/constancia en `resources/js/pages/Teacher/Volunteering/SurveyForm.vue` (encima del formulario cuando existen preguntas activas)
- [x] T012 [P] [US2] Mostrar `<Alert variant="info">` cuando `$page.props.flash?.survey_notice` sea verdadero en `resources/js/pages/Teacher/Volunteering/Index.vue`
- [x] T013 [US2] Eliminar `answers` de `findConstancyRequestDetail` en `app/Modules/Volunteering/Infrastructure/EloquentVolunteeringRepository.php` y agregar `listAnonymousSurveyResponses` (proyectando únicamente `submitted_at` y `answers` sin `teacher_id`, nombre, correo ni `constancy_request_id`) junto con el método en `app/Modules/Volunteering/Domain/VolunteeringRepository.php`
- [x] T014 [US2] Crear el caso de uso `app/Modules/Volunteering/Application/ListAnonymousSurveyResponses.php` y exponer la ruta `GET /admin/volunteering/responses` (`can:volunteering.manage`) en `routes/web.php` y `app/Modules/Volunteering/Infrastructure/Http/AdminSurveyQuestionController.php` (o `AdminSurveyResponseController.php`)
- [x] T015 [P] [US2] Actualizar `resources/js/pages/Admin/Volunteering/ConstancyRequestDetail.vue` para remover el bloque de respuestas individuales del docente y mostrar un aviso informativo con enlace a las respuestas anónimas (`/admin/volunteering/responses`)
- [x] T016 [P] [US2] Crear la página `resources/js/pages/Admin/Volunteering/SurveyResponses.vue` (paginada, usando `Card`, `Pagination`, `EmptyState` del sistema de diseño) y agregar acceso desde `resources/js/pages/Admin/Volunteering/SurveyQuestions.vue`

### Tests for User Story 2

- [x] T017 [US2] Actualizar `tests/Feature/Volunteering/TeacherVolunteeringSurveyTest.php` para verificar que el envío exitoso de la encuesta flashea `survey_notice = true` en sesión hacia `/teacher/volunteering`
- [x] T018 [US2] Actualizar `tests/Feature/Volunteering/AdminConstancyRequestsTest.php` para verificar que `Admin/Volunteering/ConstancyRequestDetail` no incluye `answers` y que `GET /admin/volunteering/responses` devuelve respuestas anónimas sin identidad de docente ni solicitud (y bloquea usuarios sin permiso `volunteering.manage`)

**Checkpoint**: User Stories 1 y 2 funcionan y se prueban de forma independiente.

---

## Phase 4: Polish & Cross-Cutting Concerns

**Purpose**: Formateo, compilación frontend y validación integral según `quickstart.md`.

- [x] T019 Ejecutar `vendor/bin/pint --dirty --format agent` para asegurar cumplimiento de estilo PHP
- [x] T020 Ejecutar la suite completa afectada (`php artisan test --compact tests/Feature/Scheduling/ tests/Feature/Volunteering/`, `npm test -- --run` y `npm run build`) según `specs/025-classrooms-no-capacity-survey-notice/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)**: Inicia de inmediato.
- **Phase 2 (US1 - Aulas sin cupos)** y **Phase 3 (US2 - Banner y anonimato encuesta ONG)**: Son completamente independientes entre sí y pueden ejecutarse en paralelo o secuencialmente (`US1` primero como MVP o ambas a la vez).
- **Phase 4 (Polish)**: Depende de completar Phase 2 y Phase 3.

### Parallel Opportunities

- **US1**: `T002`, `T003`, `T004`, `T005`, `T006`, `T007` modifican archivos distintos y pueden ejecutarse en paralelo.
- **US2**: `T010`, `T011`, `T012` pueden ejecutarse en paralelo; `T015` y `T016` pueden ejecutarse en paralelo tras `T013`–`T014`.

---

## Parallel Example: User Story 1 & User Story 2

```bash
# US1 en paralelo:
T002 (SaveClassroomRequest.php), T003 (ManageClassrooms.php), T004 (ClassroomController.php),
T005 (SchedulingController.php), T006 (Classrooms.vue), T007 (Index.vue / Pending.vue)

# US2 banner en paralelo:
T010 (HandleInertiaRequests.php + TeacherVolunteeringController.php),
T011 (SurveyForm.vue), T012 (Teacher/Volunteering/Index.vue)
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Completar Phase 1 (`T001`).
2. Completar Phase 2 (`T002`–`T009`) y validar el módulo de aulas sin cupos.
3. Continuar con Phase 3 (`T010`–`T018`) para el banner informativo y anonimato de la encuesta ONG.
4. Cerrar con Phase 4 (`T019`–`T020`).
