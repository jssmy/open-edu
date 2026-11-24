# Contracts: Aulas sin Cupos y Banner Informativo Post-Encuesta ONG

**Feature**: `025-classrooms-no-capacity-survey-notice`  
**Date**: 2026-11-23

## 1. Gestión de Aulas (`/scheduling/classrooms`)

- **`GET /scheduling/classrooms`** (`ClassroomController@index`):
  - Props Inertia `classrooms.data[]`: `{ id: number, name: string, is_active: boolean }` (sin `capacity`).
- **`POST /scheduling/classrooms`** y **`PUT /scheduling/classrooms/{classroom}`** (`SaveClassroomRequest`):
  - Payload aceptado: `{ name: string, is_active?: boolean }`.
  - No valida ni requiere `capacity`.
- **`GET /scheduling`** y **`GET /scheduling/pending`** (`SchedulingController`):
  - Props `classrooms[]`: `{ id: number, name: string }` (sin `capacity`).

## 2. Encuesta ONG y Solicitud de Constancia (`/teacher/volunteering`)

- **`GET /teacher/volunteering/offerings/{courseOffering}/survey`** (`Teacher/Volunteering/SurveyForm.vue`):
  - Cuando `questions.length > 0`, muestra `<Alert variant="info">` antes del formulario con el aviso de anonimato y no influencia en la emisión del certificado/constancia.
- **`POST /teacher/volunteering/offerings/{courseOffering}/survey`** (`TeacherVolunteeringController@submit`):
  - Al completarse con éxito, redirige a `teacher.volunteering.index` con `flash.success` y `flash.survey_notice` (booleano `true` compartido en `HandleInertiaRequests`).
- **`GET /teacher/volunteering`** (`Teacher/Volunteering/Index.vue`):
  - Cuando `page.props.flash.survey_notice` es `true`, renderiza `<Alert variant="info">` destacado en la parte superior indicando que la encuesta es anónima y no influye en la emisión del certificado/constancia.

## 3. Administración de Solicitudes y Respuestas Anónimas (`/admin/volunteering`)

- **`GET /admin/volunteering/requests/{constancyRequest}`** (`AdminConstancyRequestController@show`):
  - `requestDetail` NO incluye `answers`.
  - `ConstancyRequestDetail.vue` muestra los datos del docente, curso y acciones de aprobación/rechazo, junto con un aviso informativo indicando que las respuestas de la encuesta ONG son anónimas y se consultan de forma desvinculada.
- **`GET /admin/volunteering/responses`** (`AdminSurveyResponseController@index` o método en `AdminSurveyQuestionController@responses`, protegido por `can:volunteering.manage`):
  - Renderiza `Admin/Volunteering/SurveyResponses` con listado paginado de envíos anónimos (`submitted_at` y `answers[]` con snapshot de pregunta y respuesta), sin ningún dato de docente ni solicitud.
