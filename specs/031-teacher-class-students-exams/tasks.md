---

description: "Task list for feature 031-teacher-class-students-exams"
---

# Tasks: Alumnos Inscritos y Exámenes Rendidos por Clase para Docentes

**Input**: Design documents from `specs/031-teacher-class-students-exams/`  
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/routes.md`, `quickstart.md`

**Tests**: Se incluyen pruebas Pest Feature por historia de usuario conforme al principio VII de `.specify/memory/constitution.md` y a `specs/031-teacher-class-students-exams/quickstart.md`.

**Organization**: Las tareas están agrupadas por historia de usuario (US1, US2, US3) para permitir implementación y validación independiente de cada incremento.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias incompletas)
- **[Story]**: Historia de usuario a la que pertenece la tarea (`[US1]`, `[US2]`, `[US3]`)
- Todas las tareas incluyen rutas exactas de archivos en el repositorio

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Preparar el archivo de pruebas Feature y verificar el estado base del módulo `Scheduling`.

- [X] T001 Crear archivo base de pruebas Pest Feature en `tests/Feature/Scheduling/TeacherClassStudentsExamsTest.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Registrar el grupo de rutas protegidas por `scheduling.view-own` y asegurar la resolución de inscripción en clase.

**⚠️ CRITICAL**: Ninguna historia de usuario debe completarse sin estas rutas y validaciones base.

- [X] T002 Registrar rutas `teacher.classes.students`, `teacher.classes.students.assessments` y `teacher.classes.students.assessments.review` bajo `middleware('can:scheduling.view-own')` en `routes/web.php`

**Checkpoint**: Rutas registradas y protegidas por `auth` + `can:scheduling.view-own`.

---

## Phase 3: User Story 1 - Ver alumnos inscritos en una clase asignada (Priority: P1) 🎯 MVP

**Goal**: Permitir al docente acceder desde `/my/classes` al listado paginado en servidor y buscable de los alumnos inscritos en su clase asignada, con su identificación básica, fecha de inscripción y progreso.

**Independent Test**: Autenticarse como docente asignado (por oferta o por sesión), navegar desde `/my/classes` a `/my/classes/{offering}/students`, verificar paginación, búsqueda `?q=`, estado vacío y rechazo `403` para docentes no asignados.

### Tests for User Story 1

- [X] T003 [P] [US1] Escribir pruebas Pest para listado paginado de alumnos de la clase, búsqueda `?q=`, asignación docente por oferta o sesión, estado vacío y `403` a docente no asignado en `tests/Feature/Scheduling/TeacherClassStudentsExamsTest.php`

### Implementation for User Story 1

- [X] T004 [US1] Implementar caso de uso `GetClassStudents` (paginación en servidor de `Enrollment` por `course_offering_id`, búsqueda por nombre/correo/documento y cálculo de progreso sin N+1) en `app/Modules/Scheduling/Application/GetClassStudents.php`
- [X] T005 [US1] Implementar acción `students(Request $request, CourseOffering $offering, GetClassStudents $getClassStudents)` con `Gate::authorize('viewOwn', $offering)` en `app/Modules/Scheduling/Infrastructure/Http/TeacherClassController.php`
- [X] T006 [P] [US1] Crear vista `Teacher/ClassStudents.vue` usando `AppLayout`, `Table`, `Pagination`, `EmptyState`, `Badge` y `useListFilters` en `resources/js/pages/Teacher/ClassStudents.vue`
- [X] T007 [US1] Agregar acción/botón "Ver Alumnos" hacia `/my/classes/${item.id}/students` en las tarjetas de clase de `resources/js/pages/Teacher/Classes.vue`

**Checkpoint**: User Story 1 (MVP) completamente funcional y verificable de forma independiente.

---

## Phase 4: User Story 2 - Ver exámenes rendidos por los alumnos de la clase (Priority: P2)

**Goal**: Permitir al docente consultar las evaluaciones publicadas del curso de su clase para un alumno inscrito, viendo únicamente el último intento completado (o estado `En curso` / `Pendiente`), y abrir la revisión de respuestas en modo solo lectura.

**Independent Test**: Desde `/my/classes/{offering}/students`, abrir `/my/classes/{offering}/students/{student}/assessments`, verificar que solo se muestren evaluaciones del curso de la clase, que en múltiples intentos se muestre solo el último completado, que `in_progress` no habilite revisión, que alumno no inscrito retorne `404` y que `/review` muestre `Assessments/Review.vue` en solo lectura.

### Tests for User Story 2

- [X] T008 [P] [US2] Escribir pruebas Pest para evaluaciones acotadas al curso de la clase, selección exclusiva del último intento completado, estado `in_progress`, `404` para alumno no inscrito o examen de otro curso, y revisión en solo lectura en `tests/Feature/Scheduling/TeacherClassStudentsExamsTest.php`

### Implementation for User Story 2

- [X] T009 [US2] Implementar caso de uso `GetClassStudentAssessments` (verificación de inscripción en `CourseOffering`, evaluaciones con `is_published = true` de `$offering->course_id` y último intento con `status IN ('completed', 'submitted')`) en `app/Modules/Scheduling/Application/GetClassStudentAssessments.php`
- [X] T010 [US2] Implementar acciones `studentAssessments()` y `reviewStudentAssessment()` (reutilizando `Assessments/Review` con `isStudent: false`, `canContinue: false` y `backUrl`) en `app/Modules/Scheduling/Infrastructure/Http/TeacherClassController.php`
- [X] T011 [P] [US2] Crear vista `Teacher/ClassStudentAssessments.vue` mostrando datos del alumno en la clase y tabla/tarjetas de evaluaciones con estado, calificación y acción de revisión en `resources/js/pages/Teacher/ClassStudentAssessments.vue`
- [X] T012 [US2] Agregar acción por fila (`IconButton`) para navegar a `/my/classes/${offering.id}/students/${row.student_id}/assessments` en `resources/js/pages/Teacher/ClassStudents.vue`

**Checkpoint**: User Stories 1 y 2 funcionan de forma independiente y segura.

---

## Phase 5: User Story 3 - Resumen de participación en exámenes desde el listado de la clase (Priority: P3)

**Goal**: Mostrar directamente en cada fila del listado de alumnos de la clase el indicador resumido `X / Y rendidos` respecto a las evaluaciones publicadas del curso.

**Independent Test**: Verificar que `/my/classes/{offering}/students` incluya `completed_assessments_count` y `published_assessments_count` calculados de forma agregada y los renderice en la columna correspondiente de `Teacher/ClassStudents.vue`.

### Tests for User Story 3

- [X] T013 [P] [US3] Escribir prueba Pest verificando el conteo resumido `completed_assessments_count` y `published_assessments_count` por alumno en `tests/Feature/Scheduling/TeacherClassStudentsExamsTest.php`

### Implementation for User Story 3

- [X] T014 [US3] Agregar conteo agregado de evaluaciones publicadas completadas por estudiante (sin consultas N+1) en `app/Modules/Scheduling/Application/GetClassStudents.php`
- [X] T015 [US3] Renderizar columna/badge de resumen de exámenes (`X / Y rendidos`) en `resources/js/pages/Teacher/ClassStudents.vue`

**Checkpoint**: Todas las historias de usuario (US1, US2, US3) están completas e integradas.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Validación de estilo, tipado, linting y ejecución completa de pruebas de la feature.

- [X] T016 Ejecutar formateador PHP `vendor/bin/pint --dirty --format agent` sobre los archivos modificados
- [X] T017 [P] Ejecutar verificación de tipos y linting frontend (`npm run typecheck && npm run lint`)
- [ ] T018 Ejecutar suite completa de pruebas `php artisan test --compact tests/Feature/Scheduling/TeacherClassStudentsExamsTest.php` según `specs/031-teacher-class-students-exams/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Sin dependencias; inicia de inmediato.
- **Foundational (Phase 2)**: Depende de Phase 1; bloquea la ejecución de US1, US2 y US3.
- **User Story 1 (Phase 3 - P1)**: Depende de Phase 2. Entregable MVP independiente.
- **User Story 2 (Phase 4 - P2)**: Depende de Phase 2 y reutiliza la tabla de `Teacher/ClassStudents.vue` (T006) para el enlace directo (T012).
- **User Story 3 (Phase 5 - P3)**: Depende de `GetClassStudents` (T004) y `Teacher/ClassStudents.vue` (T006).
- **Polish (Phase 6)**: Depende de todas las historias completadas.

### Parallel Opportunities

- Dentro de US1: T003 (tests), T004 (backend use case) y T006 (Vue page) pueden desarrollarse en paralelo una vez definidas las rutas en T002.
- Dentro de US2: T008 (tests), T009 (backend use case) y T011 (Vue page) pueden desarrollarse en paralelo.
- En Polish: T016 (Pint) y T017 (`typecheck` + `lint`) pueden correr en paralelo antes de la corrida final T018.

---

## Parallel Example: User Story 1

```bash
# En paralelo una vez completado T002:
Task: "T003 [P] [US1] Escribir pruebas Pest para US1 en tests/Feature/Scheduling/TeacherClassStudentsExamsTest.php"
Task: "T006 [P] [US1] Crear vista Teacher/ClassStudents.vue en resources/js/pages/Teacher/ClassStudents.vue"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Completar Phase 1 y Phase 2 (T001–T002).
2. Completar Phase 3 (US1: T003–T007).
3. **STOP and VALIDATE**: Ejecutar pruebas de US1 y validar `/my/classes/{offering}/students` en navegador.

### Incremental Delivery

1. Setup + Foundational → base lista.
2. US1 → Listado de alumnos inscritos por clase (MVP).
3. US2 → Consulta de exámenes rendidos por alumno + revisión en solo lectura.
4. US3 → Resumen de participación en exámenes en la tabla de la clase.
5. Polish → Pint, `typecheck`, `lint` y suite Pest en verde.
