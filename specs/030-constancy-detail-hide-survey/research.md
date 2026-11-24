# Research: Ocultar Respuestas y Sección de Encuesta en Detalle de Solicitud

**Feature**: `030-constancy-detail-hide-survey` | **Date**: 2026-11-23

- **Decision**: Eliminar por completo la tarjeta `"Encuesta de Experiencia ONG"` (incluyendo el enlace directo a `/admin/volunteering/responses`) de `resources/js/pages/Admin/Volunteering/ConstancyRequestDetail.vue`, dejando la vista centrada exclusivamente en la información de la solicitud del docente (`Docente voluntario`, `Curso dictado`, `Período programado`, `Horas dictadas calculadas`, acciones de aprobación/rechazo y descarga de constancia). Mantener `EloquentVolunteeringRepository::findConstancyRequestDetail()` sin respuestas de encuesta (`answers`).
- **Rationale**: El usuario señaló que en `/admin/volunteering/requests/{id}` no debe existir ninguna sección ni vínculo a las encuestas realizadas, ya que las encuestas y su descarga CSV viven en una sección independiente (`/admin/volunteering/responses`) para preservar el anonimato.
- **Alternatives considered**: Dejar el enlace hacia `/admin/volunteering/responses` dentro de la tarjeta. Rechazado porque el usuario solicitó explícitamente que en esa vista no aparezca la sección de encuestas.
