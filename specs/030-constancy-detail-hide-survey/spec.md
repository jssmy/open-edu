# Feature Specification: Ocultar Respuestas de Encuesta en el Detalle de Solicitud de Constancia

**Feature Branch**: `030-constancy-detail-hide-survey`  
**Created**: 2026-11-23  
**Status**: Draft  
**Input**: User description: "en http://localhost:8000/admin/volunteering/requests/2 no puede ver las encuestas realizadas, para ver las encuenstas esta en otra seccion y ademas puede descargar un reporte de ellas, la ide no es vincular directamente al docente con las encuestas ya que esto es anonimo"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Detalle de Solicitud de Constancia sin Exposición de Respuestas de Encuesta (Priority: P1)

Cuando el Administrador revisa una solicitud específica de constancia de voluntariado en `/admin/volunteering/requests/{id}`, únicamente visualiza los datos necesarios para aprobar o rechazar la constancia (datos del docente, curso/taller dictado, período, horas dictadas calculadas, estado de la solicitud y acciones de aprobación/rechazo o descarga de PDF). No se muestran las respuestas de la encuesta ni ningún contenido de encuesta vinculado a esa solicitud, garantizando que el Administrador no pueda asociar al docente con sus respuestas anónimas. Para consultar o exportar las encuestas, el Administrador utiliza la sección separada de respuestas anónimas.

**Why this priority**: Protege estrictamente el anonimato de las encuestas ONG al impedir que el Administrador deduzca o vincule qué respondió un docente específico al revisar su solicitud nominal de constancia.

**Independent Test**: Ingresar como Administrador a `/admin/volunteering/requests/{id}` y verificar que no se renderizan preguntas ni respuestas de encuesta (ni se envían en los datos de esa vista), mientras que la sección separada `/admin/volunteering/responses` sigue mostrando todas las encuestas de forma anónima y permitiendo su exportación CSV.

**Acceptance Scenarios**:

1. **Given** un Administrador visualizando `/admin/volunteering/requests/{id}`, **When** carga la página de detalle de la solicitud, **Then** el sistema muestra los datos del docente, taller, período, horas dictadas y acciones de aprobación/rechazo, y **no** muestra preguntas ni respuestas de la encuesta realizada.
2. **Given** la respuesta de datos del servidor para `/admin/volunteering/requests/{id}`, **When** se inspeccionan los datos entregados a la vista, **Then** no incluye las respuestas individuales de la encuesta del docente.
3. **Given** el Administrador deseando revisar o descargar las encuestas realizadas, **When** accede a la sección separada de respuestas anónimas (`/admin/volunteering/responses`), **Then** puede visualizar las encuestas de forma anónima y descargar el reporte CSV sin vinculación al docente.

---

### Edge Cases

- ¿Qué ocurre si el Administrador aprueba o rechaza una solicitud sin ver la encuesta en el detalle? El flujo de aprobación/rechazo funciona normalmente, pues el requisito de haber completado la encuesta ya fue validado al momento de generar la solicitud.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: La vista de detalle de solicitud de constancia (`/admin/volunteering/requests/{id}`) MUST NOT mostrar las preguntas ni respuestas de la encuesta realizada por el docente.
- **FR-002**: El servidor MUST NOT incluir respuestas de encuesta en los datos entregados a la vista `/admin/volunteering/requests/{id}`, impidiendo cualquier vinculación directa entre docente y encuesta.
- **FR-003**: La consulta y exportación CSV de las respuestas de encuesta ONG MUST permanecer exclusivamente en la sección anónima separada (`/admin/volunteering/responses` y `/admin/volunteering/responses/export`).

### Key Entities *(include if feature involves data)*

- **Solicitud de Constancia (`VolunteerConstancyRequest`)**: Vista administrativa nominal sin exposición de `SurveyAnswer`s.
- **Respuestas Anónimas (`SurveySubmission`)**: Consultadas y exportadas únicamente en la sección anónima independiente.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de las vistas de detalle `/admin/volunteering/requests/{id}` omiten por completo preguntas y respuestas de encuesta, manteniendo el 100% de anonimato del docente.
- **SC-002**: El 100% de las consultas y exportaciones CSV de encuestas se realizan desde la sección independiente (`/admin/volunteering/responses`).

## Assumptions

- La validación de que el docente respondió la encuesta antes de crear la solicitud sigue ejecutándose en el envío de encuesta (`SubmitVolunteerSurvey`).
- En el detalle de la solicitud se puede mostrar una breve nota informativa o enlace a la sección de respuestas anónimas sin revelar ningún dato de respuesta.
