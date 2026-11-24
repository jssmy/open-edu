# Interface Contracts: `029-volunteering-hours-csv-copy-scheduling`

**Feature**: `029-volunteering-hours-csv-copy-scheduling` | **Date**: 2026-11-23

## 1. Programación Académica (`Scheduling`)
- **`POST /scheduling/schedules`** y **`PUT /scheduling/schedules/{offering}`** (`SaveScheduleRequest` / `SaveSchedule`)
  - `starts_on` y `ends_on` son opcionales en el request; el servidor los calcula obligatoriamente como `min(session_date)` y `max(session_date)` de `sessions`.
  - Requiere al menos 1 sesión válida.

## 2. Constancias de Voluntariado (`Volunteering`)
- **`POST /admin/volunteering/requests/{constancyRequest}/approve`**
  - Calcula `total_hours` desde las sesiones no canceladas del `CourseOffering`, lo guarda en `volunteer_constancies.total_hours` y lo incluye en el PDF emitido.
- **`GET /admin/volunteering/responses`**
  - Incluye `survey_version` en cada envío anónimo listado.
- **`GET /admin/volunteering/responses/export`** (`can:volunteering.manage`)
  - Responde `200 OK` con `Content-Type: text/csv; charset=UTF-8` y `Content-Disposition: attachment; filename="encuesta-ong-respuestas.csv"`.
  - Columnas: `codigo_envio,version_encuesta,fecha_envio,pregunta,respuesta`.

## 3. Copia de Cursos (`Courses`)
- **`POST /courses/{course}/copy`** (`can:courses.manage`)
  - Body: `{ name: string }` (requerido, `max:255`, distinto al curso origen y único en `courses` no eliminados).
  - Si `name` coincide con el curso origen o ya existe: `422` con error en `name`.
  - Si es válido: crea la copia en `draft` con todo su contenido y redirige a `courses.show` del nuevo curso.
