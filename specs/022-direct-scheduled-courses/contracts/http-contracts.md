# Interface Contracts: Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica

**Feature Branch**: `022-direct-scheduled-courses`  
**Date**: 2026-11-23

## 1. Endpoints Eliminados / Retirados

| Método | Ruta | Motivo |
|--------|------|--------|
| `POST` | `/course-categories` | Eliminación total de categorías de cursos (`FR-001`) |
| `GET` | `/enrollments` | Eliminación del módulo de matrícula administrativa (`FR-003`) |
| `POST` | `/enrollments` | Eliminación de matrícula administrativa en grupos (`FR-003`) |
| `DELETE` | `/enrollments/{enrollment}` | Eliminación de desmatrícula administrativa (`FR-003`) |
| `POST` | `/courses/{courseId}/enrollments` | Eliminación de matrícula administrativa en curso (`FR-003`) |
| `PATCH` | `/enrollments/{enrollment}/status` | Eliminación de cambio de estado administrativo (`FR-003`) |
| `GET` | `/reports/enrollments` | Eliminación del reporte de matrículas (`FR-003`) |

## 2. Endpoints Modificados

### 2.1. Gestión de Cursos (`/courses`)
- `GET /courses`:
  - Elimina prop `categories` y filtro `category_id`.
  - Para usuarios con `courses.manage`: retorna cursos con `target_role` (sin `category_id`).
  - Para usuarios con roles distintos de `estudiante` sin `courses.manage` (ej. `docente`): retorna cursos `published` cuyo `target_role` coincide con alguno de sus roles asignados.
- `GET /courses/create` y `GET /courses/{course}/edit`:
  - Envía lista de `roles` disponibles para seleccionar `target_role` (por defecto `'estudiante'`). Elimina `categories`.
- `POST /courses` y `PUT /courses/{course}` (`SaveCourseRequest`):
  - Reemplaza validación de `category_id` por `target_role` (`required`, `string`, rol existente en `roles`).

### 2.2. Programación Académica (`/scheduling`)
- `GET /scheduling` y `GET /scheduling/pending`:
  - Filtra cursos seleccionables estrictamente por `target_role = 'estudiante'`.
  - Elimina `max_capacity` y `available_spots` de la respuesta de `CourseOffering`.
- `POST /scheduling/offerings` y `PUT /scheduling/offerings/{schedule}`:
  - Elimina el campo requerido/opcional `max_capacity`.

## 3. Nuevos Endpoints de Automatrícula del Estudiante (`/my/classes`)

### 3.1. `GET /my/classes` (`StudentClassController@index`)
- **Autorización**: Usuario autenticado con rol `estudiante` (y registro `Student` activo).
- **Props Inertia (`Student/MyClasses.vue`)**:
  - `classes`: Lista de cursos/grupos donde el estudiante está automatriculado (`status = active`), con sus sesiones para el `ScheduleCalendar`, avance de lecciones y enlace al visor `/my/courses/{course}`.
  - `availableCourses` (o `availableOfferings`): Lista de cursos `published` con `target_role = 'estudiante'` que tienen al menos un `CourseOffering` en estado `publicada` o `en_curso`, incluyendo para cada grupo sus fechas, docente, modalidad y sesiones (sin `max_capacity`), e indicando si el estudiante ya está inscrito en algún grupo del curso.
  - `filters`: `{ status: string }`.

### 3.2. `POST /my/classes/{offering}/enroll` (`StudentClassController@enroll`)
- **Autorización**: Estudiante activo autenticado.
- **Validaciones de negocio (Backend)**:
  1. El `CourseOffering` existe y su estado es `publicada` o `en_curso`.
  2. El curso asociado tiene `status = 'published'` y `target_role = 'estudiante'`.
  3. El estudiante no tiene ya otra inscripción activa en el mismo `course_id` (error `422` si ya está inscrito en otro grupo del mismo curso).
  4. Ninguna sesión activa (`status != 'cancelada'`) del `CourseOffering` se traslapa en fecha y horario con sesiones activas de los `CourseOffering` ya tomados por el estudiante (error `422` indicando el curso/horario en conflicto).
- **Respuesta**: Redirección con mensaje de éxito (`flash`) actualizando `classes` y `availableCourses`.

### 3.3. `DELETE /my/classes/{offering}/unenroll` (`StudentClassController@unenroll`)
- **Autorización**: Estudiante activo autenticado con inscripción activa en `{offering}`.
- **Comportamiento**: Cancela/desactiva la inscripción del estudiante en ese grupo (`status = cancelled`), liberando inmediatamente sus sesiones del calendario personal y conservando su progreso y certificados previos.
- **Respuesta**: Redirección con mensaje de confirmación (`flash`).
