# Feature Specification: Aulas sin Cupos y Banner Informativo Post-Encuesta ONG

**Feature Branch**: `025-classrooms-no-capacity-survey-notice`  
**Created**: 2026-11-23  
**Status**: Draft  
**Input**: User description: "en el modulo de gestion para las aulas estas no tienen cupos. Despues de hacer la encuesta para la ONG y solicitar su certificado, debe mostrarse un bannerde alerta indicando que la encuesta no influye en la emision del certificado y es anonima."

## Clarifications

### Session 2026-11-23

- Q: ¿El anonimato de la encuesta ONG implica solo mostrar el banner informativo o también ocultar/desvincular la identidad del docente en las respuestas que revisa el Administrador? → A: Ocultar/desvincular la identidad del docente de las respuestas de la encuesta en la vista de administración (por ejemplo, consultándolas de forma agregada o sin vincularlas al nombre del docente), manteniendo el flujo de aprobación de solicitudes de constancia.
- Q: ¿En qué momento(s) debe mostrarse el banner de alerta sobre anonimato y no influencia de la encuesta ONG? → A: Tanto antes de enviar (en el formulario de la encuesta) como inmediatamente después de enviar la encuesta y solicitar el certificado/constancia (en la vista de redirección tras el envío).

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Gestión de Aulas sin Concepto de Cupos (Priority: P1)

El Administrador gestiona el catálogo de aulas físicas desde el módulo de gestión de aulas sin registrar, visualizar ni validar cupos o capacidad. Las aulas se administran únicamente por su nombre y estado (activa/inactiva), eliminando la noción de límite de cupos tanto en el listado como en el formulario de creación/edición y en las vistas que seleccionan aulas.

**Why this priority**: Elimina una restricción y dato innecesario del modelo operativo actual de la ONG, simplificando la gestión de aulas y evitando confusión en la programación académica.

**Independent Test**: Se puede probar de forma independiente ingresando al módulo de gestión de aulas, creando y editando un aula, y verificando que no existe campo, columna ni etiqueta de cupos/capacidad en el listado, en el formulario ni en los selectores de aula.

**Acceptance Scenarios**:

1. **Given** un usuario autorizado en el módulo de gestión de aulas, **When** visualiza el listado de aulas, **Then** la tabla muestra únicamente la identificación del aula (nombre), su estado (activa/inactiva) y las acciones disponibles, sin columna de cupos ni capacidad.
2. **Given** un usuario autorizado creando o editando un aula, **When** abre el formulario de gestión de aula, **Then** solo se solicitan los datos vigentes del aula (nombre y estado activo) sin ningún campo para ingresar cupos o capacidad.
3. **Given** un usuario programando una sesión presencial en un aula, **When** despliega o consulta el aula asignada, **Then** el nombre del aula se muestra sin referencias a cantidad de cupos.

---

### User Story 2 - Banner Informativo Tras Enviar Encuesta ONG y Solicitar Certificado/Constancia (Priority: P1)

Cuando un usuario completa la encuesta de experiencia para la ONG y envía su solicitud de certificado/constancia de voluntariado, el sistema muestra de forma visible un banner de alerta informándole que sus respuestas de la encuesta son anónimas y no influyen en la emisión ni aprobación de su certificado/constancia.

**Why this priority**: Brinda transparencia y tranquilidad psicológica al participante justo después de enviar su evaluación sobre la ONG, incentivando respuestas honestas sin temor a represalias sobre su reconocimiento.

**Independent Test**: Se puede probar de forma independiente completando la encuesta de experiencia ONG para un curso finalizado, enviando la solicitud de certificado/constancia y verificando que inmediatamente después se muestre el banner de alerta con el mensaje de anonimato y no influencia en la emisión.

**Acceptance Scenarios**:

1. **Given** un docente/participante que accede al formulario de la encuesta ONG para un curso finalizado, **When** visualiza la encuesta antes de enviarla, **Then** ve un aviso/banner visible indicando que la encuesta es anónima y no influye en la emisión del certificado/constancia.
2. **Given** un docente/participante que ha completado todas las preguntas obligatorias de la encuesta ONG para un curso finalizado, **When** envía la encuesta y solicita su certificado/constancia, **Then** el sistema registra la solicitud y muestra de inmediato en la vista de destino un banner de alerta visible indicando que la encuesta es anónima y no influye en la emisión del certificado/constancia.
3. **Given** el banner de alerta mostrado antes y después de enviar la encuesta y solicitar el certificado/constancia, **When** el usuario lo visualiza, **Then** el mensaje comunica de forma clara e inequívoca ambos puntos: (a) la encuesta no influye en la emisión del certificado/constancia y (b) la encuesta es anónima.

---

### Edge Cases

- ¿Qué ocurre con las aulas ya existentes en el sistema que pudieran tener un valor previo de capacidad/cupos registrado? El sistema deja de mostrar, exigir o considerar dicho valor en la gestión de aulas y en la programación académica, sin afectar el funcionamiento de las aulas activas ni sus programaciones existentes.
- ¿Qué ocurre si el usuario recarga la página después de haber visto el banner post-envío o si accede directamente al listado sin haber acabado de enviar una encuesta? El banner post-envío se muestra únicamente tras completar el envío de la encuesta y la redirección inmediata; en visitas posteriores al listado no se vuelve a mostrar, aunque el aviso sigue visible dentro del formulario de encuesta cuando corresponda responder una nueva encuesta.
- ¿Qué ocurre si el envío de la encuesta falla por validación (por ejemplo, falta una pregunta obligatoria)? No se envía la solicitud ni se muestra el banner de confirmación post-encuesta; en su lugar se muestran los errores de validación correspondientes.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El módulo de gestión de aulas MUST NOT solicitar, mostrar ni requerir el campo de cupos o capacidad al listar, crear o editar aulas.
- **FR-002**: Cualquier selector o visualización de aulas en la plataforma (como la asignación de aulas en programación académica) MUST mostrar el nombre del aula sin etiquetas ni referencias a cupos o capacidad.
- **FR-003**: Las operaciones de creación y actualización de aulas MUST completarse válidamente enviando únicamente el nombre y el estado activo/inactivo del aula, sin depender de ningún valor de capacidad.
- **FR-004**: El sistema MUST mostrar un banner de alerta destacado tanto en el formulario de la encuesta ONG (antes de enviar) como inmediatamente después de que el usuario complete la encuesta y envíe la solicitud de su certificado/constancia (en la vista de redirección posterior al envío).
- **FR-005**: El banner de alerta MUST comunicar explícitamente que la encuesta es anónima y que sus respuestas no influyen en la emisión del certificado/constancia.
- **FR-006**: El sistema MUST ocultar y desvincular la identidad del docente respecto a sus respuestas de la encuesta ONG en las vistas de administración (por ejemplo, presentando las respuestas de forma anónima/agregada o sin asociarlas al nombre del docente en el detalle de la solicitud), manteniendo intacto el flujo administrativo de aprobación o rechazo de solicitudes de constancia.

### Key Entities *(include if feature involves data)*

- **Aula (`Classroom`)**: Espacio físico utilizado para dictar cursos presenciales. Sus atributos vigentes en gestión son únicamente nombre y estado de activación (sin atributo funcional de cupos/capacidad).
- **Encuesta ONG y Solicitud de Constancia/Certificado (`VolunteerSurveySubmission` / `VolunteerConstancyRequest`)**: Registro de respuestas de experiencia sobre la ONG vinculado a la solicitud de reconocimiento del participante tras finalizar un curso.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de las pantallas del módulo de gestión de aulas y selectores de aula operan sin campos, columnas ni etiquetas de cupos o capacidad.
- **SC-002**: El Administrador puede crear o editar un aula completando únicamente nombre y estado en menos de 20 segundos sin errores de validación por capacidad.
- **SC-003**: El 100% de los envíos exitosos de encuesta ONG con solicitud de certificado/constancia muestran inmediatamente el banner de alerta de anonimato y no influencia en la emisión.
- **SC-004**: El mensaje del banner es legible, accesible y transmite claramente ambos conceptos (anonimato de la encuesta y no influencia en la emisión del reconocimiento) en una sola lectura sin ambigüedades.

## Assumptions

- La gestión de aulas se refiere al submódulo de administración de aulas dentro de Programación Académica (`/scheduling/classrooms`) y a las referencias de aulas mostradas en el calendario/modal de programación (`/scheduling`).
- El término "certificado" mencionado en el flujo de encuesta ONG corresponde al flujo vigente de solicitud de Constancia de Voluntariado tras finalizar un curso programado (definido previamente en `specs/021-teacher-volunteer-constancy`).
- Los datos históricos de capacidad almacenados previamente en base de datos, si existieran, pueden ignorarse o mantenerse sin exposición en la interfaz para no romper registros existentes.
