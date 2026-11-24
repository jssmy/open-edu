# UI & Endpoint Contract: Student Self-Enrollment Alerts

## Endpoint existente

`POST /my/classes/{offering}/enroll` (`my.classes.enroll`)

- **Éxito (`302 Redirect -> /my/classes`)**:
  - Flash `success`: `"Te has inscrito en el curso y actualizado tu horario."`
  - Callback frontend `onSuccess`: invoca `notifySuccess('Te has inscrito en el curso y actualizado tu horario.', 'Inscripción exitosa')`.
- **Error de validación / negocio (`302 Redirect back` con Inertia errors)**:
  - Claves posibles: `errors.course_offering_id`, `errors.course`, `errors.general`.
  - Callback frontend `onError(errors)`:
    - Extrae `errors.course_offering_id ?? errors.course ?? errors.general ?? 'No se pudo completar la inscripción. Inténtalo nuevamente.'`.
    - Invoca `notifyError(message, 'Inscripción fallida')`.
- **Finalización (`onFinish`)**:
  - Restablece `busyOfferingId.value = null` en todos los casos (éxito, error de validación o error de red).

## Endpoint secundario (`/courses/{course}/enroll`)

`POST /courses/{course}/enroll` (`courses.self-enroll`)

- **Callback frontend `onError(errors)`** en `Courses/Index.vue`:
  - Extrae `errors.course_id ?? errors.course ?? errors.general ?? 'No se pudo completar la inscripción. Inténtalo nuevamente.'`.
  - Invoca `notifyError(message, 'Inscripción fallida')`.
- **Callback frontend `onSuccess`**:
  - Invoca `notifySuccess('Te has inscrito en el curso.', 'Inscripción exitosa')`.
