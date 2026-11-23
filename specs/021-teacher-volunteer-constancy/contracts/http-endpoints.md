# Interface Contracts: Constancia de Voluntariado Docente

**Feature**: `021-teacher-volunteer-constancy` | **Date**: 2026-11-22

Todas las rutas requieren sesión autenticada (`auth`, `verified`, usuario activo) y autorización verificada en backend mediante middleware/Policies.

## 1. Administración de Encuestas ONG (Admin — permiso `volunteering.manage`)

| Método | Ruta | Nombre | Propósito |
|---|---|---|---|
| `GET` | `/admin/volunteering/questions` | `admin.volunteering.questions.index` | Renderiza `Admin/Volunteering/SurveyQuestions` con el listado ordenado de preguntas. |
| `POST` | `/admin/volunteering/questions` | `admin.volunteering.questions.store` | Crea una nueva pregunta (`prompt`, `type`, `options[]`, `is_required`, `is_active`). |
| `PUT` | `/admin/volunteering/questions/{question}` | `admin.volunteering.questions.update` | Actualiza una pregunta existente (solo afecta futuros envíos). |
| `PATCH` | `/admin/volunteering/questions/reorder` | `admin.volunteering.questions.reorder` | Recibe `{ ordered_ids: int[] }` y persiste el nuevo `sort_order`. |
| `PATCH` | `/admin/volunteering/questions/{question}/toggle` | `admin.volunteering.questions.toggle` | Activa o desactiva `is_active`. |
| `DELETE` | `/admin/volunteering/questions/{question}` | `admin.volunteering.questions.destroy` | Elimina la pregunta maestra (preserva snapshots históricos vía `nullOnDelete`). |

## 2. Administración de Solicitudes de Constancia (Admin — permiso `volunteering.manage`)

| Método | Ruta | Nombre | Propósito |
|---|---|---|---|
| `GET` | `/admin/volunteering/requests` | `admin.volunteering.requests.index` | Renderiza `Admin/Volunteering/ConstancyRequests` paginado (15/pág) con filtros `?q=&status=&page=`. |
| `GET` | `/admin/volunteering/requests/{constancyRequest}` | `admin.volunteering.requests.show` | Renderiza `Admin/Volunteering/ConstancyRequestDetail` con datos del docente, curso programado, snapshots de respuestas y constancia si fue aprobada. |
| `POST` | `/admin/volunteering/requests/{constancyRequest}/approve` | `admin.volunteering.requests.approve` | Aprueba la solicitud en transacción, genera el PDF y crea `VolunteerConstancy`. |
| `POST` | `/admin/volunteering/requests/{constancyRequest}/reject` | `admin.volunteering.requests.reject` | Rechaza la solicitud con `{ rejection_reason: string }`. |

## 3. Portal Docente de Constancias y Encuesta (Docente — permiso `volunteering.request`)

| Método | Ruta | Nombre | Propósito |
|---|---|---|---|
| `GET` | `/teacher/volunteering` | `teacher.volunteering.index` | Renderiza `Teacher/Volunteering/Index` con sus cursos programados finalizados, estado de solicitud más reciente y enlace de descarga o encuesta. |
| `GET` | `/teacher/volunteering/offerings/{courseOffering}/survey` | `teacher.volunteering.survey` | Renderiza `Teacher/Volunteering/SurveyForm` con las preguntas activas si el curso programado está `finished` y es elegible. |
| `POST` | `/teacher/volunteering/offerings/{courseOffering}/survey` | `teacher.volunteering.submit` | Valida respuestas, guarda `SurveySubmission` + snapshots en `SurveyAnswer` y crea `VolunteerConstancyRequest` (`pending`) en transacción. |
| `GET` | `/volunteering/constancies/{constancy}/download` | `volunteering.constancies.download` | Descarga segura del PDF (autorizada únicamente al docente propietario o usuario con `volunteering.manage`). |
