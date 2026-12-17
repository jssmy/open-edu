# Data Model: Finalización Voluntaria Temprana de Exámenes

**Feature**: `032-early-exam-finalization` | **Date**: 2026-11-26

## Nuevas Entidades

### `AssessmentFinalization` (`assessment_finalizations`)

Registra la decisión voluntaria de un participante de dar por finalizado un examen antes de agotar todos sus intentos permitidos.

| Campo | Tipo | Restricciones | Descripción |
|-------|------|---------------|-------------|
| `id` | `bigint` (PK) | Auto-incremental | Identificador único |
| `assessment_id` | `bigint` (FK) | Requerido, `cascadeOnDelete` -> `assessments.id` | Evaluación finalizada |
| `student_id` | `bigint` (FK) | Nullable, `cascadeOnDelete` -> `students.id` | Participante estudiante |
| `user_id` | `bigint` (FK) | Nullable, `cascadeOnDelete` -> `users.id` | Participante docente matriculado |
| `finalized_at` | `timestamp` | Requerido | Fecha y hora de confirmación |
| `created_at` | `timestamp` | Nullable | Auditoría Laravel |
| `updated_at` | `timestamp` | Nullable | Auditoría Laravel |

**Índices y unicidad**:
- `unique(['assessment_id', 'student_id'])` (PostgreSQL permite múltiples `NULL` en `student_id`)
- `unique(['assessment_id', 'user_id'])` (PostgreSQL permite múltiples `NULL` en `user_id`)

**Reglas de validación**:
- Exactamente uno de `student_id` o `user_id` debe estar presente para identificar al participante.
- Solo puede crearse si el participante tiene `>= 1` intento con `status = 'submitted'` para ese `assessment_id` y `0` intentos con `status = 'in_progress'`.
- Operación idempotente: si ya existe el registro para ese participante y evaluación, se retorna sin duplicar.

---

## Entidades Existentes Relacionadas

### `Assessment` (`assessments`)
- Campos clave: `id`, `course_id`, `max_attempts`, `passing_score`, `total_score`, `is_published`.
- Relación nueva: `finalizations(): HasMany<AssessmentFinalization>`.

### `Attempt` (`attempts`)
- Campos clave: `id`, `assessment_id`, `student_id`, `user_id`, `attempt_number`, `score`, `passed`, `status` (`in_progress` | `submitted`), `started_at`, `submitted_at`.
- Sin cambios de esquema requeridos.

---

## Transiciones de Estado del Participante en una Evaluación

```text
[Sin intentos]
   │ (inicia intento 1)
   ▼
[En curso (in_progress)]
   │ (envía intento)
   ▼
[Con intento enviado, intentos disponibles]  ──(inicia siguiente intento)──► [En curso]
   │                                                                             │
   ├──(pulsa "Finalizar examen" y confirma)──► [Finalizado voluntariamente]      │
   │                                                                             │
   └──(si submitted_count >= max_attempts)───────────────────────────────────────┴──► [Finalizado por límite de intentos]
```

**Invariantes**:
- En cualquier estado `[Finalizado *]`, `AssessmentPolicy::take()` retorna `false` y `canTake` es `false`.
- En cualquier estado `[Finalizado *]`, la evaluación es elegible para `hasPassedAllPublishedAssessments` si su **último intento `submitted`** está aprobado (`passed = true`).
