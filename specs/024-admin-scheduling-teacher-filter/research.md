# Research: Programación Académica Global con Filtro y Color por Docente

## 1. Comportamiento actual del filtro por defecto en `/scheduling`

- **Finding**: En `app/Modules/Scheduling/Infrastructure/Http/SchedulingController.php` (líneas 48–57), cuando la petición `GET /scheduling` no incluye el parámetro `teacher`, el controlador asigna automáticamente `$teacherId` al primer docente activo (`$teachers[0]['id']`). Además, `tests/Feature/SchedulingTeacherFilterTest.php` valida actualmente ese comportamiento heredado de `REQ-024`.
- **Decision**: Eliminar la rama `else` que fuerza al primer docente cuando no existe el query param `teacher`. Cuando `teacher` no se envía o llega vacío (`''`), `$teacherId = null` y `$teacherParam = ''`, devolviendo todas las ofertas y sesiones de todos los docentes por defecto.
- **Rationale**: Cumple directamente con `FR-004` y `SC-001` manteniendo compatibilidad total con `?teacher=<id>` para filtrar por un docente puntual.
- **Alternatives considered**: Cambiar solo el frontend enviando `?teacher=` automáticamente al montar. Rechazado porque provocaría una doble navegación/petición Inertia innecesaria al entrar a `/scheduling`.

## 2. Estrategia de color único por docente sin afectar `/my/schedule`

- **Finding**: `resources/js/composables/useScheduleCalendar.ts` ya define `COURSE_COLOR_PALETTE` (10 colores oscuros con alto contraste para texto `#ffffff`) y expone `teacherColorMap` / `teacherLegend`, pero actualmente `teacherColorMap` apunta a `courseColorMap` y todos los eventos usan `courseId` como clave de color. Además, `ScheduleCalendar.vue` es compartido con `/my/schedule` (`MySchedule.vue`), donde `REQ-021` exige color por curso.
- **Decision**: Parametrizar `useScheduleCalendar(blocks, editable, colorBy: 'course' | 'teacher' = 'course')` y exponer la prop opcional `colorBy?: 'course' | 'teacher'` en `ScheduleCalendar.vue` (por defecto `'course'`). `Scheduling/Index.vue` pasará `color-by="teacher"`.
- **Rationale**: Preserva al 100% el comportamiento de `/my/schedule` y evita duplicar el componente de calendario.
- **Alternatives considered**: Crear un componente `AdminScheduleCalendar.vue` separado. Rechazado por violar DRY (`Constitution III`).

## 3. Asignación determinista de color cuando hay muchos docentes

- **Finding**: Si la asignación de color depende del orden en que aparecen los bloques en una semana (`map.size % PALETTE.length`), el mismo docente podría cambiar de color al filtrar o al cambiar de semana si otros docentes no tienen sesiones esa semana.
- **Decision**: Calcular el color del docente de forma determinista a partir de su identificador (`teacherId`), usando una función hash/índice estable sobre la paleta accesible de 10 colores, y en caso de requerir más variación o si no hay `teacherId`, usar un fallback determinista basado en `teacherName` o un tono neutro `#475569` (slate-600) cuando no haya docente asignado (`Sin docente`).
- **Rationale**: Garantiza `FR-007` (el color de un docente es consistente entre recargas, cambios de semana y al activar/desactivar el filtro por docente) y mantiene contraste blanco legible (`>= 4.5:1`).
- **Alternatives considered**: Almacenar un campo `schedule_color` en la tabla `users`. Rechazado por YAGNI (requeriría migración y UI de administración de colores no solicitada).

## 4. Ubicación del filtro por docente y flujo del modal "Nueva programación"

- **Finding**: En `resources/js/pages/Scheduling/Index.vue`, el bloque `Gestión por docente` (líneas 447–464) contiene un texto descriptivo y `#schedule-teacher-select`. Abajo, el formulario de filtros de la tabla contiene `#filter-q`, `#filter-course`, `#filter-classroom` y `#filter-status`. Por otro lado, `openCreate()` ya abre el modal con un selector de docente (`form.teacher_id`).
- **Decision**: Eliminar por completo el banner `Gestión por docente` y mover el selector de docente dentro del formulario de filtros (`#filter-teacher`) usando `Select` o `SearchableSelect` con `"Todos los docentes"` (`''`) como opción inicial. Actualizar `hasTableFilters` y `resetTableFilters` para incluir `filters.teacher`. En `openCreate()`, si hay un docente filtrado en `filters.teacher`, precargarlo; si no (`filters.teacher === ''`), permitir elegir explícitamente al docente en el modal (sin depender de ningún banner).
- **Rationale**: Satisface `FR-001`, `FR-002`, `FR-003` y `FR-005` manteniendo la coherencia visual de la barra de filtros con `useListFilters`.
- **Alternatives considered**: Dejar `resetTableFilters` sin limpiar `filters.teacher`. Rechazado porque impediría al botón "Limpiar filtros" restaurar la vista global de todos los docentes.
