# Data Model: Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica

**Feature Branch**: `022-direct-scheduled-courses`  
**Date**: 2026-11-23

## 1. Cambios de Esquema y Entidades

### 1.1. `courses` (Modificada)
- **Eliminado**: `category_id` (foreign key e índice hacia `course_categories`).
- **Actualizado / Consolidado**: `target_role` (`string(64)`, not null, default `'estudiante'`, indexado junto a `status`) reemplaza la derivación desde categoría y generaliza `target_audience` (`student`/`teacher`) a nombres de rol del sistema (`estudiante`, `docente`, etc.).
- **Mantenido**: `id`, `name`, `slug`, `status` (`draft | published | archived`), `issues_certificate` (`boolean`, default `true`), `description`, `objectives`, `cover_path`, `intro_video_provider`, `intro_video_id`, timestamps.

### 1.2. `course_categories` (Eliminada)
- Se elimina por migración la tabla `course_categories` junto con su modelo `CourseCategory`, seeder `CourseCategorySeeder` y dependencias.

### 1.3. `course_offerings` (Modificada)
- **Eliminado**: `max_capacity` (ya no existen cupos máximos ni validación de vacantes).
- **Mantenido**: `id`, `course_id`, `code` (`GRP-01`, etc.), `starts_on`, `ends_on`, `modality` (`presencial | virtual | hibrida`), `status` (`borrador | publicada | en_curso | finalizada | cancelada`), docente asignado y relación con `course_sessions`.
- **Regla de disponibilidad**: Un curso de `target_role = 'estudiante'` es elegible para automatrícula únicamente cuando `course.status = 'published'` y existe al menos un `CourseOffering` con `status IN ('publicada', 'en_curso')`.

### 1.4. `course_sessions` (Sin cambios estructurales)
- **Mantenido**: `id`, `course_offering_id`, `session_date`, `starts_at`, `ends_at`, `classroom_id`, `meeting_url`, `status` (`programada | en_curso | finalizada | cancelada`).
- **Regla de cruce**: Las sesiones con `status != 'cancelada'` participan en la detección de traslapes (`ConflictDetector`) al momento de automatricularse el estudiante.

### 1.5. `enrollments` (Reutilizada como Inscripción / Automatrícula del Participante)
- **Propósito**: Persiste la automatrícula del estudiante en un `CourseOffering` (`student_id`, `user_id`, `course_id`, `course_offering_id`, `status`: `active | cancelled`) o la autoinscripción de otros roles (`user_id`, `course_id`, `course_offering_id = null`, `status`).
- **Restricciones e integridad**:
  - Un estudiante puede tener como máximo **1 inscripción activa por `course_id`** (si desea cambiar de grupo/horario, primero se desinscribe dejando su inscripción previa en `cancelled` o eliminando el vínculo activo y luego se automatricula en el nuevo `CourseOffering`).
  - Al desinscribirse, se conserva el historial de `lesson_progress`, `attempts` y `certificates` ya emitidos.

## 2. Diagrama de Relaciones Actualizado

```mermaid
erDiagram
    COURSES {
        bigint id PK
        string name
        string status
        string target_role "default: estudiante"
        boolean issues_certificate "default: true"
    }
    COURSE_OFFERINGS {
        bigint id PK
        bigint course_id FK
        string code
        date starts_on
        date ends_on
        string modality
        string status "borrador|publicada|en_curso|finalizada|cancelada"
    }
    COURSE_SESSIONS {
        bigint id PK
        bigint course_offering_id FK
        date session_date
        time starts_at
        time ends_at
        string status "programada|en_curso|finalizada|cancelada"
    }
    ENROLLMENTS {
        bigint id PK
        bigint student_id FK
        bigint user_id FK
        bigint course_id FK
        bigint course_offering_id FK "nullable para roles != estudiante"
        string status "active|cancelled"
    }

    COURSES ||--o{ COURSE_OFFERINGS : "programa (si target_role = estudiante)"
    COURSE_OFFERINGS ||--o{ COURSE_SESSIONS : "contiene"
    COURSES ||--o{ ENROLLMENTS : "registra automatrícula"
    COURSE_OFFERINGS ||--o{ ENROLLMENTS : "agrupa horario"
```
