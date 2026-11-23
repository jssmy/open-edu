---

description: "Task list for Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica"
---

# Tasks: Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica

**Input**: Design documents from `/specs/022-direct-scheduled-courses/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/http-contracts.md`, `quickstart.md`

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., `US1`, `US2`, `US3`)
- Every task includes exact repository file paths

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Preparar el entorno de trabajo y verificar el estado base de pruebas antes de modificar el esquema y los módulos.

- [X] T001 Verificar estado actual de pruebas relevantes en `tests/Feature/Courses/`, `tests/Feature/Scheduling/` y `tests/Feature/Enrollments/` ejecutando `php artisan test --compact`
- [X] T002 [P] Verificar estado actual de pruebas frontend ejecutando `npm run test` en `resources/js/__tests__/`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Consolidar el esquema de base de datos y las entidades/contratos base de `Course` y `CourseOffering` sin categorías ni cupos máximos.

**⚠️ CRITICAL**: Ninguna historia de usuario debe implementarse hasta completar esta fase.

- [X] T003 Crear migración en `database/migrations/2026_11_23_000001_remove_categories_and_max_capacity_add_target_role.php` para agregar `courses.target_role` (`string(64)`, not null, default `'estudiante'`, indexado con `status`), migrar datos existentes desde `course_categories.role_name` / `target_audience`, eliminar `courses.category_id`, eliminar tabla `course_categories` y eliminar `course_offerings.max_capacity`
- [X] T004 Actualizar modelo `Course` en `app/Modules/Courses/Infrastructure/Models/Course.php` removiendo `category_id`, la relación `category()` y referencias a `CourseCategory`, exponiendo `target_role` (default `'estudiante'`)
- [X] T005 [P] Actualizar contrato `CourseRepository` en `app/Modules/Courses/Domain/CourseRepository.php` reemplazando `category_id` por `target_role` en los shapes de creación y actualización
- [X] T006 [P] Actualizar modelo `CourseOffering` en `app/Modules/Scheduling/Infrastructure/Models/CourseOffering.php` removiendo `max_capacity` de `$fillable`, casts y helpers de vacantes

**Checkpoint**: Esquema y modelos base listos; las historias de usuario pueden desarrollarse en orden o en paralelo por capas.

---

## Phase 3: User Story 1 - Eliminación de Categorías y Asignación Directa de Rol al Curso (Priority: P1) 🎯 MVP

**Goal**: Eliminar todo flujo, almacenamiento, endpoint, filtro y UI de categorías de cursos, asignando directamente `target_role` en la creación y edición de cursos.

**Independent Test**: Crear y editar un curso como administrador seleccionando únicamente su rol destinatario (sin categoría), confirmar que no existe `POST /course-categories` ni filtros/badges de categoría en `/courses`, y verificar que un `docente` ve en `/courses` únicamente cursos `published` con `target_role = 'docente'`.

### Implementation for User Story 1

- [X] T007 [P] [US1] Eliminar `app/Modules/Courses/Application/CreateCourseCategory.php`, `app/Modules/Courses/Infrastructure/Models/CourseCategory.php`, `app/Modules/Courses/Infrastructure/Http/CourseCategoryController.php`, `app/Modules/Courses/Infrastructure/Http/Requests/SaveCourseCategoryRequest.php` y `database/seeders/CourseCategorySeeder.php`
- [X] T008 [P] [US1] Retirar la ruta `POST /course-categories` y el import de `CourseCategoryController` en `routes/web.php`
- [X] T009 [US1] Actualizar `app/Modules/Courses/Infrastructure/Http/Requests/SaveCourseRequest.php` reemplazando validación de `category_id` por `target_role` (`required`, `string`, `exists:roles,name`)
- [X] T010 [US1] Actualizar `app/Modules/Courses/Infrastructure/EloquentCourseRepository.php` y `app/Modules/Courses/Infrastructure/Http/CourseController.php` para persistir `target_role`, eliminar `category_id` y `categories`, enviar catálogo de `roles` a `Courses/Edit.vue`, y filtrar el catálogo de usuarios sin `courses.manage` por `target_role` coincidente con sus roles
- [X] T011 [P] [US1] Actualizar `database/seeders/TeacherCoursesSeeder.php` y `database/seeders/DatabaseSeeder.php` para sembrar cursos usando `target_role` sin `CourseCategory` ni `CourseCategorySeeder`
- [X] T012 [P] [US1] Actualizar `resources/js/components/courses/CourseCard.vue` para eliminar la etiqueta/badge de categoría manteniendo acceso al detalle por imagen o título
- [X] T013 [P] [US1] Actualizar `resources/js/pages/Courses/Index.vue`, `resources/js/pages/Courses/Edit.vue` y `resources/js/pages/Courses/Show.vue` para eliminar modales, filtros y selectores de categoría e incorporar el selector de `target_role` (por defecto `'estudiante'`)
- [X] T014 [US1] Actualizar pruebas en `tests/Feature/Courses/` para validar creación/edición de cursos con `target_role`, rechazo/inexistencia de `/course-categories` y visibilidad por rol sin categorías

**Checkpoint**: User Story 1 funcional y verificable de forma independiente.

---

## Phase 4: User Story 2 - Eliminación del Proceso de Matrícula Administrativa y Cupos Máximos (Priority: P1)

**Goal**: Retirar por completo el módulo de matrícula administrativa, el reporte de matrículas, el permiso `enrollments.manage` en navegación/UI y los campos de cupo máximo en Programación Académica.

**Independent Test**: Confirmar que `/enrollments` y `/reports/enrollments` no existen, que el menú lateral no muestra Matrícula ni Reporte de Matrículas, y que `/scheduling` crea y edita programaciones académicas sin campo `max_capacity`.

### Implementation for User Story 2

- [X] T015 [P] [US2] Retirar rutas `/enrollments`, `/courses/{courseId}/enrollments`, `/enrollments/{enrollment}/status` y `/reports/enrollments` en `routes/web.php`
- [X] T016 [P] [US2] Eliminar `app/Modules/Enrollments/Infrastructure/Http/EnrollmentController.php`, `app/Modules/Enrollments/Application/EnrollStudent.php`, `app/Modules/Enrollments/Application/ChangeEnrollmentStatus.php`, `app/Modules/Enrollments/Infrastructure/Http/Requests/StoreEnrollmentRequest.php`, `app/Modules/Enrollments/Infrastructure/Http/Requests/ChangeEnrollmentStatusRequest.php` y el método `enrollments()` en `app/Modules/Reports/Infrastructure/Http/ReportController.php`
- [X] T017 [P] [US2] Eliminar permiso `enrollments.manage` de `app/Modules/Identity/Domain/PermissionDictionary.php` y `database/seeders/RolesAndPermissionsSeeder.php`, y limpiar referencias en `app/Modules/Progress/Infrastructure/Http/CertificateController.php` y `app/Modules/Students/Infrastructure/Http/StudentController.php`
- [X] T018 [P] [US2] Eliminar `resources/js/pages/Enrollments/Index.vue` y `resources/js/pages/Courses/Enrollments.vue`, y retirar enlaces de Matrícula y Reporte de Matrículas en `resources/js/layouts/AppLayout.vue`
- [X] T019 [US2] Actualizar `app/Modules/Scheduling/Application/SaveSchedule.php`, `app/Modules/Scheduling/Infrastructure/Http/SchedulingController.php` (filtrando cursos por `target_role = 'estudiante'`), `app/Modules/Scheduling/Infrastructure/Http/Requests/` y `resources/js/pages/Scheduling/Index.vue` para eliminar `max_capacity` y contadores de vacantes
- [X] T020 [US2] Actualizar y limpiar pruebas obsoletas en `tests/Feature/Enrollments/` y `tests/Feature/Reports/` verificando ausencia de rutas administrativas y creación de programación académica sin `max_capacity`

**Checkpoint**: User Story 2 funcional y verificable de forma independiente.

---

## Phase 5: User Story 3 - Disponibilidad vía Programación Académica y Automatrícula del Estudiante con Horario y Validación de Cruces (Priority: P1)

**Goal**: Hacer que los cursos de `estudiante` estén disponibles únicamente tras publicarse en Programación Académica, permitiendo al estudiante automatricularse y desinscribirse desde **Mis Clases** (`/my/classes`) viendo su horario en `ScheduleCalendar` con validación estricta de unicidad por curso y no cruce de horarios.

**Independent Test**: Publicar un curso de `estudiante` sin programación publicada y verificar que no aparece en `/my/classes`; luego publicar un `CourseOffering` en `/scheduling`, comprobar que aparece disponible en `/my/classes`, automatricularse viendo el horario en `ScheduleCalendar`, validar rechazo 422 ante traslape con otro grupo y confirmar desinscripción conservando progreso.

### Implementation for User Story 3

- [X] T021 [US3] Implementar caso de uso `SelfEnrollStudentInOffering` en `app/Modules/Enrollments/Application/SelfEnrollStudentInOffering.php` validando curso `published` con `target_role = 'estudiante'`, offering en `publicada` o `en_curso`, máximo 1 grupo activo por `course_id` para el estudiante y ausencia de traslapes entre sesiones no canceladas usando `app/Modules/Scheduling/Domain/ConflictDetector.php`
- [X] T022 [P] [US3] Implementar caso de uso `SelfUnenrollStudentFromOffering` en `app/Modules/Enrollments/Application/SelfUnenrollStudentFromOffering.php` para cancelar la inscripción activa del estudiante en el offering conservando `lesson_progress`, `attempts` y `certificates`
- [X] T023 [US3] Actualizar `app/Modules/Scheduling/Application/GetStudentClasses.php` para retornar tanto `classes` (inscripciones activas del estudiante con sesiones para el calendario) como `availableCourses` (cursos `published` con `target_role = 'estudiante'` que tengan al menos un `CourseOffering` en `publicada` o `en_curso`, con sus grupos, docentes, modalidad y sesiones, sin `max_capacity`)
- [X] T024 [US3] Agregar métodos `enroll` y `unenroll` en `app/Modules/Scheduling/Infrastructure/Http/StudentClassController.php` y registrar `POST /my/classes/{offering}/enroll` y `DELETE /my/classes/{offering}/unenroll` en `routes/web.php`
- [X] T025 [US3] Actualizar `resources/js/pages/Student/MyClasses.vue` para mostrar: (1) sección de cursos/grupos publicados disponibles para automatricularse con detalle de sesiones y estado de inscripción, (2) `ScheduleCalendar` (FullCalendar) con las sesiones activas del estudiante, y (3) acción de desinscripción confirmada mediante `AlertDialog` (`requestAlertDialog`)
- [X] T026 [P] [US3] Actualizar prueba de componente `resources/js/__tests__/StudentClasses.test.ts` cubriendo listado disponible post-publicación, automatrícula, renderizado de calendario y confirmación de desinscripción
- [X] T027 [US3] Crear prueba Feature en `tests/Feature/Scheduling/StudentSelfEnrollmentTest.php` verificando: curso sin offering publicado no disponible, disponibilidad inmediata al publicar offering, automatrícula exitosa, bloqueo 422 por segundo grupo del mismo curso, bloqueo 422 por cruce de horarios (ignorando sesiones `cancelada`) y desinscripción preservando progreso

**Checkpoint**: User Story 3 funcional y verificable de forma independiente.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Asegurar calidad de código, consistencia visual y cobertura total de pruebas tras integrar las tres historias.

- [X] T028 [P] Ejecutar formateo PSR-12 en archivos PHP modificados con `vendor/bin/pint --dirty --format agent`
- [X] T029 [P] Ejecutar compilación frontend y suite de pruebas JS (`npm run build && npm run test`)
- [X] T030 Ejecutar suite completa de pruebas backend (`php artisan test --compact`) y verificar escenarios de `specs/022-direct-scheduled-courses/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias; inicia de inmediato.
- **Foundational (Phase 2)**: Depende de Phase 1; bloquea `US1`, `US2` y `US3`.
- **User Story 1 (Phase 3)**: Depende de Phase 2.
- **User Story 2 (Phase 4)**: Depende de Phase 2; puede ejecutarse en paralelo con US1 salvo ediciones compartidas en `routes/web.php`.
- **User Story 3 (Phase 5)**: Depende de Phase 2 (y se integra limpiamente tras US1/US2 al consumir `target_role` y offerings sin `max_capacity`).
- **Polish (Phase 6)**: Depende de la finalización de US1, US2 y US3.

### Parallel Opportunities

- En **Phase 2**: `T004`, `T005` y `T006` pueden ejecutarse en paralelo tras `T003`.
- En **Phase 3 (US1)**: `T007`, `T008`, `T011`, `T012` y `T013` operan en archivos distintos y pueden ejecutarse en paralelo.
- En **Phase 4 (US2)**: `T015`, `T016`, `T017` y `T018` operan en módulos/vistas independientes y pueden ejecutarse en paralelo.
- En **Phase 5 (US3)**: `T021` y `T022` en paralelo; `T026` y `T027` en paralelo tras `T024`/`T025`.

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Completar Phase 1 y Phase 2 (migración y modelos base).
2. Completar Phase 3 (US1: eliminar categorías y asignar `target_role` directo).
3. Validar US1 de forma independiente con `tests/Feature/Courses/`.

### Incremental Delivery

1. Phase 1 + Phase 2 → Base de datos y dominio limpios.
2. Phase 3 (US1) → Cursos sin categorías, con rol directo.
3. Phase 4 (US2) → Retiro de matrícula administrativa y cupos máximos.
4. Phase 5 (US3) → Disponibilidad tras publicación en Programación Académica y automatrícula en **Mis Clases** con calendario y validación de cruces.
5. Phase 6 → Pint, build, Vitest y suite completa Pest.
