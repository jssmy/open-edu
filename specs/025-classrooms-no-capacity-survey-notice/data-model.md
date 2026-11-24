# Data Model: Aulas sin Cupos y Banner Informativo Post-Encuesta ONG

**Feature**: `025-classrooms-no-capacity-survey-notice`  
**Date**: 2026-11-23

## 1. Classroom (`classrooms`)

- **Atributos expuestos en gestión y programación**:
  - `id` (integer, PK)
  - `name` (string, max 120, único, requerido)
  - `is_active` (boolean, por defecto `true`)
- **Atributo legado no expuesto**:
  - `capacity` (nullable integer en BD): deja de solicitarse en validación (`SaveClassroomRequest`), deja de asignarse en `ManageClassrooms::save` (se mantiene `null` en nuevas aulas) y deja de proyectarse en los payloads JSON/Inertia de `ClassroomController` y `SchedulingController`.

## 2. Volunteer Constancy Request Detail (`GetConstancyRequestDetail`)

- **Proyección hacia Administración (`Admin/Volunteering/ConstancyRequestDetail`)**:
  - Conserva: `id`, `status`, `rejection_reason`, `submitted_at`, `reviewed_at`, `reviewer_name`, `teacher` (`id`, `name`, `email`), `offering` (`id`, `course_name`, `group_code`, `starts_on`, `ends_on`), `constancy` (`id`, `code`, `file_url`, `issued_at`).
  - **Elimina**: `answers` (ya no se adjuntan las respuestas de la encuesta ONG al detalle individual de la solicitud del docente).

## 3. Anonymous Survey Responses (`VolunteerSurveySubmission` / `VolunteerSurveyAnswer`)

- **Proyección anónima hacia Administración (`/admin/volunteering/responses`)**:
  - Cada envío anónimo expuesto contiene únicamente:
    - `submission_id` (o índice anónimo de respuesta, sin `teacher_id` ni `course_offering_id` identificable por docente)
    - `submitted_at` (fecha de envío)
    - `answers`: lista de snapshots históricos (`question_prompt`, `question_type`, `question_options`, `answer_value`).
  - **Prohibición**: Ningún campo de identidad (`teacher_id`, `teacher_name`, `teacher_email`, `constancy_request_id`) se proyecta en la respuesta de administración de encuestas.
