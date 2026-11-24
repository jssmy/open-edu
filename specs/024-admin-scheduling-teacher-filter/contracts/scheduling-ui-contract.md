# UI & Inertia Contracts: `/scheduling`

## 1. `GET /scheduling` (Inertia Response `Scheduling/Index`)

### Query Parameters
- `teacher` (opcional, `string`): ID numérico del docente o `''` (vacío). Cuando se omite o es `''`, no se filtra por docente y se retornan todos los docentes.
- `q`, `course`, `classroom`, `status`, `page`: sin cambios.

### Inertia Props
- `filters.teacher`: `string` (`''` cuando no hay filtro activo; nunca se fuerza al primer docente por defecto).
- `calendarBlocks`: `CalendarScheduleBlock[]` (cada elemento ya incluye `teacherId` y `teacherName`).
- `schedules`: `{ data: OfferingRow[], meta: PageMeta }` (sincronizado con los mismos filtros que `calendarBlocks`).
- `teachers`: `{ id: number, name: string }[]` (lista de docentes activos disponibles para el filtro y para el modal de "Nueva programación").

## 2. `ScheduleCalendar.vue` Component Contract

### Props
- `blocks: CalendarScheduleBlock[]` (requerido)
- `editable?: boolean` (default: `true`)
- `title?: string` (default: `'Calendario de sesiones y horarios'`)
- `colorBy?: 'course' | 'teacher'` (default: `'course'`)

### Behavior
- `colorBy = 'course'` (comportamiento por defecto, usado en `/my/schedule`): asigna color por `courseId`.
- `colorBy = 'teacher'` (usado en `/scheduling`): asigna color determinista por `teacherId` y muestra el nombre del docente en el bloque del calendario.
