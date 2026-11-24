# Data Model: Diferenciación entre Certificado Opcional de Curso y Constancia Obligatoria de Voluntariado Docente

**Feature**: `028-course-certificate-vs-constancy` | **Date**: 2026-11-23

## Entidades Involucradas y Reglas Actualizadas

### 1. `Course` (`courses`)
- **`issues_certificate`** (`boolean`, default **`false`**):
  - Indica opcionalmente si el curso emitirá un **Certificado de Curso** a los participantes (estudiantes o docentes en capacitación) al completarlo.
  - Valor por defecto actualizado de `true` a `false` en migración, modelo `Course::$attributes`, `EloquentCourseRepository::createCourse` y formulario `Courses/Edit.vue`.
- **`status`** (`enum`: `draft`, `published`, `deactivated`):
  - **Nueva regla de inmutabilidad**: Cuando `status === 'published'`, el curso no puede ser editado (`CoursePolicy::update()` deniega edición y `EloquentCourseRepository::updateCourse()` rechaza la actualización).

### 2. `LessonProgress` (`lesson_progress`) — Seguimiento de dictado docente
- Reutiliza los registros existentes donde `course_offering_id IS NOT NULL` y `student_id IS NULL`.
- **Regla de elegibilidad del taller**:
  - `total_active_lessons`: conteo de lecciones con `is_archived = false` pertenecientes a las unidades del `course_id` de la oferta.
  - `completed_offering_lessons`: conteo de `lesson_progress` distintos para `course_offering_id` sobre esas lecciones activas.
  - El taller está completo al 100% cuando `total_active_lessons > 0` y `completed_offering_lessons >= total_active_lessons`.

### 3. `Certificate` (`certificates`)
- Emitido únicamente para `Enrollment` activo (`student_id` o `user_id` autoinscrito como participante/capacitando).
- **Precondición obligatoria**: `course.issues_certificate === true` + 100% de lecciones activas completadas + evaluaciones publicadas aprobadas (si existen).
- Nunca se emite por haber dictado un `CourseOffering` como docente instructor.

### 4. `VolunteerConstancyRequest` (`volunteer_constancy_requests`) y `VolunteerConstancy` (`volunteer_constancies`)
- Emitidas exclusivamente para docentes asignados a un `CourseOffering`.
- **Precondición obligatoria**:
  1. Docente asignado al `CourseOffering` (`course_offering_teacher`).
  2. 100% de las unidades/lecciones activas del taller completadas (`completed_offering_lessons >= total_active_lessons && total_active_lessons > 0`).
  3. Envío de la encuesta de experiencia ONG (`survey_submissions` + `survey_answers` snapshot).
  4. Aprobación del Administrador (`status = 'approved'`).
- **Independencia**: No consulta ni depende de `course.issues_certificate` (se otorga **sin excepciones** al cumplir las precondiciones).

## Diagrama de Transición de Estados

```mermaid
stateDiagram-v2
    [*] --> DraftCourse: Crear curso (issues_certificate = false)
    DraftCourse --> DraftCourse: Editar datos y opcionalmente activar issues_certificate
    DraftCourse --> PublishedCourse: Publicar curso
    PublishedCourse --> PublishedCourse: Edición bloqueada (inmutable)

    state "Participación como Alumno / Capacitando" as LearnerFlow {
        [*] --> Enrolled
        Enrolled --> CompletedCourse: 100% lecciones + evaluaciones
        CompletedCourse --> CertificateIssued: Si issues_certificate = true
        CompletedCourse --> NoCertificate: Si issues_certificate = false
    }

    state "Dictado como Docente Voluntario" as TeacherFlow {
        [*] --> TeachingOffering
        TeachingOffering --> Workshop100: 100% lecciones del taller dictadas
        Workshop100 --> SurveySubmitted: Responde encuesta ONG
        SurveySubmitted --> RequestPending: Solicitud Pendiente
        RequestPending --> ConstancyIssued: Admin aprueba (sin excepciones por issues_certificate)
        RequestPending --> RequestRejected: Admin rechaza (puede reintentar encuesta)
    }
```
