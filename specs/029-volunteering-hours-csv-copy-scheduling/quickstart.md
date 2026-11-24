# Quickstart & Validation Guide: `029-volunteering-hours-csv-copy-scheduling`

**Feature**: `029-volunteering-hours-csv-copy-scheduling` | **Date**: 2026-11-23

## Escenarios de Validación

1. **Programación por rango de fechas, fechas calculadas y horas en constancia**:
   - En `/scheduling`, abrir **Nueva programación**, verificar que Fecha de inicio y Fecha de fin son etiquetas de solo lectura (inhibidas).
   - Generar sesiones para un rango de 3 días consecutivos de `09:00` a `11:00`, verificar que cada fila muestra su día de la semana, eliminar 1 día y guardar (`2 sesiones × 2h = 4 horas`).
   - Verificar que `starts_on` y `ends_on` guardados coinciden con la primera y última sesión restante.
   - Completar el flujo de constancia del docente y verificar que la constancia aprobada y su PDF muestran `4 horas`.

2. **Versionado `ddmmyyyy-vN` y exportación CSV**:
   - Crear/editar preguntas de encuesta en `/admin/volunteering/questions` generando versiones `ddmmyyyy-v1`, `ddmmyyyy-v2`.
   - Enviar una encuesta como docente y exportar desde `/admin/volunteering/responses/export`.
   - Verificar encabezados CSV (`codigo_envio,version_encuesta,fecha_envio,pregunta,respuesta`) y que `version_encuesta` corresponde a `ddmmyyyy-vN`.

3. **Copia de curso**:
   - En `/courses/{course}`, hacer clic en **Copiar curso**, intentar guardar con el mismo nombre (debe dar error `422`), luego ingresar un nombre nuevo y verificar que crea un curso en borrador con unidades, lecciones y evaluaciones duplicadas sin modificar el original.

## Comandos de Verificación

```bash
php artisan test --compact tests/Feature/Scheduling/ tests/Feature/Volunteering/ tests/Feature/Courses/
vendor/bin/pint --dirty --format agent
npx vite build
```
