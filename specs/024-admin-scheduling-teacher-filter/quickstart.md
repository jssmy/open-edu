# Quickstart & Validation Guide: Programación Académica Global con Filtro y Color por Docente

## Prerequisites
- Base de datos migrada y con al menos 2 docentes activos (`Role::Docente`) y sesiones programadas en `/scheduling`.
- Usuario administrador autenticado con permiso `scheduling.manage`.

## Automated Validation

1. **Backend (Pest)**:
   ```bash
   php artisan test --compact tests/Feature/SchedulingTeacherFilterTest.php tests/Feature/Scheduling/ScheduleCourseColorTest.php
   ```
   - Verifica que `GET /scheduling` sin parámetro `teacher` retorna `filters.teacher === ''` y muestra ofertas de todos los docentes.
   - Verifica que `GET /scheduling?teacher={id}` filtra las ofertas y bloques por el docente indicado.

2. **Frontend (Vitest)**:
   ```bash
   npx vitest run resources/js/__tests__/SchedulingIndex.test.ts resources/js/__tests__/ScheduleCalendar.test.ts
   ```
   - Verifica que el banner "Gestión por docente" y `#schedule-teacher-select` no existen en `Scheduling/Index.vue`.
   - Verifica que el filtro por docente (`#filter-teacher`) está presente en la barra de filtros y que el botón "Nueva programación" abre el modal con selección de docente.
   - Verifica que `useScheduleCalendar` / `ScheduleCalendar` con `colorBy="teacher"` asigna colores deterministas distintos por docente y muestra el nombre del docente en el evento.

3. **Build & Lint**:
   ```bash
   vendor/bin/pint --dirty --format agent
   npx vite build
   ```

## Manual Verification (`/scheduling`)
1. Iniciar sesión como administrador e ir a `http://localhost:8000/scheduling`.
2. Confirmar que **no** existe el banner "Gestión por docente" ni su selector superior.
3. Confirmar que el calendario muestra sesiones de todos los docentes, cada bloque muestra el nombre del docente y cada docente tiene un color único consistente.
4. Hacer clic en **"Nueva programación"**, seleccionar un docente en el modal y guardar; confirmar que la sesión aparece en el calendario con el color de ese docente.
5. Seleccionar un docente en el filtro **"Docente"** de la barra de filtros y confirmar que tanto el calendario como la tabla se filtran; luego limpiar filtros para volver a ver todos los docentes.
