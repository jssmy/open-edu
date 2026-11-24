# Data Model: Alertas de Inscripción Fallida en Vista de Estudiante

Esta funcionalidad no introduce nuevas tablas ni modifica el esquema de base de datos. Opera sobre las entidades existentes:

## Entidades involucradas

- **Enrollment (`enrollments`)**:
  - `student_id`, `user_id`, `course_id`, `course_offering_id`, `status` (`active` | `suspended` | `cancelled`), `enrolled_at`.
  - Regla: un estudiante solo puede tener una inscripción activa por curso.
- **CourseOffering (`course_offerings`)**:
  - `course_id`, `group_code`, `status`, `starts_on`, `ends_on`.
  - Regla: debe ser `isEnrollable()` y pertenecer a un curso `published` de categoría `estudiante`.
- **CourseSession (`course_sessions`)**:
  - `course_offering_id`, `title`, `session_date`, `starts_at`, `ends_at`, `status`.
  - Regla: las sesiones no canceladas no deben solaparse con sesiones activas de otros cursos en los que el estudiante ya esté inscrito.

## Estado de UI (transitorio en cliente)

- **`AlertDialogState` (`useAlertDialog.ts`)**:
  - `variant`: `'danger'` en inscripción fallida, `'success'` en inscripción exitosa.
  - `title`: `'Inscripción fallida'` (error) o `'Inscripción exitosa'` (éxito).
  - `message`: texto exacto del error de dominio o respaldo genérico.
  - `confirmLabel`: `'Entendido'`, `cancelLabel`: `null`.
