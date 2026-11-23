# Feature Specification: Constancia de Voluntariado Docente y Encuesta de Experiencia ONG

**Feature Branch**: `021-teacher-volunteer-constancy`  
**Created**: 2026-11-22  
**Status**: Draft  
**Input**: User description: "los docentes no reciben certificados despues de terminar de enseniar un curso, los docentes reciben una constancia por participar en el voluntario dando el curos. Entonces, despues de terminar el curso programado primero el docente debe de respodar unas preguntas sobre la organizacion (ONG), es decir debe haber un modulo para crear estas preguntas son tipo encuensta para saber sobre su experienca, estas encuentas pueden variar con el tiempo por eso es imortante que cuando un docente responda una pregunta se debe guardar una copia de la misma para saber lo que respondio en el tiempo. El Administradar esta facultado de crear estas encuestas. Por otra parte despues de responder la encuesta se debe enviar una solicitud que el admiistrador debe aprobar para que se emita la constancia de voluntariado, es decir debe haber un modulo para el admin donde le llegaran estas solicitudes"

## Clarifications

### Session 2026-11-22

- Q: What should happen when an Administrator rejects a teacher's volunteer constancy request? → A: Teacher sees the rejection reason and can submit a new survey response to create a new request.
- Q: Where should teachers access the NGO experience survey and manage or download their volunteer constancies? → A: A dedicated "Constancias de Voluntariado" page in the teacher menu listing finished scheduled courses and request statuses.
- Q: Which details should be displayed on the issued Volunteer Constancy PDF? → A: NGO name, teacher full name, course name, teaching period dates (start–end), issue date, and verification code.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Administración de Preguntas de Encuesta sobre la ONG (Priority: P1)

El Administrador necesita un módulo para crear, editar, ordenar, activar/desactivar y eliminar preguntas tipo encuesta orientadas a conocer la experiencia del docente voluntario con la organización (ONG) tras dictar un curso programado. Como la encuesta evoluciona con el tiempo, los cambios en las preguntas aplican a futuras respuestas sin alterar ni invalidar el historial de encuestas ya respondidas por docentes.

**Why this priority**: Sin preguntas configuradas por el Administrador no existe encuesta que el docente pueda responder ni respaldo para solicitar la constancia de voluntariado.

**Independent Test**: Se puede probar de forma independiente ingresando como Administrador al módulo de gestión de encuestas de voluntariado, creando preguntas de distintos tipos (texto libre, escala/valoración, selección única/múltiple), reordenándolas, editándolas o desactivándolas, y verificando que solo las preguntas activas queden disponibles para nuevas encuestas.

**Acceptance Scenarios**:

1. **Given** un usuario con rol Administrador en el módulo de encuestas de experiencia ONG, **When** crea una nueva pregunta indicando su enunciado, tipo de respuesta (texto abierto, escala de valoración o selección de opciones), si es obligatoria y sus opciones cuando aplique, **Then** la pregunta queda registrada y disponible en el listado administrable.
2. **Given** un conjunto de preguntas existentes en el módulo de encuestas, **When** el Administrador edita una pregunta, cambia su orden o la desactiva, **Then** los cambios se reflejan únicamente para futuras respuestas y las respuestas históricas previamente enviadas conservan intacta la copia de la pregunta tal como fue respondida.
3. **Given** un usuario sin permisos de administración (por ejemplo, Docente o Estudiante), **When** intenta acceder al módulo de creación o edición de preguntas de encuesta, **Then** el sistema deniega el acceso.

---

### User Story 2 - Respuesta de Encuesta ONG por el Docente y Envío de Solicitud de Constancia (Priority: P1)

Cuando un docente finaliza el dictado de un curso programado (programación académica en estado finalizado), el sistema le permite completar la encuesta de experiencia sobre la ONG. Una vez respondida y enviada la encuesta, el sistema guarda una copia inmutable de cada pregunta junto con la respuesta del docente y genera automáticamente una solicitud de constancia de voluntariado dirigida al Administrador. Los docentes no reciben certificados de curso por enseñar un curso programado; su reconocimiento es exclusivamente esta constancia de voluntariado.

**Why this priority**: Constituye el flujo central del docente: reemplazar el concepto de certificado por constancia de voluntariado condicionada a responder la encuesta con trazabilidad histórica.

**Independent Test**: Se puede probar de forma independiente con un docente asignado a un curso programado finalizado: el docente accede a sus cursos/programaciones finalizadas, completa y envía la encuesta activa, y se verifica que se persiste la copia exacta de cada pregunta junto a su respuesta y se crea una solicitud en estado pendiente.

**Acceptance Scenarios**:

1. **Given** un docente asignado a un curso programado que ha finalizado, **When** consulta dicho curso programado para obtener su reconocimiento, **Then** el sistema no le ofrece emitir un certificado de curso sino iniciar el flujo de **Constancia de Voluntariado**, requiriendo primero responder la encuesta activa sobre la ONG.
2. **Given** un docente asignado a un curso programado que aún está en curso, pendiente o cancelado (no finalizado), **When** intenta responder la encuesta o solicitar la constancia para ese curso programado, **Then** el sistema no habilita el envío hasta que el curso programado haya finalizado.
3. **Given** un docente respondiendo la encuesta de un curso programado finalizado, **When** completa las preguntas obligatorias y envía el formulario, **Then** el sistema guarda una copia íntegra de cada pregunta respondida (enunciado, tipo y opciones vigentes en ese momento) vinculada a su respuesta y crea automáticamente una solicitud de constancia de voluntariado en estado **Pendiente** para ese docente y curso programado.
4. **Given** un docente que ya envió la encuesta y tiene una solicitud pendiente o aprobada para un curso programado específico, **When** vuelve a consultar ese curso programado, **Then** el sistema le muestra el estado actual de su solicitud (pendiente, aprobada o rechazada) e impide duplicar envíos mientras exista una solicitud activa o aprobada.

---

### User Story 3 - Módulo de Aprobación de Solicitudes y Emisión de Constancia de Voluntariado (Priority: P1)

El Administrador cuenta con un módulo dedicado donde recibe las solicitudes de constancia de voluntariado enviadas por los docentes tras responder la encuesta. Desde allí puede revisar los datos del docente, el curso programado dictado, las respuestas históricas de la encuesta (tal como fueron formuladas al momento de responder) y aprobar o rechazar cada solicitud. Al aprobar una solicitud, se emite oficialmente la **Constancia de Voluntariado** en formato descargable para el docente.

**Why this priority**: Cierra el ciclo de negocio: la constancia de voluntariado requiere aprobación explícita del Administrador antes de emitirse.

**Independent Test**: Se puede probar de forma independiente ingresando como Administrador al módulo de solicitudes de constancias, filtrando por estado pendiente, revisando la encuesta respondida por el docente, aprobando la solicitud y verificando que la constancia de voluntariado quede emitida y disponible para descarga por parte del docente y del administrador.

**Acceptance Scenarios**:

1. **Given** una o más solicitudes de constancia de voluntariado enviadas por docentes, **When** el Administrador accede al módulo de solicitudes, **Then** visualiza el listado paginado con filtros (búsqueda por docente/curso y filtro por estado: pendiente, aprobada, rechazada), identificando claramente docente, curso programado, fecha de dictado y fecha de solicitud.
2. **Given** el Administrador inspeccionando una solicitud específica, **When** abre el detalle de la solicitud, **Then** visualiza las preguntas (desde la copia guardada en el tiempo) y las respuestas exactas que dio el docente, incluso si las preguntas maestras de la encuesta fueron modificadas o eliminadas posteriormente.
3. **Given** una solicitud en estado **Pendiente**, **When** el Administrador la aprueba, **Then** el estado cambia a **Aprobada**, se emite la **Constancia de Voluntariado** (con código de verificación, nombre del docente, curso dictado, período/fechas del curso programado y nombre de la ONG) y el docente puede descargar su constancia en formato PDF.
4. **Given** una solicitud en estado **Pendiente**, **When** el Administrador la rechaza indicando un motivo, **Then** el estado cambia a **Rechazada**, no se emite constancia y el docente puede visualizar el motivo del rechazo.

---

### Edge Cases

- ¿Qué ocurre si no existen preguntas activas configuradas por el Administrador cuando un docente termina un curso programado? El sistema debe informar al docente que la encuesta aún no está disponible (o no hay preguntas activas configuradas) y evitar el envío de una solicitud sin encuesta respondida, notificando que contacte a administración.
- ¿Qué ocurre si el Administrador modifica o elimina una pregunta mientras un docente está viendo el formulario antes de enviarlo, o después de que ya lo envió?
  - Después de enviarlo: la copia guardada en la respuesta garantiza inmutabilidad total; el detalle histórico siempre muestra el enunciado y opciones que el docente vio y respondió.
  - Durante el envío: se valida y guarda la copia exacta de las preguntas enviadas que corresponden al conjunto activo en ese instante.
- ¿Qué ocurre si un docente enseña dos cursos programados distintos (por ejemplo, dos ediciones o dos cursos diferentes)? Cada curso programado finalizado genera su propia encuesta y su propia solicitud de constancia de voluntariado de forma independiente.
- ¿Qué ocurre con los cursos donde el docente participa como *estudiante/capacitando* (por ejemplo, cursos de categoría docente como Onboarding o Capacitación)? Esos cursos continúan rigiéndose por su flujo de participación estudiantil; la restricción de no recibir certificado y recibir constancia de voluntariado aplica específicamente cuando el docente *enseña* un curso programado.
- ¿Qué ocurre si una solicitud es rechazada? El docente visualiza el motivo del rechazo y queda habilitado para responder nuevamente la encuesta activa y generar una nueva solicitud, conservando el historial completo de intentos anteriores.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST diferenciar el reconocimiento por **enseñar un curso programado** (que otorga una **Constancia de Voluntariado** previa encuesta y aprobación administrativa) del certificado de participante en cursos tomados como alumno, evitando emitir certificados de curso a docentes por los cursos programados que dictaron.
- **FR-002**: El sistema MUST proveer un módulo exclusivo para el **Administrador** para gestionar preguntas de la encuesta de experiencia sobre la organización (ONG): crear, editar, reordenar, activar/desactivar y eliminar preguntas.
- **FR-003**: Cada pregunta de encuesta MUST soportar al menos título/enunciado, tipo de pregunta (texto abierto, escala de valoración y selección única o múltiple), indicador de obligatoriedad, orden de visualización y estado activo/inactivo.
- **FR-004**: El sistema MUST habilitar el llenado de la encuesta de experiencia ONG únicamente al **docente** asignado a un curso programado que haya alcanzado el estado **Finalizado** y que no cuente con una solicitud en estado `Pendiente` o `Aprobada` para dicho curso programado (permitiendo un nuevo envío si su solicitud anterior fue `Rechazada`).
- **FR-005**: Al momento en que el docente envía sus respuestas de la encuesta, el sistema MUST persistir una **copia inmutable (snapshot)** de cada pregunta respondida (incluyendo su enunciado, tipo y opciones si aplica) asociada a la respuesta del docente, de modo que modificaciones o eliminaciones posteriores en el catálogo de preguntas no alteren el registro histórico.
- **FR-006**: Inmediatamente después de enviar válidamente la encuesta de un curso programado finalizado, el sistema MUST crear automáticamente una **Solicitud de Constancia de Voluntariado** en estado `Pendiente` vinculada al docente, al curso programado y al envío de la encuesta.
- **FR-007**: El sistema MUST proveer un módulo exclusivo para el **Administrador** donde lleguen las solicitudes de constancia de voluntariado, con listado paginado, búsqueda y filtros por estado (`Pendiente`, `Aprobada`, `Rechazada`).
- **FR-008**: Desde el detalle de cada solicitud, el Administrador MUST poder revisar la información del docente, del curso programado dictado y las respuestas completas de la encuesta leídas desde las copias históricas guardadas.
- **FR-009**: El Administrador MUST poder **aprobar** o **rechazar** (registrando motivo de rechazo) una solicitud en estado `Pendiente`. Solo las solicitudes en estado `Pendiente` pueden ser aprobadas o rechazadas.
- **FR-010**: Al aprobar una solicitud, el sistema MUST emitir la **Constancia de Voluntariado** en formato PDF descargable incluyendo: nombre de la organización (ONG Asociación Un Día de Esperanza), nombre completo del docente voluntario, nombre del curso dictado, fechas del período de dictado (inicio y fin), fecha de emisión y un código único de verificación (sin requerir cálculo ni ingreso manual de horas), almacenando el documento y su referencia para descarga posterior.
- **FR-011**: El sistema MUST proveer una vista dedicada de **"Constancias de Voluntariado"** en el menú del docente donde pueda listar sus cursos programados finalizados, completar la encuesta ONG, consultar el estado de sus solicitudes (`Pendiente`, `Aprobada`, `Rechazada` con su motivo) y descargar el archivo PDF de su constancia una vez aprobada.
- **FR-012**: Toda operación de administración de encuestas, aprobación/rechazo de solicitudes y acceso/descarga de constancias MUST validar autorización por rol/permisos en el servidor, impidiendo que un docente apruebe sus propias solicitudes o acceda a encuestas o constancias de otros docentes.

### Key Entities *(include if feature involves data)*

- **Pregunta de Encuesta ONG (`SurveyQuestion`)**: Representa una pregunta configurable por el Administrador para evaluar la experiencia del docente con la organización. Atributos clave: enunciado, tipo de respuesta, opciones (cuando aplica), obligatoriedad, orden, estado activo/inactivo.
- **Envío de Encuesta (`SurveySubmission`)**: Representa la participación de un docente respondiendo la encuesta al finalizar un curso programado específico. Vincula al docente, el curso programado y la fecha de envío.
- **Respuesta con Copia Histórica (`SurveyAnswer`)**: Representa la respuesta individual a una pregunta dentro de un envío. Almacena la referencia opcional a la pregunta origen y una **copia inmutable** de la pregunta al momento de responder (enunciado, tipo, opciones) junto con el valor respondido.
- **Solicitud de Constancia de Voluntariado (`VolunteerConstancyRequest`)**: Representa la solicitud generada tras completar la encuesta para un curso programado finalizado. Atributos clave: docente, curso programado, envío de encuesta asociado, estado (`Pendiente`, `Aprobada`, `Rechazada`), revisor (Administrador), fecha de revisión y motivo de rechazo cuando aplique.
- **Constancia de Voluntariado (`VolunteerConstancy`)**: Representa el documento oficial emitido tras la aprobación de una solicitud. Atributos clave: solicitud asociada, docente, curso programado, código único de verificación, URL/ruta del documento PDF emitido y fecha de emisión.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los cursos programados finalizados dictados por un docente ofrecen exclusivamente el flujo de constancia de voluntariado (previa encuesta y aprobación) y nunca emiten certificados de estudiante por docencia.
- **SC-002**: El 100% de las respuestas de encuesta enviadas conservan de forma íntegra el enunciado y estructura original de cada pregunta ante ediciones o eliminaciones posteriores en el catálogo de preguntas, verificable al consultar solicitudes históricas.
- **SC-003**: Un docente puede completar la encuesta de experiencia ONG y generar su solicitud de constancia en menos de 3 minutos desde que accede a su curso programado finalizado.
- **SC-004**: El Administrador puede revisar las respuestas históricas de una solicitud y aprobarla o rechazarla en menos de 1 minuto desde el módulo de solicitudes, quedando la constancia PDF disponible para descarga inmediata tras la aprobación.
- **SC-005**: El 100% de los intentos no autorizados (docente intentando crear preguntas, aprobar solicitudes o enviar solicitudes sin curso finalizado o sin encuesta respondida) son bloqueados.

## Assumptions

- Un curso programado se considera "terminado" cuando la oferta/programación académica asignada al docente alcanza el estado `Finalizado` (`finished`, ya sea por fecha de fin superada o cierre explícito).
- La encuesta de experiencia sobre la ONG es global (administrada por el Administrador para todos los cursos programados) y se presenta con las preguntas activas vigentes en el momento en que el docente la responde.
- Cada par `(docente, curso programado)` requiere su propia encuesta y genera su propia solicitud de constancia de voluntariado; si un mismo docente enseña dos cursos programados distintos, solicita una constancia por cada uno.
- Si una solicitud es rechazada por el Administrador con un motivo, el docente puede visualizar el motivo del rechazo y, si desea volver a solicitarla, puede completar nuevamente la encuesta para generar una nueva solicitud (conservando la trazabilidad de cada intento).
- El diseño visual del PDF de la **Constancia de Voluntariado** seguirá la identidad institucional de la **Asociación Un Día de Esperanza** (sin usar el texto "Certificado" sino "Constancia de Voluntariado" indicando la participación voluntaria como docente del curso y período dictado).
