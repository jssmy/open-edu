# Research: Visibilidad de la Presentación del Curso para Estudiantes y Docentes

**Feature**: `023-course-presentation-visibility` | **Date**: 2026-11-23

## 1. Brecha actual en backend y frontend

- **Hallazgo en backend**:
  - `StudyController::show()` (`app/Modules/Progress/Infrastructure/Http/StudyController.php`) y `TeacherClassController::viewer()` (`app/Modules/Scheduling/Infrastructure/Http/TeacherClassController.php`) ya calculan y envían `$courseData['intro_video_embed_url'] = $course->introVideoEmbedUrl()`.
  - `EloquentProgressRepository::courseStudyData()` (`app/Modules/Progress/Infrastructure/EloquentProgressRepository.php`) ya devuelve `'description' => $course->description`, pero **omite** `'objectives' => $course->objectives`.
- **Hallazgo en frontend**:
  - `CourseViewer.vue` (`resources/js/pages/Study/CourseViewer.vue`) declara `description` e `intro_video_embed_url` en su interfaz `Course`, pero no declara `objectives` ni renderiza ninguno de estos tres campos en el template.

## 2. Decisiones de Diseño

### Decisión 1: Modelado del paso inicial "Presentación del curso" en `CourseViewer.vue`
- **Decision**: Representar la presentación como un modo/paso inicial dedicado (`isPresentationActive` o índice virtual previo a `flattenedLessons[0]`) cuando `hasPresentation` es verdadero, en lugar de inyectarla dentro del arreglo `flattenedLessons`.
- **Rationale**:
  - Mantiene `flattenedLessons.length`, `Diapositiva X / Y` y `course.progress` estrictamente ligados a las lecciones reales del curso, evitando distorsionar el cálculo de avance ni el botón "Marcar completada".
  - Permite que la navegación `Anterior` / `Siguiente` (botones y teclado `ArrowLeft` / `ArrowRight`) fluya naturalmente: desde la presentación `Siguiente →` avanza a la Lección 1 (`index = 0`), y desde la Lección 1 `← Anterior` regresa a la Presentación del curso.
  - Respeta `REQ-036`: si el usuario tiene al menos una lección completada (`lessons.some(l => l.is_completed)`), el visor inicia directamente en la última lección completada; si no tiene avance previo y `hasPresentation` es verdadero, inicia en el paso de Presentación del curso.
  - Si el curso tiene 0 lecciones pero `hasPresentation` es verdadero, el usuario ve la presentación del curso en lugar del `EmptyState` de "sin lecciones".
- **Alternatives considered**:
  - *Agregar una lección sintética en el backend*: Rechazada porque mezclaría datos de presentación del curso con entidades `Lesson`, alteraría `total_lessons` y complicaría `CompleteLesson`.
  - *Mostrar la presentación solo en un modal*: Descartada por definición del usuario en `/speckit-clarify` (debe ser un step al inicio, igual que las lecciones).

### Decisión 2: Exposición de `objectives` en `Progress`
- **Decision**: Incluir `'objectives' => $course->objectives` en `EloquentProgressRepository::courseStudyData()` y actualizar el PHPDoc de `ProgressRepository` y `GetCourseProgress`.
- **Rationale**: Tanto `StudyController` (estudiantes y docentes en autoestudio) como `TeacherClassController` (docentes en modo proyección/clase) obtienen `$courseData` a través de `GetCourseProgress`, por lo que un único cambio en el repositorio cubre ambos flujos sin duplicación.
- **Alternatives considered**:
  - *Agregar `objectives` manualmente en cada controlador*: Rechazada por violar DRY y dispersar el ensamblaje de datos del curso.

### Decisión 3: Detección de presentación disponible (`hasPresentation`) y renderizado seguro
- **Decision**: Considerar que un curso tiene presentación (`hasPresentation`) si al menos uno de estos tres elementos tiene contenido no vacío:
  1. `course.intro_video_embed_url` (string no vacío, ya validado por `IntroductoryVideo` en backend).
  2. `course.description` (documento `RichTextDocument` con contenido o texto no vacío).
  3. `course.objectives` (documento `RichTextDocument` con contenido o texto no vacío).
- **Rationale**: Evita mostrar un paso de presentación en blanco cuando `description` o `objectives` son `null` o documentos Tiptap vacíos (por ejemplo `{"type":"doc","content":[{"type":"paragraph"}]}`). Reutiliza `RichTextContent.vue` exactamente igual que `Courses/Show.vue`.
- **Alternatives considered**:
  - *Verificar solo truthiness de `description`*: Insuficiente porque un documento JSON vacío de Tiptap es truthy en JavaScript aunque no tenga texto visible.
