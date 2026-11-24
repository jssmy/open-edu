# Data Model: Programación Académica Global con Filtro y Color por Docente

No se requieren cambios en la base de datos ni nuevas migraciones. La funcionalidad opera sobre las entidades existentes del módulo `Scheduling`:

## Entities & View Models

### 1. `CalendarScheduleBlock` (Frontend ViewModel)
Representa una sesión individual proyectada en `ScheduleCalendar.vue`.

| Field | Type | Description |
|-------|------|-------------|
| `scheduleId` | `number` | ID de la oferta (`CourseOffering`) |
| `sessionId` | `number \| undefined` | ID de la sesión (`CourseSession`) |
| `courseId` | `number \| undefined` | ID del curso |
| `courseName` | `string` | Nombre del curso |
| `teacherId` | `number \| undefined` | ID del docente responsable de la sesión (clave principal para color cuando `colorBy === 'teacher'`) |
| `teacherName` | `string` | Nombre del docente mostrado dentro del bloque del calendario |
| `modality` | `'in_person' \| 'virtual' \| 'hybrid'` | Modalidad de la oferta |
| `classroomName` | `string \| null` | Nombre del aula física |
| `sessionDate` | `string \| undefined` | Fecha `YYYY-MM-DD` |
| `startsAt` / `endsAt` | `string` | Horario `HH:MM` |

### 2. Reglas de Asignación Cromática (`colorBy = 'teacher'`)

- **Clave de agrupación**:
  - Si `teacherId` está presente y > 0: `id:${teacherId}`
  - Si no hay `teacherId` pero sí `teacherName` no vacío: `name:${teacherName}`
  - Si no hay docente asignado: estado neutro (`#475569` / borde `#334155`)
- **Determinismo**: El color de un docente se deriva de su identificador (`teacherId`) mediante índice determinista sobre una paleta de alto contraste con texto `#ffffff`, garantizando que el mismo docente conserve el mismo color independientemente de qué otros docentes estén visibles o filtrados.
- **Contenido del evento**: `title` incluye `${courseLabel}\nDocente: ${teacherDisplay}\n${locationLabel}`, asegurando que el nombre del docente sea visible dentro de cada bloque del calendario.

### 3. Estado de Filtros (`Scheduling/Index.vue` & URL Query)

| Filter Key | Default | Description |
|------------|---------|-------------|
| `q` | `''` | Búsqueda libre por curso, grupo o docente |
| `course` | `''` | ID de curso |
| `teacher` | `''` | ID de docente (`''` = Todos los docentes por defecto) |
| `classroom` | `''` | ID de aula |
| `status` | `''` | Estado de la oferta |
