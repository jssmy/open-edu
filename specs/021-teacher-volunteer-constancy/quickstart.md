# Quickstart & Validation Guide: Constancia de Voluntariado Docente

**Feature**: `021-teacher-volunteer-constancy` | **Date**: 2026-11-22

## Prerrequisitos
- Migraciones ejecutadas: `php artisan migrate`
- Seeder de permisos y encuesta inicial (opcional): `php artisan db:seed --class=VolunteeringSurveySeeder`
- Assets compilados o dev server activo: `npm run build` (o `npm run dev`)

## Escenarios de Validación End-to-End

1. **Gestión de Encuesta ONG (Admin)**:
   - Iniciar sesión como `administrador` y navegar a **Encuestas ONG** (`/admin/volunteering/questions`).
   - Crear preguntas de distintos tipos (`text`, `rating`, `single_choice`, `multiple_choice`), reordenarlas con el asa de arrastre y verificar que el nuevo orden persista tras recargar.
2. **Encuesta con Snapshot Inmutable + Solicitud (Docente)**:
   - Iniciar sesión como `docente` asignado a un curso programado en estado `finished` (por fecha fin pasada o estado explícito).
   - Navegar a **Constancias de Voluntariado** (`/teacher/volunteering`), abrir la encuesta del curso finalizado y enviarla.
   - Confirmar que la solicitud aparece en estado **Pendiente** y no se permite duplicar envíos.
   - Como `administrador`, editar el enunciado de una de las preguntas respondidas o desactivarla/eliminarla.
3. **Aprobación y Verificación de Snapshot Histórico + PDF (Admin & Docente)**:
   - Como `administrador`, ir a **Solicitudes de Constancia** (`/admin/volunteering/requests`), filtrar por `Pendiente` y abrir el detalle de la solicitud.
   - Verificar que el detalle muestra el **enunciado original** de la pregunta tal como la respondió el docente (inmutable ante la edición posterior).
   - Aprobar la solicitud, confirmar el cambio a **Aprobada** y descargar el PDF verificando: nombre ONG (`Asociación Un Día de Esperanza`), nombre del docente, curso dictado, fechas del período, fecha de emisión y código de verificación.
   - Como `docente`, recargar `/teacher/volunteering` y descargar su **Constancia de Voluntariado** en PDF.
4. **Rechazo y Reenvío (Docente & Admin)**:
   - Enviar una encuesta para otro curso programado finalizado y rechazarla como `administrador` ingresando un motivo.
   - Verificar como `docente` que visualiza el motivo del rechazo y queda habilitado para responder nuevamente la encuesta y generar una nueva solicitud.

## Comandos de Verificación Automatizada

```bash
php artisan test --compact tests/Feature/Volunteering tests/Unit/Volunteering
vendor/bin/pint --dirty --format agent
npm run typecheck
npm run lint
```
