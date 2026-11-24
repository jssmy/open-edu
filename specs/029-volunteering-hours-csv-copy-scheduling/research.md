# Research: Horas en Constancia, Exportación CSV Versionada, Copia de Cursos y Sesiones por Rango

**Feature**: `029-volunteering-hours-csv-copy-scheduling` | **Date**: 2026-11-23

## 1. Cálculo de Horas de Voluntariado desde Sesiones Programadas

- **Decision**: Calcular las horas totales sumando la duración (`ends_at - starts_at` en minutos / 60) de todas las sesiones no canceladas (`status !== 'cancelled'`) del `CourseOffering`, persistir `total_hours` (`decimal(6,2)`) en `volunteer_constancies` al aprobar la solicitud y renderizarlo en `VolunteerConstancyPdfGenerator`.
- **Rationale**: Cada `CourseSession` ya registra `starts_at` y `ends_at` (`HH:MM`). Calcularlo desde las sesiones evita entrada manual duplicada y garantiza consistencia exacta entre programación académica y constancia emitida.
- **Alternatives considered**: Agregar un campo manual de horas en la oferta o en la solicitud de constancia. Rechazado porque contradice el requerimiento (*"esto se calcula porque en la programación se agrega"*).

## 2. Fechas Calculadas y Generación de Sesiones por Rango en Programación Académica

- **Decision**:
  - En `SaveSchedule` (`app/Modules/Scheduling/Application/SaveSchedule.php`) y `SaveScheduleRequest`, derivar `starts_on = min(session_date)` y `ends_on = max(session_date)` directamente de las sesiones enviadas.
  - En `resources/js/pages/Scheduling/Index.vue`, inhibir los inputs de `starts_on` y `ends_on` mostrándolos como etiquetas informativas calculadas en tiempo real desde `form.sessions`.
  - En la sección **Sesiones individuales programadas** de `Scheduling/Index.vue`, agregar un generador por rango de fechas (`fecha_inicio`, `fecha_fin`, `hora_inicio`, `hora_fin`) que crea una sesión por cada día del rango, muestra el **día de la semana** en español (`Lunes`, `Martes`, etc.) junto a cada sesión y permite eliminar cualquier día antes de guardar.
- **Rationale**: Mantiene una única fuente de verdad (las sesiones) para el rango temporal de la oferta y reutiliza el flujo de guardado existente (`SaveSchedule`).
- **Alternatives considered**: Crear un endpoint separado para generar sesiones en servidor antes de guardar. Rechazado por YAGNI/KISS: generar la lista en cliente dentro del formulario y validarla en servidor al guardar es inmediato y permite al administrador eliminar días no laborables sin llamadas intermedias.

## 3. Versionado de Encuesta `ddmmyyyy-vN` y Exportación CSV

- **Decision**:
  - Crear la tabla `survey_versions` (`version_code`, `month_key` `mmyyyy`, `sequence`, `created_at`) y la columna `survey_version` en `survey_submissions`.
  - Cada mutación administrativa de preguntas (`SaveSurveyQuestion`, `ToggleSurveyQuestionStatus`, `ReorderSurveyQuestions`, `DeleteSurveyQuestion`) genera la siguiente versión del mes actual (`now()->format('dmY') . '-v' . $nextSeq`, reiniciando `sequence` en `1` al cambiar de mes `mmyyyy`).
  - `SubmitVolunteerSurvey` asocia la versión vigente al envío (`survey_submissions.survey_version`).
  - `GET /admin/volunteering/responses/export` transmite un CSV UTF-8 (con BOM) de una fila por respuesta (`código_envío`, `versión_encuesta`, `fecha_envío`, `pregunta`, `respuesta`), sin datos de identidad del docente.
- **Rationale**: Usar una tabla dedicada `survey_versions` garantiza atomicidad ante cambios concurrentes y reinicio mensual exacto (`mmyyyy`). El formato normalizado (una fila por pregunta respondida) permite exportar encuestas de distintas versiones sin columnas rotas.
- **Alternatives considered**: Calcular la versión dinámicamente contando cambios en logs de auditoría. Rechazado porque es frágil y lento frente a una columna/tabla dedicada.

## 4. Copia / Duplicación de Cursos Existentes

- **Decision**: Implementar el caso de uso `CopyCourse` (`POST /courses/{course}/copy`) protegido por `courses.manage`. Valida que el nuevo nombre sea obligatorio, único (case-insensitive) y distinto al del curso original; duplica en transacción el curso en estado `draft` (incluyendo portada copiada en storage si existe), sus `Unit`s, `Lesson`s, y `Assessment`s (en borrador) con sus `Question`s y `Choice`s.
- **Rationale**: Permite reutilizar cursos publicados (inmutables tras `028`) de forma segura e independiente.
- **Alternatives considered**: Permitir editar cursos publicados o clonar solo unidades sin evaluaciones. Rechazado porque el requerimiento especifica duplicar el contenido completo con un nombre distinto.
