# Research: Finalización Voluntaria Temprana de Exámenes

**Feature**: `032-early-exam-finalization` | **Date**: 2026-11-26

## Decisiones Técnicas

### 1. Persistencia de la finalización temprana
- **Decision**: Crear una tabla dedicada `assessment_finalizations` con `assessment_id`, `student_id` (nullable), `user_id` (nullable), `finalized_at` y timestamps, con índices únicos parciales/compuestos por `(assessment_id, student_id)` y `(assessment_id, user_id)` y `cascadeOnDelete` sobre `assessment_id`.
- **Rationale**:
  - Separa limpiamente la decisión de cierre de la evaluación respecto a cada intento individual en `attempts`.
  - Soporta de forma uniforme a estudiantes (`student_id`) y docentes matriculados (`user_id`), replicando exactamente el patrón actual de `attempts` y `AssessmentPolicy`.
  - Al eliminar un examen (`REQ-027` / `027-assessment-lifecycle-delete-readonly`), `cascadeOnDelete` borra automáticamente las finalizaciones asociadas sin dejar registros huérfanos.
  - Garantiza idempotencia mediante `firstOrCreate` / inserción única.
- **Alternatives considered**:
  - *Agregar una columna booleana `is_finalized` en `attempts`*: Descartado porque un participante puede tener varios intentos y obligaría a sincronizar filas o consultar siempre el último intento, mezclando el ciclo de vida del intento con el ciclo de vida de la evaluación del participante.

### 2. Definición unificada de "Examen Finalizado" para un participante
- **Decision**: Un examen se considera **finalizado** para un participante si se cumple cualquiera de las dos condiciones:
  1. Existe un registro en `assessment_finalizations` para ese `(assessment_id, participante)`, **o**
  2. La cantidad de intentos en estado `submitted` del participante es mayor o igual a `assessments.max_attempts`.
- **Rationale**:
  - Cumple automáticamente `FR-005`: si `max_attempts === 1` o el participante agota todos sus intentos, el examen queda finalizado sin requerir acción manual ni migración de datos históricos.
  - Simplifica la verificación en `AssessmentPolicy::take`, `AssessmentController`, `StudyController` y `EloquentProgressRepository`.
- **Alternatives considered**:
  - *Insertar automáticamente en `assessment_finalizations` al enviar el último intento*: Válido como refuerzo, pero depender únicamente de esa tabla rompería exámenes existentes ya completados antes del despliegue. Combinar `exists(assessment_finalizations) || submitted_count >= max_attempts` es retrocompatible y seguro.

### 3. Regla de elegibilidad para progreso y certificados (`Progress`)
- **Decision**: En `EloquentProgressRepository::hasPassedAllPublishedAssessments`, un examen publicado se considera aprobado/concluido únicamente si:
  - El **último intento `submitted`** del participante está aprobado (`passed = true`), **y**
  - El examen está finalizado para ese participante (tiene registro en `assessment_finalizations` o `submitted_count >= max_attempts`).
- **Rationale**:
  - Responde directamente a la aclaración Q1 de la especificación: mientras el participante conserve intentos abiertos sin finalizar, el examen no se da por concluido para certificado/progreso; al finalizar en el intento 1 (o agotar intentos), se habilita de inmediato si aprobó.
- **Alternatives considered**:
  - *Contar como aprobado desde el intento 1 sin esperar finalización*: Descartado explícitamente por el usuario en `/speckit-clarify` (Q1 → A).

### 4. Reglas de autorización y validación al finalizar (`POST /assessments/{assessment}/finalize`)
- **Decision**:
  - `AssessmentPolicy::finalize(User $user, Assessment $assessment)` verifica que el usuario tenga matrícula activa en el curso, que el examen esté publicado y el curso publicado y no eliminado.
  - El caso de uso `FinalizeAssessment` valida que el participante tenga **al menos un intento en estado `submitted`** y **no tenga un intento en estado `in_progress`** sin enviar. Si ya existe finalización, retorna de forma idempotente sin error.
- **Rationale**:
  - Previene finalizar un examen sin haber enviado al menos el intento 1 o dejando un intento en curso abierto.
  - Garantiza idempotencia ante doble clic o peticiones repetidas.
- **Alternatives considered**:
  - *Permitir finalizar aunque haya un intento `in_progress` abandonado*: Descartado en los Edge Cases de la especificación; si tiene un intento en curso debe enviarlo primero o no debería estar en estado ambiguo.

### 5. Experiencia de usuario y componentes
- **Decision**:
  - Mostrar el botón **Finalizar examen** en `Assessments/Results.vue` y `Assessments/Review.vue` únicamente cuando `canFinalize` sea `true` (`hasSubmittedAttempt && !isFinalized && !hasInProgressAttempt && canTake`).
  - Al hacer clic, abrir `requestAlertDialog` (variante `warning`) explicando que la acción es definitiva y bloqueará los intentos restantes.
  - En `Study/CourseViewer.vue`, mostrar un `Badge` de estado (`Finalizado` cuando `assessment.is_finalized`) y ocultar el botón `Rendir` cuando ya finalizó, manteniendo `Ver notas`.
- **Rationale**:
  - Cumple la Constitución VI y XI (uso estricto de `requestAlertDialog`, `Badge`, `Button`, sin `confirm()` nativo) y la aclaración Q2.
- **Alternatives considered**:
  - *Incluir botón de finalizar dentro de `CourseViewer.vue`*: Descartado por Q2 → A.
