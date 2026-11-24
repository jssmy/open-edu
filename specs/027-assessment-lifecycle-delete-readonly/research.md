# Research: Ciclo de Vida, Eliminación con Riesgo y Solo Lectura de Evaluaciones Publicadas

## 1. Estado actual de `Assessments` en backend

- **Decision**: Actualizar `EloquentAssessmentRepository::update()` para rechazar modificaciones cuando `$assessment->is_published === true`, y actualizar `EloquentAssessmentRepository::delete()` para eliminar en transacción los intentos (`attempts` y `attempt_answers` por cascada) junto con la evaluación.
- **Rationale**:
  - Actualmente `EloquentAssessmentRepository::update()` solo bloquea edición si existen intentos (`$assessment->attempts()->exists()`), permitiendo editar una evaluación publicada sin intentos y regresándola a `is_published = false`.
  - Actualmente `EloquentAssessmentRepository::delete()` lanza `DomainException` si existen intentos, impidiendo eliminar exámenes que ya fueron rendidos.
  - La migración `2026_11_03_162325_create_assessment_attempts_tables.php` ya define `cascadeOnDelete()` en `attempts.assessment_id` y `attempt_answers.attempt_id`; adicionalmente, ejecutar `$assessment->attempts()->delete()` antes de `$assessment->delete()` dentro de `DB::transaction` garantiza compatibilidad también en entornos SQLite sin `PRAGMA foreign_keys = ON`.
- **Alternatives considered**:
  - Soft deletes en `assessments`: descartado porque los intentos y resultados deben eliminarse junto con el examen según el requerimiento explícito del usuario.

## 2. Modo solo lectura en `Assessments/Edit.vue`

- **Decision**: Cuando `assessment.is_published` sea `true` (o tras publicar exitosamente en la misma sesión), mostrar un `<Alert variant="info">` informativo, deshabilitar/poner `readonly` todos los `<Input>` y radios, renderizar `RichTextContent` en lugar de `RichTextEditor` para instrucciones y enunciados, y ocultar los botones de agregar/quitar preguntas/alternativas, guardar y publicar.
- **Rationale**: `RichTextEditor` instancia TipTap editable; en modo publicado `RichTextContent` ofrece lectura limpia, accesible y sin riesgo de edición accidental.
- **Alternatives considered**:
  - Crear una página `Assessments/Show.vue` separada: innecesario dado que `/assessments/{assessment}/edit` ya es la vista de gestión y el usuario espera ver los campos en solo lectura con un mensaje sobre la misma vista.
