# Feature Specification: Alumnos Inscritos y Exámenes Rendidos por Clase para Docentes

**Feature Branch**: `031-teacher-class-students-exams`  
**Created**: 2026-11-26  
**Status**: Draft  
**Input**: User description: "cuando eres docente puedes ver los alumnos inscritos en la clase, puedes ver los examenes que rindieron"

## Clarifications

### Session 2026-11-26

- Q: Cuando un docente consulta los exámenes rendidos por un alumno de su clase, ¿debe ver únicamente las evaluaciones del curso de esa clase o también las de otros cursos en los que esté matriculado el alumno? → A: Solo las evaluaciones del curso de la clase actual (vista acotada a la clase).
- Q: Cuando un examen permite múltiples intentos y un alumno ha rendido más de uno, ¿qué intentos debe poder ver y revisar el docente? → A: Solo el último intento completado del alumno.
- Q: ¿Cómo deben mostrarse en el listado de la clase los alumnos cuya matrícula fue retirada o inactivada? → A: No existe desmatrícula ni retiro; el estudiante se inscribe al curso que desea y permanece inscrito permanentemente.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Ver alumnos inscritos en una clase asignada (Priority: P1)

Como docente, quiero acceder desde mis clases asignadas al listado de los alumnos inscritos en una clase específica, para conocer quiénes conforman mi grupo y su estado de matrícula y avance general en el curso.

**Why this priority**: Es el punto de partida indispensable: sin poder identificar y listar a los alumnos matriculados en su propia clase, el docente no puede hacer seguimiento académico ni consultar sus evaluaciones.

**Independent Test**: Se puede probar de forma independiente autenticándose como docente, ingresando a la sección de sus clases, seleccionando una clase asignada y verificando que se muestre la lista paginada y filtrable de alumnos matriculados únicamente en esa clase.

**Acceptance Scenarios**:

1. **Given** que el usuario está autenticado con rol docente y tiene al menos una clase asignada, **When** ingresa a la lista de sus clases y selecciona la opción para ver los alumnos de una clase, **Then** el sistema muestra el listado de estudiantes inscritos en esa clase específica con su información de identificación, fecha de inscripción y resumen de avance.
2. **Given** que el docente visualiza el listado de alumnos de su clase, **When** utiliza el buscador por nombre o documento, **Then** el listado se actualiza mostrando únicamente los alumnos inscritos en esa clase que coinciden con la búsqueda aplicada.
3. **Given** que la clase asignada al docente aún no tiene alumnos matriculados, **When** el docente ingresa a ver los alumnos de esa clase, **Then** el sistema muestra un estado vacío claro indicando que aún no hay alumnos inscritos en la clase (distinguiéndolo de cuando una búsqueda no arroja resultados).
4. **Given** que un docente intenta consultar los alumnos de una clase que no tiene asignada, **When** solicita acceder a ese listado, **Then** el sistema deniega el acceso protegiendo la privacidad de los estudiantes de otros grupos.

---

### User Story 2 - Ver exámenes rendidos por los alumnos de la clase (Priority: P2)

Como docente, quiero ver los exámenes que han rendido los alumnos inscritos en mi clase junto con sus calificaciones, estado de aprobación y detalle de respuestas, para evaluar su desempeño y brindar retroalimentación pedagógica.

**Why this priority**: Una vez que el docente visualiza a sus alumnos inscritos, el siguiente valor principal es consultar qué evaluaciones del curso ha rendido cada alumno, qué nota obtuvo y poder revisar sus respuestas.

**Independent Test**: Se puede probar de forma independiente seleccionando un alumno inscrito en una clase del docente (o consultando el resumen de exámenes del alumno dentro de la clase) y verificando que se listen las evaluaciones del curso con sus intentos rendidos, puntajes y acceso al detalle en modo solo lectura.

**Acceptance Scenarios**:

1. **Given** que el docente consulta un alumno inscrito en su clase (desde el listado de alumnos de la clase), **When** visualiza la sección o detalle de evaluaciones del alumno para ese curso, **Then** el sistema muestra los exámenes asociados al curso junto con el estado de cada uno (rendido/completado, en curso o pendiente), el número de intentos, la calificación obtenida y si aprobó o no.
2. **Given** que un alumno ha rendido y completado al menos un intento de un examen del curso, **When** el docente selecciona ver el detalle de ese examen rendido, **Then** el sistema abre la vista de revisión en modo solo lectura mostrando las preguntas, la alternativa marcada por el alumno, si fue correcta o incorrecta y el puntaje obtenido, sin permitir modificar respuestas.
3. **Given** que un alumno inscrito en la clase aún no ha rendido ningún examen del curso, **When** el docente consulta sus exámenes, **Then** el sistema muestra claramente los exámenes disponibles como pendientes o sin intentos registrados, sin generar errores.
4. **Given** que un docente intenta consultar los exámenes de un alumno que no pertenece a ninguna de sus clases asignadas, **When** intenta acceder al detalle o revisión del examen de ese alumno, **Then** el sistema deniega el acceso.

---

### User Story 3 - Resumen de participación en exámenes desde el listado de la clase (Priority: P3)

Como docente, quiero ver de un vistazo en el listado de alumnos de la clase cuántos exámenes ha rendido cada estudiante o su desempeño resumido, para detectar rápidamente quiénes están al día y quiénes tienen evaluaciones pendientes.

**Why this priority**: Mejora la eficiencia del docente al permitirle priorizar a qué alumnos revisar primero sin tener que entrar uno por uno a cada ficha.

**Independent Test**: Se puede probar verificando que cada fila del listado de alumnos de la clase incluya un indicador resumido de exámenes rendidos frente al total de evaluaciones publicadas del curso.

**Acceptance Scenarios**:

1. **Given** que el curso de la clase tiene evaluaciones publicadas, **When** el docente visualiza el listado de alumnos inscritos en la clase, **Then** cada alumno muestra un indicador resumido de exámenes rendidos (por ejemplo, `2 / 3 rendidos` o su calificación promedio/estado) junto al acceso directo para ver sus exámenes.

---

### Edge Cases

- **Permanencia de inscripción**: Los estudiantes se inscriben por sí mismos en la clase/curso y no pueden desmatricularse ni ser retirados posteriormente, por lo que todo alumno inscrito permanece listado sin estados de retiro.
- **Múltiples intentos en un mismo examen**: Si un examen permite más de un intento y el alumno completó varios, el sistema muestra la información y la revisión correspondiente únicamente al último intento completado del alumno.
- **Examen en curso**: Si un alumno inició un examen pero aún no lo envía, el docente debe verlo marcado como "En curso" sin mostrar respuestas finales como calificadas ni permitir que el docente lo envíe o altere.
- **Curso sin evaluaciones publicadas**: Si el curso asociado a la clase no tiene evaluaciones creadas o publicadas, el docente igual puede ver a los alumnos inscritos y el sistema informa que el curso aún no cuenta con evaluaciones publicadas.
- **Docente asignado a nivel de sesión o de clase**: Un docente puede estar asignado directamente a la clase (oferta/grupo) o a sesiones específicas de esa clase; en ambos casos debe reconocerse su vínculo docente con la clase.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST permitir que un docente autenticado acceda desde sus clases asignadas al listado de alumnos inscritos en cada una de esas clases.
- **FR-002**: El listado de alumnos inscritos en una clase MUST mostrar únicamente a los estudiantes inscritos en esa clase específica (oferta/grupo), incluyendo su identificación básica, fecha de inscripción y progreso en el curso.
- **FR-003**: El listado de alumnos de la clase MUST contar con paginación en servidor y búsqueda por texto (nombre, correo o documento), además de distinguir entre estado vacío sin alumnos y sin resultados para la búsqueda aplicada.
- **FR-004**: El sistema MUST restringir el acceso al listado de alumnos de una clase y a sus evaluaciones únicamente a los docentes asignados a esa clase (y a los roles administrativos con permiso global de visualización de estudiantes), denegando el acceso a docentes no asignados.
- **FR-005**: Para cada alumno inscrito en la clase, el docente MUST poder visualizar únicamente la lista de evaluaciones publicadas del curso correspondiente a esa clase (sin exponer evaluaciones ni matrículas de otros cursos), mostrando para cada evaluación su estado respecto al alumno (pendiente, en curso, completado) y, cuando exista un intento completado, los datos de su último intento completado (fecha de envío, calificación obtenida y resultado aprobado/desaprobado cuando aplique).
- **FR-006**: Desde los exámenes rendidos por el alumno, el docente MUST poder abrir la vista de revisión del último intento completado en modo solo lectura para inspeccionar las preguntas, las respuestas marcadas por el alumno y la corrección (correcto/incorrecto y puntaje), sin posibilidad de editar ni enviar respuestas.
- **FR-007**: Cuando un examen se encuentre en estado "En curso" para un alumno, el sistema MUST indicarlo claramente al docente y mantener protegida la integridad del intento en progreso.
- **FR-008**: El listado de alumnos de la clase MUST incluir un resumen de evaluaciones rendidas por cada estudiante respecto al total de evaluaciones publicadas del curso, con acceso directo para consultar sus exámenes.

### Key Entities *(include if feature involves data)*

- **Clase (Oferta de Curso)**: Instancia programada de un curso con grupo, fechas y docentes asignados, a la cual se matriculan los estudiantes.
- **Inscripción en Clase**: Vínculo permanente entre un estudiante y una clase específica generado al inscribirse, que habilita su seguimiento académico.
- **Estudiante**: Usuario matriculado en la clase cuyo progreso en lecciones y desempeño en evaluaciones son consultados por el docente.
- **Evaluación (Examen)**: Instrumento de evaluación publicado dentro del curso asociado a la clase, con puntaje máximo y criterio de aprobación.
- **Intento de Evaluación**: Registro de un examen rendido (o en curso) por un estudiante, que almacena sus respuestas marcadas, estado, fecha de envío y calificación obtenida.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Un docente puede localizar una de sus clases asignadas y visualizar el listado completo de sus alumnos inscritos en menos de 3 clics desde el panel de sus clases.
- **SC-002**: El 100% de los intentos de acceso de un docente a clases o alumnos que no le pertenecen son bloqueados por el sistema sin exponer datos de estudiantes ajenos.
- **SC-003**: Un docente puede identificar qué exámenes rindió un alumno de su clase, su calificación y abrir el detalle de respuestas en modo solo lectura en menos de 15 segundos desde el listado de la clase.
- **SC-004**: El listado de alumnos mantiene tiempos de respuesta fluidos (paginación en servidor) independientemente de si la clase tiene 5 o 500 estudiantes inscritos.

## Assumptions

- Se asume que la asignación de docentes a una clase ya existe en el módulo de programación académica (ya sea como docente de la oferta/grupo o de sus sesiones).
- Se asume que ya existe una vista de revisión de exámenes en modo solo lectura para consultar preguntas y respuestas marcadas de intentos completados (referenciada en `REQ-025` y `REQ-027` del vault de conocimiento), la cual se reutilizará y asegurará para el flujo desde la clase del docente.
- Se asume que las evaluaciones pertenecen al curso asociado a la clase y que el docente de la clase puede ver los intentos de todas las evaluaciones publicadas de ese curso rendidas por los alumnos inscritos en su clase.
- Se asume que el docente únicamente tiene permisos de lectura/consulta sobre la matrícula y los exámenes rendidos de sus alumnos en esta funcionalidad (no matricula ni desmatricula alumnos ni edita calificaciones).
