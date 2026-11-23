# Feature Specification: Eliminación de Categorías y Matrícula Administrativa con Automatrícula vía Programación Académica

**Feature Branch**: `022-direct-scheduled-courses`

**Created**: 2026-11-23

**Status**: Ready for Planning

**Input**: User description: "no debe existir las categorias y no debe existir el proceso de matricula, los cursos deben estar disponibles luego publicarla en la programacion academica"

## Clarifications

### Session 2026-11-23

- Q: Al eliminar las categorías, ¿qué participantes deben poder acceder a los cursos publicados y cómo se determina su audiencia? → A: Los cursos están sujetos directamente a los roles del sistema (sin categorías intermedias); al crear o editar un curso se define directamente el rol destinatario.
- Q: Sin proceso de matrícula administrativa, ¿cómo visualiza y accede el estudiante a los cursos y a sus sesiones en el calendario de horarios? → A: Los estudiantes se automatriculan directamente eligiendo el curso y grupo/horario disponible luego de publicarse en Programación Académica; se muestra su horario en calendario y el sistema valida que no exista cruce de horarios con sus otros cursos tomados.
- Q: Al eliminar el proceso de matrícula administrativa, ¿qué debe hacerse con el campo de capacidad/cupos en Programación Académica y con los reportes o vistas de matrícula? → A: Opción A: No existen cupos máximos ni contadores de vacantes; se eliminan por completo los cupos máximos, el módulo de matrícula administrativa y el reporte de matrículas, manteniendo únicamente reportes de progreso y resultados.
- Q: ¿Los cursos dirigidos a roles distintos de Estudiante (por ejemplo, `docente`) también deben publicarse en Programación Académica para quedar disponibles, o solo los cursos de Estudiante pasan por Programación Académica? → A: Solo los cursos dirigidos al rol `estudiante` pasan por Programación Académica para quedar disponibles; los cursos dirigidos a otros roles (como `docente`) quedan disponibles para su rol apenas se publica el curso.
- Q: ¿En qué vista debe el estudiante explorar los cursos publicados para automatricularse, ver su horario en calendario y, en su caso, desinscribirse? → A: En **Mis Clases**, el estudiante ve su calendario de horarios y los cursos/grupos publicados disponibles para automatricularse y desinscribirse libremente.
- Q: ¿Puede un estudiante automatricularse en más de un grupo (programación académica) del mismo curso al mismo tiempo, o debe permitirse solo un grupo activo por curso? → A: Máximo un grupo activo por curso; para cambiar de horario, el estudiante debe desinscribirse de su grupo actual y automatricularse en el nuevo.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Eliminación de Categorías y Asignación Directa de Rol al Curso (Priority: P1)

Como administrador de la plataforma educativa,
quiero crear, editar, buscar y visualizar cursos asignando directamente el rol destinatario sin tener que gestionar ni asignar categorías,
para que el catálogo y la gestión de cursos sean más simples y directos sin clasificaciones innecesarias.

**Why this priority**: Elimina una entidad y flujo completos que complican la creación y visualización de cursos, conservando el control de acceso por rol directamente en el curso.

**Independent Test**: Acceder al módulo de gestión de cursos, crear y editar un curso seleccionando su rol destinatario sin seleccionar categoría, y verificar que no existan botones, modales, filtros ni etiquetas de categoría en el listado ni en las tarjetas de curso.

**Acceptance Scenarios**:

1. **Given** un administrador en el listado de cursos o en el formulario de creación/edición de un curso, **When** visualiza la interfaz y los campos disponibles, **Then** no existe ningún selector, filtro, botón de creación, modal ni etiqueta de categoría, y en su lugar selecciona directamente el **rol destinatario** del curso.
2. **Given** un administrador creando un nuevo curso con sus datos básicos (nombre, descripción, rol destinatario y configuración de certificado), **When** guarda el curso, **Then** el curso se registra correctamente sin requerir categoría y se muestra en el catálogo sin etiquetas de categoría en su tarjeta.
3. **Given** un usuario con un rol específico (por ejemplo, estudiante o docente) consultando los cursos disponibles, **When** visualiza el catálogo, **Then** únicamente visualiza los cursos correspondientes a su rol sin ninguna referencia visual ni funcional a categorías.

---

### User Story 2 - Eliminación del Proceso de Matrícula Administrativa y Cupos Máximos (Priority: P1)

Como administrador de la plataforma,
quiero que no exista el módulo ni el proceso de matrícula administrativa, ni límites de cupos máximos ni reportes de matrícula,
para eliminar la carga operativa de inscribir manualmente a los estudiantes y evitar restricciones artificiales de vacantes.

**Why this priority**: Suprime el módulo administrativo de matrícula y los controles de cupos que ya no aplican al nuevo flujo autogestionado.

**Independent Test**: Verificar que el módulo de Matrícula y el reporte de matrículas no aparecen en la navegación ni son accesibles, y que en Programación Académica no existe campo ni validación de cupo máximo o vacantes.

**Acceptance Scenarios**:

1. **Given** un usuario con rol administrativo autenticado en el sistema, **When** revisa el menú de navegación, los accesos de gestión y la sección de reportes, **Then** no existe el módulo de Matrícula, no existen acciones administrativas para matricular o desmatricular estudiantes ni existe el reporte de matrículas (manteniéndose los reportes de progreso y resultados).
2. **Given** un administrador creando o editando una programación académica de un curso, **When** completa los datos del grupo/oferta, **Then** no existe campo de capacidad/cupo máximo ni contadores de vacantes en ningún listado, tarjeta o modal.

---

### User Story 3 - Disponibilidad vía Programación Académica y Automatrícula del Estudiante con Horario y Validación de Cruces (Priority: P1)

Como estudiante (o participante según su rol),
quiero que los cursos estén disponibles únicamente después de publicarse en Programación Académica para poder elegirlos y automatricularme viendo mi horario en calendario y validando que no exista cruce de horarios,
para organizar mis estudios de forma autónoma con certeza de disponibilidad y sin conflictos entre sesiones.

**Why this priority**: Define la nueva regla de negocio principal que conecta la publicación en Programación Académica con la disponibilidad y automatrícula segura del estudiante.

**Independent Test**: Crear un curso publicado sin programación académica publicada y verificar que aún no está disponible para el estudiante; luego crear y publicar su programación académica (con sesiones y sin cupo máximo), ingresar como estudiante, elegir el curso/grupo disponible, verificar que se valida cualquier cruce de horario con sesiones ya tomadas, confirmar la automatrícula y comprobar que sus sesiones aparecen en el horario del estudiante y el curso queda accesible para estudiar, rendir evaluaciones y obtener certificado.

**Acceptance Scenarios**:

1. **Given** un curso creado que aún no tiene una programación académica en estado publicado (o cuya programación está en borrador o cancelada), **When** un participante consulta los cursos disponibles para su rol, **Then** dicho curso no se muestra como disponible para tomar.
2. **Given** un curso cuya programación académica se publica en el módulo de Programación Académica, **When** el administrador guarda o cambia la programación a estado publicado, **Then** el curso y su grupo/horario quedan disponibles automáticamente para los participantes del rol correspondiente.
3. **Given** un estudiante consultando los cursos publicados en Programación Académica para su rol, **When** visualiza su pantalla de cursos/clases y su calendario de horarios, **Then** puede elegir un curso/grupo disponible para automatricularse (y desinscribirse si lo desea) viendo en tiempo real su horario semanal/diario.
4. **Given** un estudiante que ya ha tomado un curso con sesiones en un horario determinado, **When** intenta automatricularse en otro curso/grupo cuyas sesiones se traslapan en fecha y hora, **Then** el sistema rechaza la operación indicando el conflicto de horario y no registra el curso en su horario.
5. **Given** un estudiante que se automatricula sin conflictos en un curso publicado, **When** accede al curso, **Then** visualiza las sesiones en su calendario de horarios, puede cursar las lecciones, registrar avance, rendir evaluaciones y generar su certificado al completar los requisitos.

---

### Edge Cases

- ¿Qué ocurre si un curso tiene múltiples programaciones académicas publicadas (distintos grupos/horarios) y una de ellas tiene cruce con el horario del estudiante mientras otra no? El estudiante puede elegir y automatricularse en el grupo que no presente cruce de horarios (respetando un máximo de un grupo activo por curso; si ya está en uno y desea cambiar, debe desinscribirse primero).
- ¿Qué ocurre si un curso tiene múltiples programaciones académicas y una de ellas pasa a estado finalizada o cancelada mientras otra sigue publicada? El curso sigue disponible para nuevos ingresos mientras exista al menos una programación académica publicada o en curso.
- ¿Qué ocurre con el progreso previo de un participante si una programación académica se despublica, finaliza o cancela? El historial de avance y certificados ya emitidos debe conservarse íntegro.
- ¿Qué ocurre si un administrador intenta publicar un curso en Programación Académica sin haberle agregado sesiones o sin docente asignado? El sistema mantiene las validaciones propias de Programación Académica (docente, aula/enlace y ausencia de traslapes de docente/aula) antes de permitir la publicación.
- ¿Qué ocurre con sesiones canceladas dentro de una programación académica? Las sesiones en estado cancelado no deben generar cruce de horario al validar la automatrícula del estudiante.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST eliminar por completo el concepto, gestión, visualización, filtrado y obligatoriedad de categorías de cursos en toda la plataforma.
- **FR-002**: Cada curso MUST estar asociado directamente a un rol destinatario del sistema, determinando qué participantes pueden visualizarlo y tomarlo.
- **FR-003**: El sistema MUST eliminar por completo el módulo de matrícula administrativa, las acciones de matrícula/desmatrícula ejecutadas por administradores, el reporte de matrículas y el concepto y validación de cupos máximos / vacantes en Programación Académica.
- **FR-004**: Los cursos dirigidos al rol `estudiante` MUST estar disponibles únicamente cuando cuenten con al menos una programación académica publicada (o en curso) en el módulo de Programación Académica; los cursos dirigidos a otros roles (por ejemplo, `docente`) MUST quedar disponibles para su rol directamente al publicarse el curso, sin pasar por Programación Académica.
- **FR-005**: El módulo de Programación Académica MUST listar y programar únicamente cursos dirigidos al rol `estudiante`, sin depender de categorías y sin requerir cupo máximo.
- **FR-006**: Desde la vista **Mis Clases**, los estudiantes MUST poder visualizar su calendario de horarios, explorar los cursos y grupos publicados en Programación Académica correspondientes a su rol, automatricularse y desinscribirse libremente.
- **FR-007**: Al intentar automatricularse en un curso o grupo publicado, el sistema MUST validar que el estudiante no tenga ya otro grupo activo en el mismo curso y que ninguna de sus sesiones activas se traslape en fecha y hora con sesiones de otros cursos ya tomados por el estudiante, rechazando la operación ante cualquier conflicto.
- **FR-008**: Una vez automatriculado en un curso disponible tras su publicación en Programación Académica, el participante MUST poder acceder al contenido del curso, registrar progreso de lecciones, rendir evaluaciones y obtener certificados al cumplir los requisitos.

### Key Entities *(include if feature involves data)*

- **Curso**: Unidad formativa con título, descripción, rol destinatario directo, contenido (unidades, lecciones, evaluaciones) y configuración de certificado, sin categoría asociada.
- **Programación Académica (Grupo/Oferta de Curso)**: Planificación temporal de un curso con docente asignado, modalidad, fechas, sesiones y estado de publicación, sin límite de cupos máximos; su publicación habilita la disponibilidad del curso.
- **Inscripción del Participante (Automatrícula)**: Vínculo generado directamente por el participante al elegir un curso/grupo publicado (validado sin cruces de horario), que habilita su acceso al estudio, refleja las sesiones en su calendario y consolida su avance y certificados.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los flujos de creación, edición y visualización de cursos operan sin categorías y con asignación directa de rol destinatario.
- **SC-002**: El 100% de las pantallas administrativas operan sin módulo de matrícula administrativa, sin reporte de matrículas y sin campos ni límites de cupos máximos.
- **SC-003**: Un curso recién publicado en Programación Académica queda disponible inmediatamente para el rol destinatario, permitiendo que el estudiante complete su automatrícula en una única acción sin intervención administrativa.
- **SC-004**: El 100% de los intentos de automatrícula con traslape de fecha y hora entre sesiones activas son bloqueados con un mensaje claro de conflicto de horario, mientras los intentos sin cruce actualizan el calendario del estudiante en tiempo real.

## Assumptions

- La autenticación, los roles del sistema (administrador, docente, estudiante, etc.) y el calendario de horarios siguen vigentes.
- Los cursos asignados a roles distintos de `estudiante` (por ejemplo, `docente`) no pasan por Programación Académica y quedan disponibles en el catálogo de su rol apenas el curso es publicado.
- La emisión de certificados en PDF al completar el 100% de lecciones y aprobar evaluaciones (cuando el curso emite certificado) se mantiene activa sin cambios.
- Los reportes de progreso y resultados de evaluaciones se mantienen vigentes para el seguimiento académico.
