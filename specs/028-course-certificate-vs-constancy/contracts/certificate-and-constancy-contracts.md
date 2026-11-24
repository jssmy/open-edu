# Interface Contracts: Certificado Opcional de Curso y Constancia Obligatoria de Voluntariado

**Feature**: `028-course-certificate-vs-constancy` | **Date**: 2026-11-23

## 1. Creación y Edición de Cursos (`Courses`)

- **`GET /courses/create`**
  - Prop `course`: `null` (el formulario inicia `issues_certificate = false`).
- **`POST /courses`** (`SaveCourseRequest`)
  - Si `issues_certificate` no se envía, persiste `false`.
  - Si se envía `issues_certificate = true` o `false`, persiste el booleano correspondiente.
- **`GET /courses/{course}/edit`** y **`PUT /courses/{course}`** (`CoursePolicy::update`)
  - Si `course.status === 'published'`:
    - Backend responde `403 Forbidden` (vía `CoursePolicy::update` / excepción de dominio en `UpdateCourse`).
    - UI (`Courses/Show.vue`, `Courses/Index.vue`) no muestra acción de editar para cursos publicados.

## 2. Emisión de Certificado de Curso (`Progress`)

- **`POST /courses/{course}/certificate`** (`StudyController::issueCertificate`)
  - Requiere matrícula activa (`Enrollment`) como participante (estudiante o docente autoinscrito en capacitación).
  - Si `course.issues_certificate === false`: responde con error de dominio/validación (`422` o redirect con error) indicando que el curso no emite certificado.
  - Si `course.issues_certificate === true` y el participante completó 100% de lecciones activas y aprobó evaluaciones publicadas: genera y retorna el PDF de **Certificado** (`certificates`).

## 3. Encuesta ONG y Constancia de Voluntariado (`Volunteering`)

- **`GET /my/volunteering/constancies`** (`TeacherVolunteeringController::index`)
  - Lista los `CourseOffering` asignados al docente donde haya completado el **100% de las lecciones activas** del curso (`total_active_lessons > 0 && completed_offering_lessons >= total_active_lessons`), **sin filtrar** por `course.issues_certificate` ni exigir que `ends_on` haya vencido.
  - Incluye `completed_lessons`, `total_lessons`, `completion_percentage` y `latest_request` (con estado y descarga si fue aprobada).
- **`GET /my/volunteering/offerings/{courseOffering}/survey`** y **`POST /my/volunteering/offerings/{courseOffering}/survey`**
  - Habilitado cuando el docente está asignado al `courseOffering`, completó el 100% de las lecciones activas del taller y no tiene solicitud `pending` o `approved`.
  - Si faltan lecciones/unidades por completar: bloquea el envío con mensaje claro (`DomainException` -> `422` / redirect con error).
  - Funciona **sin excepciones** tanto si `course.issues_certificate === true` como si `course.issues_certificate === false`.
- **`POST /admin/volunteering/constancy-requests/{constancyRequest}/approve`** (`AdminConstancyRequestController::approve`)
  - Aprueba la solicitud y emite el PDF de **Constancia de Voluntariado** (`volunteer_constancies`), completamente diferenciado del Certificado de Curso.
