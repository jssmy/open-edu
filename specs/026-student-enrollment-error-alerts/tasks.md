---

description: "Task list for Alertas de Inscripción Fallida en Vista de Estudiante"
---

# Tasks: Alertas de Inscripción Fallida en Vista de Estudiante

**Input**: Design documents from `/specs/026-student-enrollment-error-alerts/`
**Prerequisites**: `plan.md` (required), `spec.md` (required), `research.md`, `data-model.md`, `contracts/enrollment-alerts.md`, `quickstart.md`

**Tests**: Se incluyen pruebas en Vitest (`resources/js/__tests__/StudentClasses.test.ts`) y verificación de pruebas Feature en Pest (`tests/Feature/Scheduling/StudentSelfEnrollmentTest.php`) conforme a la Constitución VII.

**Organization**: Tareas agrupadas por historia de usuario (US1, US2, US3) para permitir implementación y verificación independiente.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Puede ejecutarse en paralelo (archivos distintos, sin dependencias pendientes)
- **[Story]**: Historia de usuario asociada (`[US1]`, `[US2]`, `[US3]`)
- Incluye rutas exactas de archivo en cada descripción

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Verificación inicial del entorno de pruebas y estado base de los archivos involucrados

- [x] T001 Verificar que las pruebas actuales pasen antes de modificar código ejecutando `npx vitest run resources/js/__tests__/StudentClasses.test.ts` y `php artisan test --compact tests/Feature/Scheduling/StudentSelfEnrollmentTest.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Confirmar infraestructura de alertas modales compartida (`useAlertDialog.ts` y `AlertDialogHost.vue`)

- [x] T002 Verificar importación y disponibilidad de `notifyError` y `notifySuccess` desde `resources/js/composables/useAlertDialog.ts` en `resources/js/pages/Student/MyClasses.vue` y `resources/js/pages/Courses/Index.vue`

**Checkpoint**: Infraestructura modal verificada; las historias de usuario pueden implementarse.

---

## Phase 3: User Story 1 - Alerta modal ante cruce de horarios al inscribirse (Priority: P1) 🎯 MVP

**Goal**: Garantizar que cuando un estudiante intente inscribirse en un grupo con cruce de horarios, se muestre de inmediato una alerta modal de error (`notifyError`) con el detalle de fecha, rango horario y curso en conflicto, y se libere el botón de inscripción.

**Independent Test**: En `resources/js/__tests__/StudentClasses.test.ts`, simular el clic en `enroll-offering-50` y disparar `onError({ course_offering_id: 'Cruce de horario el 2026-12-01 (09:00–11:00) con el curso «Matemática» (Sesión 1).' })`, verificando que se invoque `notifyError` con ese mensaje y título `'Inscripción fallida'`, y que `busyOfferingId` se restablezca.

### Tests for User Story 1

- [x] T003 [P] [US1] Agregar prueba en `resources/js/__tests__/StudentClasses.test.ts` verificando que `enrollInOffering` invoca `notifyError` con el mensaje de cruce de horarios (`errors.course_offering_id`) y título `'Inscripción fallida'`, y restablece el estado de carga al finalizar

### Implementation for User Story 1

- [x] T004 [US1] Importar `notifyError` desde `@/composables/useAlertDialog` y agregar manejo de `onError` en `enrollInOffering` dentro de `resources/js/pages/Student/MyClasses.vue` para mostrar la alerta modal ante cruces de horario (`errors.course_offering_id`) manteniendo `busyOfferingId.value = null` en `onFinish`

**Checkpoint**: User Story 1 (MVP) funciona y es verificable de forma independiente.

---

## Phase 4: User Story 2 - Alerta modal para todos los demás casos de inscripción fallida (Priority: P1)

**Goal**: Cubrir mediante alerta modal todos los demás casos de rechazo (inscripción duplicada, grupo no disponible/inexistente, curso no publicado o no estudiantil, estudiante inactivo y error genérico de red/servidor), tanto en `Student/MyClasses.vue` como en `Courses/Index.vue`, y asegurar cobertura backend en Pest.

**Independent Test**: Probar en `StudentClasses.test.ts` respuestas `onError` con `course`, `general` y objeto vacío `{}` (fallback), y ejecutar `StudentSelfEnrollmentTest.php` verificando todos los rechazos de dominio del backend.

### Tests for User Story 2

- [x] T005 [P] [US2] Agregar pruebas en `resources/js/__tests__/StudentClasses.test.ts` para `onError` con `errors.course` (curso no publicado), `errors.general`, y fallback genérico cuando `errors` viene vacío (`{}`)
- [x] T006 [P] [US2] Verificar y ampliar (si falta algún caso como curso no publicado o grupo no disponible) las pruebas de rechazo de matrícula en `tests/Feature/Scheduling/StudentSelfEnrollmentTest.php`

### Implementation for User Story 2

- [x] T007 [US2] Actualizar el callback `onError` en `enrollInOffering` de `resources/js/pages/Student/MyClasses.vue` para resolver en orden `errors.course_offering_id ?? errors.course ?? errors.general ?? 'No se pudo completar la inscripción. Inténtalo nuevamente.'` y enviarlo a `notifyError(message, 'Inscripción fallida')`
- [x] T008 [P] [US2] Agregar manejo `onError` con `notifyError(errors.course_id ?? errors.course ?? errors.general ?? 'No se pudo completar la inscripción. Inténtalo nuevamente.', 'Inscripción fallida')` en `selfEnroll` de `resources/js/pages/Courses/Index.vue`

**Checkpoint**: Todos los casos de inscripción fallida muestran alerta modal clara y consistente.

---

## Phase 5: User Story 3 - Confirmación modal clara cuando la inscripción es exitosa (Priority: P2)

**Goal**: Mostrar una confirmación modal de éxito (`notifySuccess`) cuando la inscripción del estudiante se complete correctamente sin cruces ni errores.

**Independent Test**: Simular `onSuccess` en `enrollInOffering` dentro de `resources/js/__tests__/StudentClasses.test.ts` y verificar que se invoca `notifySuccess`.

### Tests for User Story 3

- [x] T009 [P] [US3] Agregar prueba en `resources/js/__tests__/StudentClasses.test.ts` verificando que `enrollInOffering` invoca `notifySuccess` con título `'Inscripción exitosa'` cuando `onSuccess` se ejecuta

### Implementation for User Story 3

- [x] T010 [US3] Importar `notifySuccess` desde `@/composables/useAlertDialog` y agregar `onSuccess` en `enrollInOffering` de `resources/js/pages/Student/MyClasses.vue` (y `selfEnroll` de `resources/js/pages/Courses/Index.vue`) invocando `notifySuccess('Te has inscrito en el curso y actualizado tu horario.', 'Inscripción exitosa')`

**Checkpoint**: Ciclo completo de retroalimentación modal (error y éxito) funcional.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Validación integral, formateo y actualización de documentación

- [x] T011 Ejecutar la suite de pruebas completa afectada (`npx vitest run resources/js/__tests__/StudentClasses.test.ts` y `php artisan test --compact tests/Feature/Scheduling/StudentSelfEnrollmentTest.php`)
- [x] T012 [P] Ejecutar `npm run build` o verificación de tipos TypeScript (`npx vue-tsc --noEmit` si está configurado) y `vendor/bin/pint --dirty --format agent` si se modificaron archivos PHP
- [x] T013 [P] Ejecutar validación de `specs/026-student-enrollment-error-alerts/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Phase 1 (Setup)** → **Phase 2 (Foundational)** → **Phase 3 (US1 - MVP)** → **Phase 4 (US2)** → **Phase 5 (US3)** → **Phase 6 (Polish)**.
- US1, US2 y US3 modifican `resources/js/pages/Student/MyClasses.vue` y `resources/js/__tests__/StudentClasses.test.ts`, por lo que su implementación debe ejecutarse en orden secuencial o en un único bloque limpio, mientras que `T006` (Pest) y `T008` (`Courses/Index.vue`) pueden ejecutarse en paralelo (`[P]`).

### Parallel Opportunities

- `T005`, `T006` y `T008` pueden ejecutarse en paralelo al tocar archivos distintos (`StudentClasses.test.ts`, `StudentSelfEnrollmentTest.php`, `Courses/Index.vue`).
- `T012` y `T013` pueden ejecutarse en paralelo tras `T011`.

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Completar T001–T004 para resolver el caso principal de cruce de horarios con alerta modal.
2. Validar con `npx vitest run resources/js/__tests__/StudentClasses.test.ts`.

### Incremental Delivery

1. Agregar cobertura de todos los demás casos de rechazo (US2: T005–T008).
2. Agregar confirmación modal de éxito (US3: T009–T010).
3. Ejecutar validación final (T011–T013).
