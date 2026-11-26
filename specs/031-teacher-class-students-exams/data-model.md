# Data Model: Alumnos Inscritos y Exámenes Rendidos por Clase para Docentes

**Feature**: `031-teacher-class-students-exams` | **Date**: 2026-11-26

No se requieren nuevas tablas ni migraciones de base de datos. La funcionalidad se apoya en las entidades existentes del dominio:

## Entidades Existentes y Relaciones Utilizadas

1. **CourseOffering (`course_offerings`)**
   - `id`, `course_id`, `group_code`, `modality`, `starts_on`, `ends_on`, `status`
   - Relaciones: `course()` (`BelongsTo Course`), `teachers()` (`BelongsToMany User`), `sessions()` (`HasMany CourseSession`), `enrollments()` (`HasMany Enrollment`).

2. **Enrollment (`enrollments`)**
   - `id`, `student_id`, `user_id`, `course_id`, `course_offering_id`, `enrolled_at`
   - Regla de dominio: La inscripción es permanente (no existe desmatrícula ni retiro). Todo registro en `enrollments` con `course_offering_id` corresponde a un alumno inscrito en esa clase.

3. **Student (`students`) & User (`users`)**
   - `students`: `id`, `user_id`, `document_type`, `document_number`, `is_active`
   - `users`: `id`, `name`, `email`, `username`

4. **Assessment (`assessments`)**
   - `id`, `course_id`, `title`, `instructions`, `total_score`, `passing_score`, `max_attempts`, `is_published`
   - Regla de alcance: Solo se listan las evaluaciones con `course_id = $offering->course_id` y `is_published = true`.

5. **Attempt (`assessment_attempts`)**
   - `id`, `assessment_id`, `student_id`, `user_id`, `attempt_number`, `status` (`in_progress`, `completed`, `submitted`), `score`, `passed`, `started_at`, `submitted_at`
   - Regla de selección (Q2): Para resultados y revisión del docente se selecciona únicamente el **último intento completado** (`status IN ('completed', 'submitted')`, ordenado por `id DESC`). Si no existe intento completado pero sí uno `in_progress`, se reporta estado `"En curso"` sin habilitar revisión de respuestas. Si no existen intentos, se reporta `"Pendiente"`.

## Estructuras de Proyección (DTOs hacia Inertia)

- **ClassStudentRow**:
  - `student_id: int`
  - `name: string`
  - `email: string`
  - `document_number: ?string`
  - `enrolled_at: ?string`
  - `progress_percentage: int` (0–100)
  - `completed_assessments_count: int`
  - `published_assessments_count: int`

- **ClassStudentAssessmentRow**:
  - `id: int`
  - `title: string`
  - `total_score: int|float`
  - `passing_score: int|float|null`
  - `status: 'completed' | 'in_progress' | 'pending'`
  - `latest_completed_attempt: ?{ id: int, attempt_number: int, score: int|float|null, passed: ?bool, submitted_at: ?string }`
  - `can_review: bool` (`true` únicamente cuando `latest_completed_attempt !== null`)
