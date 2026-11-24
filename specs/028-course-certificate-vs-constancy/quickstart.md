# Quickstart & Validation Guide: `028-course-certificate-vs-constancy`

**Feature**: `028-course-certificate-vs-constancy` | **Date**: 2026-11-23

## Escenarios de Validación End-to-End

1. **Certificado opcional desmarcado por defecto y bloqueo post-publicación**:
   - Ingresar como Administrador a `/courses/create` y verificar que la casilla *"Emitir certificado al finalizar"* inicia **desmarcada** (`false`).
   - Crear un curso en borrador sin marcar la casilla, verificar que se guarda con `issues_certificate = false`.
   - Publicar el curso y verificar que ya no permite edición (`GET /courses/{course}/edit` y `PUT /courses/{course}` devuelven `403`, y el botón Editar no aparece en la vista).

2. **Participante (estudiante o docente en capacitación) en curso sin vs. con certificado**:
   - Completar el 100% de lecciones de un curso de capacitación docente con `issues_certificate = false`: verificar que **no** se habilita ni emite Certificado.
   - Completar el 100% de lecciones de un curso (de estudiante o de capacitación docente) con `issues_certificate = true`: verificar que sí se emite el **Certificado de Curso** en PDF.

3. **Docente dictando taller recibe Constancia de Voluntariado sin excepciones tras 100% unidades + encuesta**:
   - Asignar a un docente un `CourseOffering` de un curso con `issues_certificate = false`.
   - Verificar que mientras falten lecciones por marcar como dictadas, la encuesta de experiencia ONG no está habilitada.
   - Marcar el 100% de las lecciones activas del taller como dictadas en la oferta (`course_offering_id`).
   - Acceder a `/my/volunteering/constancies`, verificar que el taller aparece disponible para responder la encuesta, enviar la encuesta y verificar que se crea la solicitud `pending`.
   - Aprobar la solicitud como Administrador y descargar el PDF de **Constancia de Voluntariado**, verificando que es un documento distinto al Certificado de Curso.

## Comandos de Verificación

```bash
php artisan test --compact tests/Feature/Courses/CourseCategoriesCertificatesEnrollmentTest.php
php artisan test --compact tests/Feature/Volunteering/
vendor/bin/pint --dirty --format agent
npm run build
```
