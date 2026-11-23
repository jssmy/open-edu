# Data Model: Visibilidad de la Presentación del Curso

**Feature**: `023-course-presentation-visibility` | **Date**: 2026-11-23

No se requieren migraciones ni nuevas tablas en PostgreSQL. La información de presentación ya reside en la entidad `Course`.

## 1. Atributos de Presentación en `Course` (Existentes)

| Atributo | Tipo | Origen | Reglas / Notas |
|----------|------|--------|----------------|
| `description` | `RichTextDocument \| string \| null` | `courses.description` | Contenido enriquecido opcional; solo se renderiza si contiene texto/nodos no vacíos. |
| `objectives` | `RichTextDocument \| string \| null` | `courses.objectives` | Contenido enriquecido opcional; solo se renderiza si contiene texto/nodos no vacíos. |
| `intro_video_embed_url` | `string \| null` | `Course::introVideoEmbedUrl()` | URL embebida segura (YouTube/Vimeo HTTPS) generada por `IntroductoryVideo`; `null` si no existe o es inválida. |

## 2. Modelo de Estado del Visor (`CourseViewer.vue`)

- **`hasPresentation` (computed `boolean`)**: Verdadero cuando existe `intro_video_embed_url`, `description` con contenido, u `objectives` con contenido.
- **`showingPresentation` (`Ref<boolean>`)**:
  - Estado inicial al cargar el curso:
    - Si `hasPresentation === true` y **no** hay lecciones completadas: `true` (inicia en el paso de Presentación del curso).
    - Si existe alguna lección completada: `false` (reanuda en la última lección completada, manteniendo la presentación accesible en el temario y mediante `← Anterior` desde la primera lección).
    - Si `hasPresentation === false`: `false` siempre.
- **Relación con `activeLessonIndex`**:
  - Cuando `showingPresentation === true`, el área principal muestra la tarjeta de **Presentación del curso** (video + descripción + objetivos) con botón `Siguiente →` hacia `activeLessonIndex = 0` (si existen lecciones).
  - Cuando `showingPresentation === false` y `activeLessonIndex === 0` y `hasPresentation === true`, `← Anterior` regresa a `showingPresentation = true`.
  - No modifica `course.progress.completed_lessons`, `course.progress.total_lessons` ni `course.progress.percentage`.
