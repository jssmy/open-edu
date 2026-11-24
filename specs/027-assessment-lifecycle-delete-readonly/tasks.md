---

description: "Task list for Ciclo de Vida, Eliminación con Riesgo y Solo Lectura de Evaluaciones Publicadas"
---

# Tasks: Ciclo de Vida, Eliminación con Riesgo y Solo Lectura de Evaluaciones Publicadas

**Input**: Design documents from `/specs/027-assessment-lifecycle-delete-readonly/`
**Prerequisites**: `plan.md` (required), `spec.md` (required), `research.md`, `data-model.md`, `contracts/assessment-lifecycle.md`, `quickstart.md`

**Tests**: Se incluyen pruebas Feature en Pest (`tests/Feature/Assessments/AssessmentManagementTest.php`) y pruebas de componente en Vitest (`resources/js/__tests__/AssessmentEdit.test.ts`).

**Organization**: Tareas agrupadas por historia de usuario (`US1`, `US2`, `US3`) para implementación y verificación independiente.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias pendientes)
- **[Story]**: Historia de usuario asociada (`[US1]`, `[US2]`, `[US3]`)
- Incluye rutas exactas de archivo en cada descripción

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Verificar el estado base de pruebas de evaluaciones

- [x] T001 Ejecutar las pruebas base de evaluaciones (`php artisan test --compact tests/Feature/Assessments/AssessmentManagementTest.php tests/Feature/Assessments/ConcurrentAssessmentUpdateTest.php`) para confirmar línea base verde

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Extender `Input.vue` para soportar `readonly` sin afectar otros formularios

- [x] T002 Agregar la prop opcional `readonly?: boolean` (por defecto `false`) y atributo `:readonly="readonly"` con estilo visual de solo lectura en `resources/js/design-system/Input.vue`

**Checkpoint**: `Input.vue` soporta `readonly`; las historias pueden implementarse.

---

## Phase 3: User Story 1 - Bloqueo de edición y vista de solo lectura tras publicar un examen (Priority: P1) 🎯 MVP

**Goal**: Garantizar que una vez publicada una evaluación no pueda editarse ni en el servidor ni en la interfaz, mostrando todos sus campos en solo lectura junto con un mensaje explicativo.

**Independent Test**: Publicar un examen, verificar que `PUT /assessments/{assessment}` es rechazado con error de validación, y verificar en Vitest que `Assessments/Edit.vue` con `is_published: true` muestra el mensaje de solo lectura, campos `readonly`/inhabilitados y oculta botones de edición/guardado.

### Tests for User Story 1

- [x] T003 [P] [US1] Agregar prueba en `tests/Feature/Assessments/AssessmentManagementTest.php` verificando que un examen publicado (`is_published = true`) rechaza `PUT /assessments/{assessment}` con error en `'assessment'` y conserva sus datos y estado publicado
- [x] T004 [P] [US1] Crear `resources/js/__tests__/AssessmentEdit.test.ts` probando que cuando `assessment.is_published` es `true`, se muestra el mensaje informativo de solo lectura, los campos están `readonly`/inhabilitados y no se renderizan los botones de guardar, publicar, agregar o eliminar preguntas/alternativas

### Implementation for User Story 1

- [x] T005 [US1] Actualizar `EloquentAssessmentRepository::update()` en `app/Modules/Assessments/Infrastructure/EloquentAssessmentRepository.php` para verificar antes de actualizar que si `$assessment->is_published` es `true`, lance `DomainException('No se puede editar una evaluación que ya fue publicada.', 'assessment')`
- [x] T006 [US1] Actualizar `resources/js/pages/Assessments/Edit.vue` para calcular `isReadOnly` (`props.assessment?.is_published || publishedLocally`), mostrar un `<Alert variant="info">` cuando `isReadOnly` sea `true` explicando que el examen ya fue publicado y no puede editarse, renderizar `RichTextContent` en lugar de `RichTextEditor` para instrucciones y enunciados, aplicar `:readonly="isReadOnly"` en los `<Input>` y `:disabled="isReadOnly"` en los radios, y ocultar los controles de agregar/quitar preguntas/alternativas, guardar y publicar

**Checkpoint**: User Story 1 (MVP) funcional y verificable de forma independiente.

---

## Phase 4: User Story 2 - Eliminación de exámenes con alerta de riesgo y borrado de intentos (Priority: P1)

**Goal**: Permitir eliminar cualquier examen (borrador o publicado, tenga o no intentos registrados) desde la gestión del curso y desde la vista del examen, mostrando primero una alerta modal de peligro con el riesgo irreversible y eliminando en cascada todos los intentos realizados.

**Independent Test**: En Pest, crear un examen con intentos y respuestas registrados, enviar `DELETE /assessments/{assessment}` y verificar que se eliminan el examen, sus intentos y sus respuestas; en Vitest, probar que cancelar en `requestAlertDialog` no dispara `router.delete` y confirmar sí lo ejecuta.

### Tests for User Story 2

- [x] T007 [P] [US2] Agregar pruebas en `tests/Feature/Assessments/AssessmentManagementTest.php` verificando que `DELETE /assessments/{assessment}` elimina un examen en borrador o publicado junto con sus intentos (`attempts`) y respuestas (`attempt_answers`) en cascada, y prohíbe eliminar a usuarios no autorizados
- [x] T008 [P] [US2] Agregar pruebas en `resources/js/__tests__/AssessmentEdit.test.ts` verificando que el botón «Eliminar evaluación» invoca `requestAlertDialog` con variante `'danger'` advirtiendo el riesgo sobre los intentos, no ejecuta `router.delete` al cancelar y sí lo ejecuta al confirmar

### Implementation for User Story 2

- [x] T009 [US2] Actualizar `EloquentAssessmentRepository::delete()` en `app/Modules/Assessments/Infrastructure/EloquentAssessmentRepository.php` para eliminar los intentos asociados (`$assessment->attempts()->delete()`) y la evaluación dentro de la transacción en lugar de bloquear cuando existen intentos
- [x] T010 [US2] Agregar el botón «Eliminar evaluación» (`variant="danger"`) en `resources/js/pages/Assessments/Edit.vue` con confirmación previa vía `requestAlertDialog` advirtiendo la pérdida irreversible de la evaluación y todos sus intentos, y manejo `onError` con `notifyError`
- [x] T011 [P] [US2] Agregar `IconButton` de eliminación (`icon="delete"`, `variant="danger"`) en cada fila de evaluación de `resources/js/pages/Courses/Show.vue` (visible cuando `canManageContent`) con la misma alerta modal de riesgo vía `requestAlertDialog` y notificación `notifySuccess` / `notifyError`

**Checkpoint**: User Story 2 funcional; eliminación con alerta de riesgo y borrado en cascada completos.

---

## Phase 5: User Story 3 - Visibilidad clara del estado Borrador / Publicado en el curso (Priority: P2)

**Goal**: Mostrar claramente el estado **Borrador** o **Publicado** tanto en la cabecera de `Assessments/Edit.vue` como en las tarjetas de evaluaciones de `Courses/Show.vue` (ajustando la etiqueta de acción a consultar cuando está publicada).

**Independent Test**: Verificar en `Courses/Show.vue` y `Assessments/Edit.vue` que se muestra el badge `Borrador` o `Publicada` acorde al estado del examen.

### Implementation for User Story 3

- [x] T012 [US3] Mostrar el `<Badge>` de estado (`Borrador` / `Publicada`) en la cabecera de `resources/js/pages/Assessments/Edit.vue`
- [x] T013 [P] [US3] Ajustar el botón de acción en la lista de evaluaciones de `resources/js/pages/Courses/Show.vue` para mostrar icono `view` y etiqueta accesible `Ver evaluación ...` cuando `assessment.is_published` es `true`, manteniendo `edit` cuando es borrador

**Checkpoint**: Estados Borrador y Publicado claramente diferenciados en toda la experiencia de gestión.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Formateo, validación integral y build final

- [x] T014 Ejecutar `vendor/bin/pint --dirty --format agent` y la suite Pest completa de evaluaciones (`php artisan test --compact tests/Feature/Assessments/`)
- [x] T015 [P] Ejecutar Vitest (`npx vitest run resources/js/__tests__/AssessmentEdit.test.ts` y `npx vitest run`) y `npx vite build`

---

## Dependencies & Execution Order

- **Phase 1 (T001)** → **Phase 2 (T002)** → **Phase 3 (US1: T003–T006)** → **Phase 4 (US2: T007–T011)** → **Phase 5 (US3: T012–T013)** → **Phase 6 (T014–T015)**.
- En paralelo (`[P]`): `T003` y `T004`; `T007`, `T008` y `T011`; `T012` y `T013`; `T014` y `T015`.
