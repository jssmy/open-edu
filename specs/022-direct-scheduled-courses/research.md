# Research: Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica

**Feature Branch**: `022-direct-scheduled-courses`  
**Date**: 2026-11-23

## 1. Eliminación de Categorías y Asignación Directa de Rol en Cursos

- **Decision**: Eliminar la tabla `course_categories`, el campo `courses.category_id`, el modelo `CourseCategory`, el controlador `CourseCategoryController`, la acción `CreateCourseCategory`, el seeder `CourseCategorySeeder` y todo filtro/modal/etiqueta de categoría en Vue (`Courses/Index.vue`, `Courses/Edit.vue`, `Courses/Show.vue`, `CourseCard.vue`). En su lugar, utilizar directamente el campo `target_role` (o `target_audience` mapeado a roles del sistema, por defecto `estudiante`) en `courses` como fuente única de verdad del rol destinatario.
- **Rationale**: Anteriormente `REQ-034` introdujo `CourseCategory` únicamente para agrupar cursos y derivar `role_name`, manteniendo `target_audience` como campo legacy sincronizado. Al eliminar categorías, asignar el rol destinatario directamente en el curso simplifica el dominio (`Course`), elimina joins innecesarios y permite soportar cualquier rol activo del sistema (por defecto `estudiante`, `docente`, etc.) desde un único selector en creación/edición.
- **Alternatives considered**:
  - Mantener `CourseTargetAudience` limitado solo a `student`/`teacher` enum: rechazado porque la especificación indica que los cursos están sujetos a los roles del sistema; almacenar `target_role` (string con nombre de rol de Spatie, por defecto `'estudiante'`) o mapear el selector al catálogo de roles activos es más flexible y evita migraciones futuras al agregar roles.

## 2. Eliminación del Proceso de Matrícula Administrativa y Cupos Máximos

- **Decision**: Retirar por completo las rutas, vistas y controladores de matrícula administrativa (`/enrollments`, `/courses/{courseId}/enrollments`, `/reports/enrollments`, `EnrollmentController`, `CourseEnrollmentController` administrativo, `Enrollments/Index.vue`, `Courses/Enrollments.vue`, permiso `enrollments.manage` en navegación/UI y reportes de matrícula). Eliminar `max_capacity` de `course_offerings` (haciéndolo nullable o removiendo la columna y su validación/UI en `Scheduling/Index.vue` y `SaveSchedule`).
- **Rationale**: Sin matrícula administrativa ni cupos máximos, mantener endpoints o pantallas de `/enrollments` o `max_capacity` generaría confusión operativa y código muerto. Las inscripciones pasan a ser 100% autogestionadas por el participante (`SelfEnroll`).
- **Alternatives considered**:
  - Ocultar solo los enlaces de navegación manteniendo los endpoints: rechazado porque viola KISS/YAGNI y deja superficies administrativas obsoletas activas.

## 3. Disponibilidad de Cursos según Rol y Publicación en Programación Académica

- **Decision**:
  - Cursos con `target_role = 'estudiante'`: únicamente aparecen disponibles para automatrícula en **Mis Clases** (`/my/classes`) cuando el curso está `published` **y** posee al menos un `CourseOffering` en estado `publicada` o `en_curso`.
  - Cursos con `target_role != 'estudiante'` (ej. `docente`): no pasan por Programación Académica (`/scheduling` filtra exclusivamente cursos con `target_role = 'estudiante'`); quedan disponibles en `/courses` para los usuarios de ese rol apenas el curso tiene estado `published`, manteniendo su autoinscripción directa (`POST /courses/{course}/enroll`).
- **Rationale**: Preserva la separación operativa solicitada: la oferta estudiantil se gobierna por Programación Académica (con grupos, docentes, fechas y sesiones), mientras los cursos para docentes y otros roles siguen disponibles inmediatamente al publicarse el curso.
- **Alternatives considered**:
  - Pasar todos los roles por Programación Académica: descartado por decisión explícita del usuario en clarificación (Opción B).

## 4. Automatrícula del Estudiante en Mis Clases con Calendario y Validación de Cruces

- **Decision**: En `StudentClassController` / `GetStudentClasses` y `Student/MyClasses.vue`, exponer tanto:
  1. Los cursos/grupos en los que el estudiante ya está automatriculado (`myClasses`, con sus sesiones en `ScheduleCalendar` / FullCalendar y botón de desinscripción con `AlertDialog`).
  2. El catálogo de cursos/grupos publicados en Programación Académica disponibles para su rol (`availableOfferings` / `availableCourses`), permitiendo elegir el grupo/horario deseado y ejecutar `POST /my/classes/{offering}/enroll` y `DELETE /my/classes/{offering}/unenroll`.
  - En backend (`SelfEnrollStudentInOffering`), validar dentro de una transacción con bloqueo pesimista:
    - Que el curso sea `published` y `target_role = 'estudiante'`.
    - Que el `CourseOffering` esté en estado `publicada` o `en_curso`.
    - Que el estudiante no tenga ya una inscripción activa en otro grupo del **mismo curso** (regla de máximo 1 grupo activo por curso).
    - Que ninguna sesión activa (excluyendo sesiones `cancelada`) del grupo elegido se traslape en fecha y hora con sesiones activas de los grupos donde el estudiante ya está inscrito, reutilizando `ConflictDetector`.
- **Rationale**: Reutiliza `ConflictDetector` y `ScheduleCalendar` (FullCalendar) cumpliendo la Constitución (Principios I, III y XI) sin duplicar lógica en frontend ni introducir librerías nuevas.
- **Alternatives considered**:
  - Permitir múltiples grupos activos del mismo curso: descartado en clarificación (Q3 Opción A) para evitar duplicidad en calendario y ambigüedad de progreso.
