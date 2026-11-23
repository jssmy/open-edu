# Contract: Inertia Props para `Study/CourseViewer`

**Feature**: `023-course-presentation-visibility` | **Date**: 2026-11-23

## Endpoints / Rutas que renderizan `Study/CourseViewer`

1. **Estudiantes y Docentes en autoestudio**: `GET /courses/{course}/study` (`StudyController@show`)
2. **Docentes en clase programada (proyección)**: `GET /my/classes/{offering}/viewer` (`TeacherClassController@viewer`)

## Payload `course` (campos relevantes a presentación)

```ts
interface CoursePresentationProps {
    description: RichTextDocument | string | null;
    objectives: RichTextDocument | string | null;
    intro_video_embed_url: string | null;
}
```

### Garantías del Servidor
- `description` y `objectives` provienen de `EloquentProgressRepository::courseStudyData()` dentro de `GetCourseProgress`.
- `intro_video_embed_url` es calculado mediante `$course->introVideoEmbedUrl()` (solo URLs HTTPS válidas de YouTube o Vimeo; en caso contrario `null`).
- Autorización:
  - `StudyController@show` aplica `CoursePolicy::study` (requiere matrícula activa o acceso autorizado).
  - `TeacherClassController@viewer` aplica `CourseOfferingPolicy::viewOwn` (requiere ser docente asignado a la oferta o administrador).

### Invariantes de UI en `Study/CourseViewer`
- Cuando `hasPresentation` es `true`:
  - El temario lateral incluye en primera posición el botón **"Presentación del curso"** antes de las unidades.
  - Si no hay lecciones completadas, el visor abre inicialmente en **"Presentación del curso"**.
  - Si ya hay lecciones completadas, el visor abre en la última lección completada y permite volver a **"Presentación del curso"** en 1 clic desde el temario o navegando hacia atrás desde la lección 1.
  - En cursos finalizados (`isReadOnly` / `is_finished`) y en cursos sin lecciones (`units` sin lecciones), la presentación sigue siendo visible en modo lectura.
- Cuando `hasPresentation` es `false`:
  - No se muestra el ítem **"Presentación del curso"** en el temario ni el paso inicial.
