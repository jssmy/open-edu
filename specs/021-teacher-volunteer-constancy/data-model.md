# Data Model: Constancia de Voluntariado Docente y Encuesta ONG

**Feature**: `021-teacher-volunteer-constancy` | **Date**: 2026-11-22

## Entidades y Tablas

### 1. `volunteer_survey_questions`
Catálogo administrable de preguntas de experiencia sobre la ONG.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | bigint PK | auto-increment | Identificador |
| `prompt` | text | not null | Enunciado de la pregunta |
| `type` | string(32) | not null | `text`, `rating`, `single_choice`, `multiple_choice` |
| `options` | json | nullable | Opciones para `single_choice` / `multiple_choice` (array de strings) |
| `is_required` | boolean | not null, default `true` | Si es obligatoria al responder |
| `is_active` | boolean | not null, default `true` | Si se incluye en nuevas encuestas |
| `sort_order` | unsignedInteger | not null, default `0` | Orden de visualización |
| `created_at` / `updated_at` | timestamps | | Auditoría temporal |

### 2. `volunteer_survey_submissions`
Registro de un envío completo de encuesta por parte de un docente para un curso programado finalizado.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | bigint PK | auto-increment | Identificador |
| `teacher_id` | bigint FK | -> `users.id`, cascadeOnDelete | Docente que responde |
| `course_offering_id` | bigint FK | -> `course_offerings.id`, cascadeOnDelete | Curso programado finalizado |
| `submitted_at` | timestamp | not null | Fecha/hora de envío |
| `created_at` / `updated_at` | timestamps | | |

### 3. `volunteer_survey_answers`
Respuesta individual con **copia inmutable (snapshot)** de la pregunta tal como existía al responder.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | bigint PK | auto-increment | Identificador |
| `submission_id` | bigint FK | -> `volunteer_survey_submissions.id`, cascadeOnDelete | Envío padre |
| `survey_question_id` | bigint FK | -> `volunteer_survey_questions.id`, nullable, nullOnDelete | Referencia opcional a la pregunta original |
| `question_prompt` | text | not null | Copia inmutable del enunciado |
| `question_type` | string(32) | not null | Copia inmutable del tipo |
| `question_options` | json | nullable | Copia inmutable de opciones |
| `question_is_required` | boolean | not null | Copia inmutable de obligatoriedad |
| `answer_value` | json | not null | Valor respondido (string, int 1-5, string o array de strings) |
| `created_at` / `updated_at` | timestamps | | |

### 4. `volunteer_constancy_requests`
Solicitud de constancia de voluntariado generada automáticamente al enviar la encuesta.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | bigint PK | auto-increment | Identificador |
| `teacher_id` | bigint FK | -> `users.id`, cascadeOnDelete | Docente solicitante |
| `course_offering_id` | bigint FK | -> `course_offerings.id`, cascadeOnDelete | Curso programado dictado |
| `submission_id` | bigint FK | -> `volunteer_survey_submissions.id`, unique | Encuesta respondida asociada |
| `status` | string(24) | not null, index | `pending`, `approved`, `rejected` |
| `reviewed_by` | bigint FK | -> `users.id`, nullable, nullOnDelete | Administrador revisor |
| `reviewed_at` | timestamp | nullable | Fecha/hora de revisión |
| `rejection_reason` | text | nullable | Motivo registrado al rechazar |
| `created_at` / `updated_at` | timestamps | | |

**Regla de Unicidad en Dominio/Aplicación**:
- Un par `(teacher_id, course_offering_id)` puede tener múltiples registros históricos si intentos previos fueron `rejected`, pero **a lo sumo una** solicitud en estado `pending` o `approved`.

### 5. `volunteer_constancies`
Constancia oficial emitida tras aprobación administrativa.

| Campo | Tipo | Restricciones | Descripción |
|---|---|---|---|
| `id` | bigint PK | auto-increment | Identificador |
| `request_id` | bigint FK | -> `volunteer_constancy_requests.id`, unique | Solicitud aprobada |
| `teacher_id` | bigint FK | -> `users.id`, cascadeOnDelete | Docente beneficiario |
| `course_offering_id` | bigint FK | -> `course_offerings.id`, cascadeOnDelete | Curso programado dictado |
| `code` | string(64) | unique, not null | Código único de verificación (ej. `VOL-YYYY-XXXXXX`) |
| `file_url` | string(255) | not null | Ruta de referencia `/storage/volunteer-constancies/{code}.pdf` |
| `issued_at` | timestamp | not null | Fecha de emisión |
| `created_at` / `updated_at` | timestamps | | |

## Transiciones de Estado (`VolunteerConstancyRequest`)

```mermaid
stateDiagram-v2
    [*] --> pending : Docente envía encuesta ONG
    pending --> approved : Admin aprueba (emite PDF VolunteerConstancy)
    pending --> rejected : Admin rechaza (registra rejection_reason)
    rejected --> pending : Docente completa nueva encuesta (nueva solicitud)
    approved --> [*]
```

## Reglas de Validación Clave

1. `SaveSurveyQuestion`:
   - `prompt`: obligatorio, mínimo 5 caracteres.
   - `type`: uno de `text`, `rating`, `single_choice`, `multiple_choice`.
   - `options`: obligatorio y con al menos 2 elementos no vacíos cuando `type` es `single_choice` o `multiple_choice`; nulo en otros tipos.
2. `SubmitVolunteerSurvey`:
   - El `course_offering` debe pertenecer al docente autenticado (`teacher_id === auth->id`) y tener estado efectivo `finished`.
   - Deben existir preguntas activas en `volunteer_survey_questions`.
   - No debe existir ninguna solicitud `pending` o `approved` para `(teacher_id, course_offering_id)`.
   - Todas las preguntas activas con `is_required = true` deben tener respuesta válida según su `type`.
3. `ApproveConstancyRequest` / `RejectConstancyRequest`:
   - La solicitud debe estar en estado `pending`.
   - En rechazo, `rejection_reason` es obligatorio (mínimo 5 caracteres).
