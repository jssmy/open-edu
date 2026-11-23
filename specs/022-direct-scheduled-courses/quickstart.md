# Quickstart Validation Guide: Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica

**Feature Branch**: `022-direct-scheduled-courses`  
**Date**: 2026-11-23

## Prerequisitos
- Base de datos migrada con los cambios del esquema (`php artisan migrate:fresh --seed` o migración incremental sobre entorno local).
- Roles base sembrados (`administrador`, `gestor_de_cursos`, `docente`, `estudiante`).
- Frontend compilado o en ejecución (`npm run build` o `npm run dev`).

## Escenarios de Validación End-to-End

1. **Sin categorías y con rol destinatario directo**:
   - Iniciar sesión como `administrador` e ir a `/courses/create`.
   - Verificar que **no existe** campo ni botón de categoría y sí un selector de **Rol destinatario** (por defecto `estudiante`).
   - Crear un curso publicado para `estudiante` y verificar en `/courses` que `CourseCard` no muestra etiqueta de categoría.

2. **Sin módulo de matrícula ni cupos máximos**:
   - Verificar en el menú lateral que no existe el enlace **Matrícula** ni **Reporte de Matrículas**.
   - Confirmar que `GET /enrollments` y `GET /reports/enrollments` ya no están disponibles.
   - Ir a `/scheduling`, abrir el modal de nueva programación académica y verificar que **no existe** el campo de **Cupo máximo**.

3. **Disponibilidad tras publicar en Programación Académica y automatrícula con validación de cruces**:
   - Con el curso de `estudiante` recién creado (aún sin programación publicada), iniciar sesión como `estudiante` e ir a `/my/classes`: verificar que el curso **no aparece** disponible.
   - Como `administrador`, crear un `CourseOffering` en `/scheduling` para ese curso con sesiones (ej. Lunes `09:00 - 11:00`) y publicarlo (`status = publicada`).
   - Volver a `/my/classes` como `estudiante`: verificar que el curso y su grupo aparecen disponibles y automatricularse; comprobar que la sesión aparece en `ScheduleCalendar`.
   - Intentar automatricularse en un segundo curso publicado que tenga una sesión el mismo Lunes de `10:00 - 12:00`: verificar que el sistema **rechaza con error de cruce de horario** y no lo agrega al calendario.
   - Desinscribirse desde `/my/classes` mediante `AlertDialog` y comprobar que la sesión desaparece del calendario.

4. **Cursos para otros roles (Docente) sin Programación Académica**:
   - Como `administrador`, crear un curso publicado con `target_role = 'docente'`.
   - Verificar que no aparece en `/scheduling`, iniciar sesión como `docente`, ir a `/courses` y comprobar que está disponible para autoinscripción y estudio.

## Comandos de Verificación Automatizada
```bash
php artisan test --compact
npm run test
vendor/bin/pint --dirty --format agent
```
