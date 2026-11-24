# Research: Diferenciación entre Certificado Opcional de Curso y Constancia Obligatoria de Voluntariado Docente

**Feature**: `028-course-certificate-vs-constancy` | **Date**: 2026-11-23

## 1. Valor por defecto de `issues_certificate` al crear un curso

- **Decision**: Cambiar el valor por defecto de `issues_certificate` a `false` (desmarcado) en la capa de base de datos, modelo (`Course`), repositorio (`EloquentCourseRepository`), controlador (`CourseController`), fábrica (`CourseFactory`) y formulario Vue (`resources/js/pages/Courses/Edit.vue`).
- **Rationale**: En la implementación previa (`018-course-categories-certificates-enrollment`), `issues_certificate` iniciaba en `true` en múltiples puntos (`Course::$attributes`, `EloquentCourseRepository::createCourse`, `Edit.vue`, y fallbacks `?? true` en `Progress` y `Scheduling`). La especificación `028` (Q1=A) exige que la emisión de certificado sea opcional y comience desmarcada por defecto al crear un curso nuevo para evitar emitir certificados de forma involuntaria.
- **Alternatives considered**: Cambiar solo el frontend (`Edit.vue`). Rechazado porque las creaciones programáticas, factories, API o payloads sin el campo seguirían heredando `true` en el backend y la base de datos.

## 2. Inmutabilidad del curso tras su publicación

- **Decision**: Bloquear la edición de cursos cuyo `status` sea `published` tanto en el backend (`CoursePolicy::update()` y validación de dominio en `EloquentCourseRepository::updateCourse()`) como en la interfaz de usuario (`Courses/Show.vue`, `Courses/Index.vue`, `Courses/Edit.vue`).
- **Rationale**: El usuario aclaró en `/speckit-clarify` (Q4) que *"después de publicar ya no se puede editar ese curso"*. Garantizar esto en `CoursePolicy::update()` y en el repositorio evita cualquier cambio retroactivo en `issues_certificate` (o metadatos del curso) una vez que hay participantes inscritos o finalizando el curso.
- **Alternatives considered**: Permitir editar otros campos y bloquear solo `issues_certificate`. Rechazado porque el requerimiento explícito es que el curso completo no pueda editarse después de publicarse.

## 3. Criterio de finalización del taller para Constancia de Voluntariado docente

- **Decision**: En `EloquentVolunteeringRepository` (`listTeacherFinishedOfferings()` y `getOfferingContextForTeacher()`), un taller asignado (`CourseOffering`) se considera completado y elegible para la encuesta de experiencia ONG y solicitud de **Constancia de Voluntariado** cuando el docente asignado ha completado el **100% de las lecciones activas (no archivadas)** de todas las unidades del curso dentro de esa oferta (`lesson_progress` con `course_offering_id = offering.id` y `student_id IS NULL`), independientemente de `course.issues_certificate` y sin depender de que `ends_on` haya vencido.
- **Rationale**: El mecanismo de marcado de lecciones dictadas por docente ya existe en `StudyController::complete()` y `EloquentProgressRepository::toggleLessonCompletion()` (tabla `lesson_progress` con `course_offering_id`). Reutilizar esa misma fuente de verdad cumple la Constitución (DRY/KISS) y satisface `Q2=C` (*"El docente completa el 100% de las unidades/lecciones del taller asignado"*).
- **Alternatives considered**: Crear una nueva tabla `unit_completions` o depender únicamente de `OfferingStatus::Finished`. Rechazado: duplicaría el seguimiento ya existente en `lesson_progress` o impediría solicitar la constancia al completar todas las unidades antes de la fecha de cierre.

## 4. Separación estricta entre Certificado de Curso y Constancia de Voluntariado

- **Decision**: Mantener separados ambos flujos, modelos y generadores PDF:
  - **Certificado de Curso (`Progress` / `Certificate` / `CertificatePdfGenerator`)**: solo para participantes con `Enrollment` activo (`estudiante` o `docente` autoinscrito en capacitación interna ONG) y únicamente si `course.issues_certificate === true`.
  - **Constancia de Voluntariado (`Volunteering` / `VolunteerConstancy` / `VolunteerConstancyPdfGenerator`)**: exclusiva para docentes asignados a dictar un `CourseOffering` cuando completan el 100% de las lecciones/unidades del taller y envían la encuesta de experiencia ONG (pasando a aprobación administrativa, según `021`), sin excepciones ni dependencia de `course.issues_certificate`.
- **Rationale**: Evita mezclar reconocimientos de capacitación/estudio con reconocimientos de voluntariado docente, asegurando que un docente que toma un curso de capacitación reciba Certificado (si está habilitado) y un docente que dicta un taller reciba Constancia de Voluntariado tras la encuesta.
- **Alternatives considered**: Unificar ambos en una sola tabla `certificates` con un campo `type`. Rechazado porque `Volunteering` ya tiene su propio flujo de encuesta inmutable, aprobación administrativa y plantilla PDF dedicada (`021` y `025`).
