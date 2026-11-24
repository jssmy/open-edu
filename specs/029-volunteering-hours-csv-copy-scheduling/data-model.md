# Data Model: Horas en Constancia, Exportación CSV Versionada, Copia de Cursos y Sesiones por Rango

**Feature**: `029-volunteering-hours-csv-copy-scheduling` | **Date**: 2026-11-23

## Cambios en Esquema y Entidades

### 1. `volunteer_constancies`
- **Nuevo campo**: `total_hours` (`decimal(6,2)`, default `0`).
- **Origen**: Calculado al aprobar la solicitud sumando `(ends_at - starts_at)` en horas de todas las sesiones no canceladas (`status !== 'cancelled'`) del `CourseOffering` asociado.

### 2. `survey_versions` (nueva tabla)
- `id` (`bigint`, PK)
- `version_code` (`string(24)`, unique — formato `ddmmyyyy-vN`, ej. `23112026-v1`)
- `month_key` (`string(6)`, index — formato `mmyyyy`, ej. `112026`)
- `sequence` (`unsignedInteger` — `1, 2, 3...` reiniciado por cada `month_key`)
- `created_at` (`timestamp`)

### 3. `survey_submissions`
- **Nuevo campo**: `survey_version` (`string(24)`, nullable — almacena el `version_code` vigente al momento de enviar la encuesta; para envíos previos sin dato, se muestra fallback `ddmmyyyy-v1` derivado de `submitted_at`).

### 4. `CourseOffering` (`course_offerings`) + `CourseSession` (`course_sessions`)
- Sin cambios de columnas: `starts_on` y `ends_on` en `course_offerings` pasan a calcularse automáticamente en `SaveSchedule` como `min(session_date)` y `max(session_date)` de las sesiones activas de la programación.

### 5. `Course` (`courses`) — Copia de curso
- Sin cambios de columnas. Al ejecutar `CopyCourse(sourceCourseId, newName)`:
  - Nuevo `Course` con `name = newName` (distinto y único), `status = 'draft'`, conservando `description`, `objectives`, `target_role`, `issues_certificate`, `intro_video_provider`, `intro_video_id` y copia independiente de `cover_path` si existe.
  - Duplicación profunda de `units` → `lessons`, y `assessments` (`is_published = false`) → `questions` → `question_choices`.
