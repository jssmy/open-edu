# Feature Specification: Horas en Constancia, Exportación CSV Versionada, Copia de Cursos y Sesiones por Rango

**Feature Branch**: `029-volunteering-hours-csv-copy-scheduling`  
**Created**: 2026-11-23  
**Status**: Draft  
**Input**: User description: "en las constancias de voluntariado debe agregarse la cantidad de horas que se hizo esto se calcula proque en la programacion se agrega. En el admin se debe poder expotar las respuestas en csv, al exportar debe poder identificarse la version de la encuests que es, la version esta conformad por ddmmyyyy-v1, es decir que en un mes pueden hacerse varios cambios por eso se genera el v12,3,44,4,.... El admin puede crear copias de un curso que ya existe, pero no debe tener el mismo nombre, al hacer la copia se duplican su contenido. En la programacion academica la fecha de inicio y fin deben ser calculados segun la programacion de las sesiones, es decir este input esta inhibitado y solo debe ser un label. Sesiones individuales programadas se debe tener la opcion de seleccionar un rango de fecha en el cual se crear todas las secciones durante ese rango se debe mostrar el dia que cae para que el administrado pueda eliminar el dia que no se llevara el taller"

## Clarifications

### Session 2026-11-23

- Q1: ¿Cuándo se reinicia o cómo incrementa el sufijo `vN` en el formato `ddmmyyyy-vN`? → A: Se reinicia en `v1` cada **mes** (`mmyyyy`), por ejemplo `23112026-v1`, `25112026-v2`, y al iniciar un nuevo mes vuelve a `v1` (`01122026-v1`).
- Q2: Al elegir un rango de fechas para crear sesiones individuales, ¿cómo debe funcionar la generación? → A: Genera sesiones para todos los días del rango con hora inicio/fin común (editable por sesión) y muestra el día de la semana de cada fecha para que el administrador elimine los días en que no se dictará el taller.
- Q3: Al exportar las respuestas de la encuesta ONG en CSV, ¿qué estructura de filas debe tener el archivo para manejar distintas versiones (`ddmmyyyy-vN`)? → A: Una fila por cada pregunta respondida (`código_envío`, `versión_encuesta`, `fecha_envío`, `pregunta`, `respuesta`), manteniendo compatibilidad entre distintas versiones.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Cálculo de Horas Dictadas en Constancias de Voluntariado (Priority: P1)

Cuando un docente dicta un curso/taller programado, la cantidad total de horas de voluntariado se calcula automáticamente sumando la duración de las sesiones programadas de ese taller en la Programación Académica. Al aprobarse y emitirse la **Constancia de Voluntariado** (y en su vista de detalle/descarga), el documento oficial muestra claramente la **cantidad total de horas** realizadas.

**Why this priority**: Aporta el dato clave requerido en las constancias de voluntariado (horas efectivas dictadas) sin exigir ingreso manual por parte del administrador o del docente.

**Independent Test**: Programar un taller con varias sesiones individuales (por ejemplo, 3 sesiones de 2 horas cada una = 6 horas totales), completar el flujo de encuesta y aprobación de constancia, y verificar que la constancia generada y su PDF muestren `6 horas` (o el total exacto calculado).

**Acceptance Scenarios**:

1. **Given** un curso programado que tiene sesiones individuales con hora de inicio y hora de fin, **When** se consulta su resumen o se solicita/emite la Constancia de Voluntariado del docente, **Then** el sistema calcula automáticamente el total de horas sumando la duración de todas las sesiones programadas de ese taller.
2. **Given** una solicitud de Constancia de Voluntariado aprobada por el Administrador, **When** se genera el documento PDF de la constancia, **Then** el PDF incluye de forma visible la cantidad total de horas dictadas por el docente voluntario.

---

### User Story 2 - Fechas de Inicio/Fin Calculadas y Generación de Sesiones por Rango en Programación Académica (Priority: P1)

En la Programación Académica, el administrador ya no ingresa manualmente la fecha de inicio ni la fecha de fin del curso programado: ambos campos permanecen deshabilitados/inhibidos (mostrados únicamente como etiqueta de solo lectura) y se calculan automáticamente a partir de la primera y última fecha de las sesiones programadas. Además, en la sección de **Sesiones individuales programadas**, el administrador puede seleccionar un **rango de fechas** para generar automáticamente todas las sesiones dentro de ese rango, visualizando el **día de la semana** en que cae cada sesión para poder eliminar fácilmente los días en los que no se dictará el taller.

**Why this priority**: Elimina inconsistencias entre las fechas generales del curso programado y sus sesiones reales, y agiliza drásticamente la creación de calendarios de talleres sin cargar días manualmente uno por uno.

**Independent Test**: Abrir el formulario de programación académica, verificar que Fecha de Inicio y Fecha de Fin se muestran solo como etiqueta calculada (no editables), seleccionar un rango de fechas con horario en Sesiones individuales programadas, verificar que se listan las sesiones con su día de la semana (ej. Lunes, Martes...), eliminar los días que no aplican y guardar verificando que Fecha de Inicio y Fecha de Fin reflejan la primera y última sesión restante.

**Acceptance Scenarios**:

1. **Given** un administrador en el formulario de Programación Académica, **When** visualiza los campos de fecha de inicio y fecha de fin de la programación, **Then** ambos campos están inhibidos (no editables, mostrados como etiqueta informativa) y su valor se actualiza automáticamente con la fecha mínima y máxima de las sesiones programadas.
2. **Given** un administrador configurando **Sesiones individuales programadas**, **When** selecciona un rango de fechas (fecha desde – fecha hasta) y una hora de inicio/fin común (editable posteriormente por sesión), **Then** el sistema genera la lista de sesiones para todos los días dentro del rango mostrando claramente la fecha y el **día de la semana** en que cae cada sesión para que pueda eliminar los días que no aplican.
3. **Given** la lista de sesiones individuales generadas o existentes, **When** el administrador elimina una o varias sesiones correspondientes a días en los que no se dictará el taller, **Then** esas sesiones se remueven de la lista y las etiquetas calculadas de fecha de inicio, fecha de fin y total de horas se recalculan de inmediato.

---

### User Story 3 - Exportación CSV de Respuestas de Encuesta ONG con Versión `ddmmyyyy-vN` (Priority: P2)

Desde el módulo administrativo de encuestas de experiencia ONG, el administrador puede exportar todas las respuestas registradas en un archivo **CSV**. Cada cambio realizado en la configuración de preguntas de la encuesta genera una nueva versión identificada con el formato `ddmmyyyy-vN` (reiniciando `vN` en `v1` cada mes, por ejemplo `23112026-v1`, `25112026-v2` y `01122026-v1` al cambiar de mes), de modo que al exportar el CSV cada fila/respuesta permite identificar exactamente a qué versión de la encuesta corresponde.

**Why this priority**: Permite al equipo de la ONG analizar cuantitativa y cualitativamente las respuestas históricas en hojas de cálculo distinguiendo con precisión la versión vigente cuando el docente respondió.

**Independent Test**: Realizar dos cambios en las preguntas de la encuesta generando versiones distintas (`ddmmyyyy-v1`, `ddmmyyyy-v2`), registrar respuestas de docentes en ambas versiones, exportar el CSV desde el módulo admin y verificar que el archivo descargado incluye la columna de versión de encuesta con el formato `ddmmyyyy-vN` correspondiente a cada respuesta.

**Acceptance Scenarios**:

1. **Given** un administrador modificando la encuesta de experiencia ONG (crear, editar, activar/desactivar, reordenar o eliminar preguntas), **When** guarda un cambio, **Then** el sistema registra una nueva versión de encuesta con el formato `ddmmyyyy-vN` incrementando el número de versión.
2. **Given** un docente respondiendo la encuesta ONG, **When** envía sus respuestas, **Then** el envío queda asociado a la versión `ddmmyyyy-vN` vigente en ese momento.
3. **Given** un administrador en la vista de respuestas de encuesta ONG, **When** hace clic en **Exportar CSV**, **Then** el sistema descarga un archivo `.csv` con una fila por cada pregunta respondida (`código_envío`, `versión_encuesta` con formato `ddmmyyyy-vN`, `fecha_envío`, `pregunta` y `respuesta`), respetando el anonimato del docente.

---

### User Story 4 - Copiar / Duplicar un Curso Existente con Nombre Distinto (Priority: P2)

El administrador puede crear una copia de cualquier curso existente (en borrador o publicado). El sistema exige que la copia tenga un **nombre distinto** al del curso original (y no duplicado en el catálogo) y duplica todo el contenido del curso (metadatos, unidades, lecciones y evaluaciones con sus preguntas), dejando el nuevo curso listo para editarse en estado borrador.

**Why this priority**: Permite reutilizar cursos publicados (que son inmutables tras publicarse) o crear nuevas ediciones de talleres sin volver a cargar manualmente todas las unidades, lecciones y exámenes.

**Independent Test**: Seleccionar un curso existente con unidades, lecciones y evaluaciones, ejecutar la acción de **Copiar curso**, intentar usar el mismo nombre (verificando rechazo) e ingresar un nombre nuevo único; verificar que se crea un nuevo curso en borrador con todo el contenido duplicado de forma independiente.

**Acceptance Scenarios**:

1. **Given** un administrador en el catálogo o detalle de un curso existente, **When** selecciona la opción **Copiar curso** e ingresa un nuevo nombre distinto y único, **Then** el sistema crea un nuevo curso en estado borrador duplicando descripción, objetivos, configuración, unidades, lecciones y evaluaciones del curso origen.
2. **Given** un administrador intentando copiar un curso, **When** ingresa exactamente el mismo nombre del curso original (o de otro curso existente), **Then** el sistema rechaza la operación indicando que el nombre de la copia debe ser distinto.
3. **Given** un curso copiado exitosamente, **When** el administrador edita o elimina unidades/lecciones de la copia, **Then** el curso original permanece completamente intacto sin verse afectado.

---

### Edge Cases

- ¿Qué ocurre si en Programación Académica se eliminan todas las sesiones individuales generadas? Las etiquetas de fecha de inicio y fecha de fin muestran un estado vacío/sin fechas definidas y no se permite guardar una programación sin al menos una sesión válida.
- ¿Qué ocurre si un rango de fechas tiene la fecha final anterior a la fecha inicial? El sistema valida y rechaza el rango con un mensaje claro sin generar sesiones.
- ¿Qué ocurre si se exporta el CSV cuando no hay respuestas registradas todavía? El sistema descarga un CSV válido con únicamente la fila de encabezados (o informa que no hay datos para exportar sin error de servidor).
- ¿Qué ocurre con las respuestas de encuesta registradas antes de implementar el versionado `ddmmyyyy-vN`? Conservan un valor de versión por defecto o derivado de su fecha de envío para que el CSV nunca falle ni quede inconsistente.
- ¿Qué ocurre si un curso copiado tenía imagen de portada o archivos adjuntos? Se conserva la referencia o copia segura sin romper el curso original si uno de los dos se elimina posteriormente.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST calcular automáticamente la cantidad total de horas dictadas de un curso programado sumando la duración (hora fin menos hora inicio) de todas sus sesiones individuales programadas.
- **FR-002**: El sistema MUST incluir y mostrar la cantidad total de horas calculadas en la **Constancia de Voluntariado** (tanto en el resumen de solicitud/constancia como en el documento PDF emitido).
- **FR-003**: En el formulario de Programación Académica, los campos de fecha de inicio y fecha de fin MUST permanecer inhibidos (solo lectura / etiqueta informativa) y calcularse automáticamente como la fecha mínima y máxima de las sesiones programadas.
- **FR-004**: En la sección de sesiones individuales de Programación Académica, el sistema MUST permitir seleccionar un rango de fechas para generar automáticamente todas las sesiones dentro del rango, mostrando en cada sesión la fecha y el **día de la semana** correspondiente, y permitiendo al administrador eliminar cualquier día/sesión en que no se dictará el taller.
- **FR-005**: El sistema MUST mantener un identificador de versión de la encuesta de experiencia ONG con formato `ddmmyyyy-vN` (incrementando `vN` dentro del mismo mes y reiniciando en `v1` al iniciar un nuevo mes) y asociar cada envío de encuesta a la versión vigente al momento de responder.
- **FR-006**: El módulo administrativo de encuestas ONG MUST permitir exportar las respuestas registradas en formato **CSV**, generando una fila por cada pregunta respondida con las columnas: `código_envío`, `versión_encuesta` (`ddmmyyyy-vN`), `fecha_envío`, `pregunta` y `respuesta` (sin exponer la identidad del docente).
- **FR-007**: El sistema MUST permitir al administrador crear copias de un curso existente (en cualquier estado), validando que el nuevo curso tenga un **nombre distinto** al original y único, duplicando su contenido completo (datos del curso, unidades, lecciones y evaluaciones) en un nuevo curso en estado borrador.

### Key Entities *(include if feature involves data)*

- **Sesión Programada (`CourseSession`)**: Sesión individual con fecha, día de la semana, hora de inicio y hora de fin; determina las fechas de inicio/fin de la programación y aporta su duración al cálculo total de horas.
- **Constancia de Voluntariado (`VolunteerConstancy`)**: Incorpora el total de horas dictadas calculado desde las sesiones del taller programado.
- **Versión de Encuesta (`SurveyVersion`)**: Identificador `ddmmyyyy-vN` que marca cada iteración de cambios en la encuesta ONG y se vincula a cada `SurveySubmission`.
- **Copia de Curso (`Course`)**: Nuevo registro de curso en borrador creado a partir de un curso origen con nombre diferente y contenido duplicado de forma independiente.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de las Constancias de Voluntariado emitidas muestran la cantidad exacta de horas calculadas a partir de las sesiones programadas del taller.
- **SC-002**: El 100% de las programaciones académicas calculan automáticamente su fecha de inicio y fin a partir de sus sesiones sin permitir edición manual directa de esos dos campos.
- **SC-003**: Un administrador puede generar un calendario de sesiones desde un rango de fechas, identificar el día de la semana de cada sesión y descartar días no laborables en menos de 1 minuto.
- **SC-004**: El 100% de los archivos CSV exportados de respuestas de encuesta incluyen la versión `ddmmyyyy-vN` correcta para cada envío histórico.
- **SC-005**: El 100% de las copias de cursos creadas por el administrador tienen un nombre distinto al original y duplican íntegramente unidades, lecciones y evaluaciones sin alterar el curso origen.

## Assumptions

- Las sesiones individuales de una programación académica ya cuentan con fecha, hora de inicio y hora de fin, por lo que la duración de cada sesión es `hora_fin - hora_inicio` expresada en horas (con decimales si aplica, por ejemplo `1.5 h` o formato legible equivalente).
- En la exportación CSV de respuestas de encuesta se mantiene el criterio de anonimato del docente definido en `specs/025-classrooms-no-capacity-survey-notice` (sin exponer identidad del docente junto a sus respuestas).
- La copia de un curso inicia siempre en estado `draft` (borrador) para que el administrador pueda revisarlo o ajustarlo antes de publicarlo.
