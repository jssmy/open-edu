# Research: Alumnos Inscritos y Exámenes Rendidos por Clase para Docentes

**Feature**: `031-teacher-class-students-exams` | **Date**: 2026-11-26

## 1. Autorización de docente sobre una clase (`CourseOffering`)

- **Decision**: Reutilizar `SchedulePolicy::viewOwn(User $user, ?CourseOffering $offering = null)` junto con la verificación explícita de que el `Student` esté inscrito en esa `$offering` (`enrollments.course_offering_id = $offering->id`) y que el `Assessment` pertenezca al curso de esa `$offering` (`assessments.course_id = $offering->course_id`).
- **Rationale**: `SchedulePolicy::viewOwn` ya contempla tanto docentes asignados directamente a la oferta (`course_offering_teacher`) como docentes asignados a sesiones específicas (`course_sessions.teacher_id`), cumpliendo el caso borde de asignación a nivel de sesión o de clase. Además, acotar la consulta al `course_offering_id` impide que un docente vea alumnos de otras clases/grupos o evaluaciones de otros cursos.
- **Alternatives considered**:
  - Usar `/students/{studentId}` global (`can:students.view`): Rechazado porque expone todos los cursos del alumno (viola la aclaración Q1) y depende del permiso global `students.view`.

## 2. Revisión de exámenes en modo solo lectura (`Assessments/Review.vue`)

- **Decision**: Exponer un endpoint acotado a la clase (`/my/classes/{offering}/students/{student}/assessments/{assessment}/review`) en `TeacherClassController` (o delegando la construcción de props compartidas con `AssessmentController::review`) que renderice `Assessments/Review.vue` filtrando explícitamente el **último intento completado/enviado** (`whereIn('status', ['completed', 'submitted'])->latest('id')->first()`).
- **Rationale**:
  1. `AssessmentController::review` actualmente usa `Gate::authorize('viewResults', $assessment)` que solo verifica `$assessment->course->teachers()`, dejando fuera a docentes asignados únicamente a nivel de oferta o sesión, y además toma `latest('id')` sin filtrar por completado (lo que mostraría un intento `in_progress` si el alumno inició otro intento después de completar uno).
  2. Un endpoint acotado a `{offering}` y `{student}` garantiza que el docente solo revise intentos de alumnos inscritos en su clase, mostrando únicamente el último intento completado (aclaración Q2) y pasando `backUrl` hacia `/my/classes/{offering}/students/{student}/assessments`.
- **Alternatives considered**:
  - Modificar `AssessmentController::review` global para todos los roles: Mayor riesgo de regresión para estudiantes que necesitan ver si tienen un intento `in_progress` para continuar. Se prefiere mantener intacto el flujo del estudiante y servir la revisión acotada al docente desde el contexto de su clase.

## 3. Inscripción permanente y consultas agregadas sin N+1

- **Decision**: Consultar `Enrollment` filtrado por `course_offering_id = $offering->id` con `join` o `whereHas` sobre `Student` y `User` para búsqueda (`name`, `email`, `document_number` / `identifier`) y paginación en servidor (`paginate(15)->withQueryString()`). Calcular el progreso de lecciones y el resumen de exámenes rendidos (`completed_assessments_count` vs `published_assessments_count`) de forma agregada para la página actual de estudiantes.
- **Rationale**: La aclaración Q3 confirmó que no existe desmatrícula ni retiro, por lo que no se requiere filtro de estado de matrícula. La paginación en servidor + cargas agregadas por lote cumplen el criterio de rendimiento (SC-004) y la Constitución XI (`Table` + `Pagination` + `useListFilters`).
- **Alternatives considered**:
  - Cargar todos los alumnos en memoria y filtrar en Vue: Rechazado explícitamente por la Constitución XI y SC-004.
