# Contracts: Assessment Lifecycle & Deletion

## Endpoints existentes actualizados

### `PUT /assessments/{assessment}` (`assessments.update`)
- Si `assessment.is_published === true`: rechaza con error de validación (`assessment`: `"No se puede editar una evaluación que ya fue publicada."`).

### `DELETE /assessments/{assessment}` (`assessments.destroy`)
- Autorización: `Gate::authorize('manageAssessment', $assessment->course)`.
- Comportamiento: elimina `attempts` asociados (y sus `attempt_answers`), `questions`/`choices` y `assessment`, y redirige a `courses.show` con flash `success`: `"Evaluación eliminada."`.

## Flujo UI

- **Confirmación de eliminación** (`Courses/Show.vue` y `Assessments/Edit.vue`):
  - `requestAlertDialog({ variant: 'danger', title: 'Eliminar evaluación', message: '¿Deseas eliminar la evaluación «...»? Esta acción es irreversible y eliminará también todos los intentos y resultados registrados por los participantes.', confirmLabel: 'Sí, eliminar', cancelLabel: 'Cancelar' })`
  - Solo si confirma, ejecuta `router.delete(\`/assessments/${id}\`, { onSuccess: () => notifySuccess('Evaluación eliminada.'), onError: ... })`.
