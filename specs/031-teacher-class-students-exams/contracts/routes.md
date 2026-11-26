# Contracts: Rutas Web / Inertia para Docentes por Clase

**Feature**: `031-teacher-class-students-exams` | **Date**: 2026-11-26

Todas las rutas requieren middleware `auth` y `can:scheduling.view-own`, además de autorización por instancia `Gate::authorize('viewOwn', $offering)` en el controlador.

## 1. Listado de alumnos inscritos en una clase

- **Method & Path**: `GET /my/classes/{offering}/students`
- **Route Name**: `teacher.classes.students`
- **Query Parameters**:
  - `q?: string` — Búsqueda por nombre, correo o número de documento del estudiante.
  - `page?: number` — Página actual (paginación en servidor, 15 por página).
- **Authorization**:
  - Usuario autenticado con permiso `scheduling.view-own` y asignado a `$offering` (por `course_offering_teacher` o `course_sessions`). Caso contrario: `403 Forbidden`.
- **Inertia Page**: `Teacher/ClassStudents`
- **Props**:
  - `offering`: `{ id: number, group_code: string, modality: string, starts_on: ?string, ends_on: ?string, course: { id: number, name: string } }`
  - `students`: Paginador estándar de Laravel/Inertia con ítems `ClassStudentRow` (`data`, `links`, `meta` / `current_page`, `last_page`, `total`).
  - `filters`: `{ q: string }`
  - `publishedAssessmentsCount`: `number`

## 2. Exámenes rendidos por un alumno en la clase

- **Method & Path**: `GET /my/classes/{offering}/students/{student}/assessments`
- **Route Name**: `teacher.classes.students.assessments`
- **Authorization**:
  - `Gate::authorize('viewOwn', $offering)`
  - Verificación de que `$student` esté inscrito en `$offering` (`Enrollment` con `course_offering_id = $offering->id` y `student_id = $student->id`). Caso contrario: `404 Not Found`.
- **Inertia Page**: `Teacher/ClassStudentAssessments`
- **Props**:
  - `offering`: `{ id: number, group_code: string, modality: string, course: { id: number, name: string } }`
  - `student`: `{ id: number, name: string, email: string, document_number: ?string, enrolled_at: ?string, progress_percentage: number }`
  - `assessments`: `ClassStudentAssessmentRow[]` (únicamente evaluaciones publicadas de `$offering->course_id`).

## 3. Revisión en modo solo lectura del último intento completado

- **Method & Path**: `GET /my/classes/{offering}/students/{student}/assessments/{assessment}/review`
- **Route Name**: `teacher.classes.students.assessments.review`
- **Authorization**:
  - `Gate::authorize('viewOwn', $offering)`
  - `$student` inscrito en `$offering` (`404` si no).
  - `$assessment->course_id === $offering->course_id` (`404` si no).
- **Inertia Page**: `Assessments/Review` (reutilizada)
- **Props**:
  - `assessment`, `student`, `attempt` (último intento con `status IN ('completed', 'submitted')`, o `null` si no existe), `questions` (solo lectura con respuesta marcada y corrección), `isStudent: false`, `canContinue: false`, `backUrl: "/my/classes/{offering}/students/{student}/assessments"`.
