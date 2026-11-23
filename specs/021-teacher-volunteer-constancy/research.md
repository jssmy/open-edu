# Research & Architectural Decisions: Constancia de Voluntariado Docente

**Feature**: `021-teacher-volunteer-constancy` | **Date**: 2026-11-22

## 1. Bounded Context y Ubicación Modular

- **Decision**: Crear un módulo dedicado `app/Modules/Volunteering/` en lugar de acoplar la lógica dentro de `Scheduling` o `Progress`.
- **Rationale**: `Scheduling` gestiona ofertas académicas, aulas y horarios; `Progress` gestiona el avance de lecciones y certificados estudiantiles (`Certificate`). El flujo de encuesta de experiencia ONG + solicitud de constancia + emisión de constancia de voluntariado tiene reglas de ciclo de vida propias y colabora con `Scheduling` únicamente mediante lectura del estado `finished` y datos del curso programado (`course_offerings`).
- **Alternatives considered**: Agregar tablas y controladores en `Progress` (rechazado porque mezclaría certificados de aprendizaje con constancias de docencia voluntaria, violando SRP y aumentando acoplamiento).

## 2. Estrategia de Inmutabilidad Histórica (Question Snapshot)

- **Decision**: En `volunteer_survey_answers`, almacenar `survey_question_id` (nullable `nullOnDelete`) junto con los campos snapshot `question_prompt`, `question_type`, `question_options` (JSON nullable) y `question_is_required` al momento exacto del envío.
- **Rationale**: Garantiza 100% de fidelidad histórica aunque el Administrador edite el enunciado, cambie las opciones o elimine la pregunta maestra en el futuro. Evita la complejidad de versionar grafos completos de cuestionarios (YAGNI) manteniendo consultas simples y rápidas en la vista de detalle del Administrador.
- **Alternatives considered**: Versionado completo de `survey_versions` + `survey_question_versions` (considerado innecesariamente complejo cuando las preguntas pueden editarse/eliminarse individualmente sin requerir publicación por lotes).

## 3. Generación y Almacenamiento de PDF de Constancia de Voluntariado

- **Decision**: Implementar `VolunteerConstancyPdfGenerator` siguiendo el patrón nativo de `CertificatePdfGenerator` (PDF 1.4 horizontal A4 en PHP puro con soporte de texto institucional de la ONG Asociación Un Día de Esperanza, almacenamiento en `Storage::disk('local')` bajo `volunteer-constancies/{code}.pdf`, y persistencia de `file_url` en BD), servido a través de un endpoint autorizado de descarga.
- **Rationale**: Cero nuevas dependencias en Composer (cumple Principio X), consistente con la arquitectura actual de certificados de Open-Edu, y garantiza que solo el docente propietario o un administrador autorizado puedan descargar el PDF.
- **Alternatives considered**: Instalar `barryvdh/laravel-dompdf` (rechazado por ser innecesario dado que el proyecto ya resuelve PDFs horizontalmente sin dependencias externas).

## 4. Diferenciación entre Certificado de Curso y Constancia de Voluntariado

- **Decision**: En el módulo `Progress` / `Scheduling`, un docente que dicta un curso programado (`course_offerings.teacher_id`) nunca es elegible para `IssueCourseCertificate` por ese rol de enseñanza; su único reconocimiento por dictado es `VolunteerConstancy` a través de `/teacher/volunteering`. Los cursos donde el docente se autoinscribe como alumno (`REQ-034`, `enrollments`) mantienen su flujo normal sin verse afectados.
- **Rationale**: Respeta exactamente la regla de negocio expresada por el usuario y preserva compatibilidad con `REQ-034`.

## 5. Autorización y Permisos

- **Decision**: Registrar dos nuevos permisos en `PermissionDictionary` y asignarlos en seeders/roles:
  - `volunteering.manage` (para `administrador`): gestionar preguntas de encuesta ONG y aprobar/rechazar solicitudes de constancias.
  - `volunteering.request` (para `docente`): visualizar sus cursos programados finalizados, responder encuestas ONG, enviar solicitudes y descargar sus constancias aprobadas.
- **Rationale**: Sigue el patrón RBAC existente con Spatie Laravel Permission y permite control granular desde `Roles` (`REQ-015`).

## 6. Cumplimiento de UI/UX (Principio XI de la Constitución)

- **Decision**:
  - Reordenamiento de preguntas en Admin: usar `vuedraggable` con asa de arrastre (`aria-label`) y persistencia en servidor (`PATCH /admin/volunteering/questions/reorder`).
  - Bandeja de solicitudes en Admin: usar `Table`, `Pagination`, `useListFilters` (`?q=&status=&page=`), `IconButton` con `aria-label` y tooltip, y `AlertDialog` para confirmación de eliminación de preguntas o rechazo.
  - Navegación docente: nueva entrada `"Constancias de Voluntariado"` en el menú lateral de `AppLayout.vue`.
- **Rationale**: Cumplimiento estricto de la Constitución v1.5.0.
