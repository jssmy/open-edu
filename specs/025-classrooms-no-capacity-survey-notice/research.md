# Research: Aulas sin Cupos y Banner Informativo Post-Encuesta ONG

**Feature**: `025-classrooms-no-capacity-survey-notice`  
**Date**: 2026-11-23

## 1. Gestión de Aulas sin Cupos (`Scheduling` / `Classrooms`)

- **Decision**: Eliminar `capacity` de la interfaz de gestión de aulas (`Classrooms.vue`), de los selectores de aulas en programación (`Scheduling/Index.vue`, `Scheduling/Pending.vue`), de la validación HTTP (`SaveClassroomRequest`), de los DTOs/respuestas de controladores (`ClassroomController`, `SchedulingController`) y de `ManageClassrooms`, manteniendo la columna `capacity` en base de datos como `nullable` sin exposición ni escritura para evitar migraciones destructivas sobre registros históricos.
- **Rationale**: Cumple con KISS/YAGNI y protege datos históricos existentes sin riesgo de pérdida ni rotura de seeders/factories, mientras garantiza al 100% que el módulo de gestión de aulas y la programación académica no soliciten, validen ni muestren cupos/capacidad (`FR-001`, `FR-002`, `FR-003`).
- **Alternatives considered**:
  - *Eliminar la columna `capacity` mediante migración `DROP COLUMN`*: Descartado porque requiere tocar migraciones/seeders/factories existentes innecesariamente y podría romper pruebas heredadas que usen el factory; la constitución y los supuestos del spec priorizan ignorar valores históricos sin exponerlos.

## 2. Banner de Alerta Antes y Después de la Encuesta ONG (`Volunteering`)

- **Decision**: Reutilizar el componente `Alert.vue` (`resources/js/design-system/Alert.vue`) con `variant="info"` en dos puntos:
  1. En `Teacher/Volunteering/SurveyForm.vue` (encima del formulario cuando existen preguntas activas) para informar antes de enviar.
  2. En `Teacher/Volunteering/Index.vue` tras la redirección exitosa desde `TeacherVolunteeringController::submit`, activado mediante una clave flash dedicada en sesión (p. ej. `survey_notice` compartida en `HandleInertiaRequests::share` dentro de `flash`) para que aparezca inmediatamente tras el envío y no reaparezca en recargas posteriores.
- **Rationale**: Reutiliza el sistema de diseño existente (`Alert.vue`, principio VI de la Constitución) y el mecanismo nativo de flash de Inertia/Laravel sin almacenar estado adicional en base de datos.
- **Alternatives considered**:
  - *Usar solo `Toast` (`flash.success`)*: Descartado porque el requerimiento pide explícitamente un **banner de alerta** visible, no solo un toast transitorio, y el toast actual desaparece o no tiene la jerarquía visual de un banner `Alert`.
  - *Pasar un query parameter en la URL de redirección*: Menos limpio que un flash de sesión porque permanecería en la URL si el usuario recarga la página.

## 3. Anonimato de Respuestas de Encuesta ONG en Administración (`Volunteering`)

- **Decision**:
  1. Desvincular las respuestas individuales de la vista `Admin/Volunteering/ConstancyRequestDetail.vue` y de `GetConstancyRequestDetail` (`findConstancyRequestDetail`), de modo que al aprobar o rechazar una solicitud el Administrador vea únicamente los datos del docente, del curso programado y el estado/acciones de la solicitud (sin ver qué respondió ese docente en la encuesta).
  2. Proveer un listado/resumen anónimo de envíos y respuestas de la encuesta ONG para el Administrador (por ejemplo, una vista dedicada `/admin/volunteering/responses` accesible desde el módulo de encuestas de administración) que consulte las copias históricas de `volunteer_survey_answers` agrupadas por envío sin seleccionar ni exponer `teacher_id`, nombre, correo ni `constancy_request_id`.
- **Rationale**: Garantiza que la promesa del banner ("la encuesta es anónima y no influye en la emisión del certificado/constancia") sea real en la experiencia del Administrador (`FR-006`), manteniendo intacta la trazabilidad mínima necesaria para verificar si un docente completó la encuesta antes de generar su solicitud.
- **Alternatives considered**:
  - *Eliminar por completo la relación `teacher_id` de `volunteer_survey_submissions`*: Podría impedir consultar si el docente ya respondió o complicar la auditoría técnica mínima; ocultar y no consultar jamás identidad del docente en las vistas y endpoints administrativos de respuestas cumple el requisito sin romper la integridad referencial existente.
