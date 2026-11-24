# Research: Alertas de Inscripción Fallida en Vista de Estudiante

## 1. Mecanismo actual de errores en matrícula de estudiante

- **Decision**: Reutilizar `notifyError` y `notifySuccess` de `resources/js/composables/useAlertDialog.ts` dentro de los callbacks `onError` y `onSuccess` de `router.post` en `Student/MyClasses.vue` (y `Courses/Index.vue`).
- **Rationale**:
  - `StudentClassController::enroll` invoca `SelfEnrollStudentInOffering`, que delega en `EloquentEnrollmentRepository::enrollInOffering`.
  - Todos los rechazos de negocio lanzan `DomainException` con la clave `'course_offering_id'` o `'course'`, que el manejador de excepciones convierte en errores de validación de Inertia (`page.props.errors` y argumento `errors` de `onError`).
  - Actualmente `Student/MyClasses.vue` solo renderiza un `<Alert v-if="enrollmentError" variant="danger">` al inicio de la página, pero `enrollInOffering` no tiene callback `onError` ni `onSuccess`, incumpliendo `REQ-018` cuando el usuario hace scroll hasta "Cursos disponibles para inscribirte".
  - Se conserva el `<Alert data-testid="self-enroll-error">` si ya existe o se complementa con `notifyError` para mantener compatibilidad con lectores/tests mientras la alerta modal garantiza visibilidad inmediata.
- **Alternatives considered**:
  - Usar un watcher global sobre `page.props.errors` en `AppLayout.vue`: rechazado porque `REQ-018` establece disparos explícitos desde los callbacks `onSuccess` / `onError` de cada acción para mantener control del flujo y título contextual (`'Inscripción fallida'`).

## 2. Catálogo completo de casos de rechazo en backend

Revisando `SelfEnrollStudentInOffering.php`, `EloquentEnrollmentRepository.php` y `CourseController.php`:

1. **Cruce de horarios**: `"Cruce de horario el {fecha} ({inicio}–{fin}) con el curso «{curso}» ({sesión})."` (`course_offering_id`).
2. **Inscripción activa duplicada en el curso**: `"Ya cuentas con una inscripción activa en este curso."` (`course_offering_id`).
3. **Programación académica no disponible** (borrador, cerrada, cancelada o finalizada): `"La programación académica seleccionada no está disponible para matrícula."` (`course_offering_id`).
4. **Programación académica inexistente**: `"La programación académica seleccionada no existe."` (`course_offering_id`) o 404 de route model binding.
5. **Curso no publicado**: `"Solo se puede matricular en cursos publicados."` (`course`).
6. **Categoría no estudiantil**: `"Solo los cursos de categorías de estudiantes admiten matrícula académica."` (`course_offering_id`).
7. **Estudiante inactivo**: `"Solo los estudiantes activos pueden automatricularse."` (`course_offering_id`).
8. **Error genérico / de red / sesión**: cuando `errors` no contiene ninguna de las claves anteriores o falla la petición sin detalle de campo, se usa el respaldo `"No se pudo completar la inscripción. Inténtalo nuevamente."`.
