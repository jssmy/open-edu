# Feature Specification: Alertas de Inscripción Fallida en Vista de Estudiante

**Feature Branch**: `026-student-enrollment-error-alerts`

**Created**: 2026-11-23

**Status**: Draft

**Input**: User description: "en la vista de estudiante al inscribure al curso debe mostrar alerta de inscripcion fallida o error en caso exista cruce de horarios o los casos que tengas"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Alerta modal ante cruce de horarios al inscribirse (Priority: P1)

Cuando un estudiante intenta inscribirse en un grupo de un curso desde su vista de clases y alguna sesión del grupo seleccionado se solapa con el horario de otro curso en el que ya está inscrito, el sistema debe mostrar de inmediato una alerta modal destacada indicando que la inscripción falló por cruce de horarios, detallando la fecha, el rango horario y el curso en conflicto.

**Why this priority**: El cruce de horarios es el motivo de rechazo más frecuente durante la matrícula del estudiante; si el aviso solo aparece en la parte superior de la página, el estudiante que hizo clic más abajo en el catálogo no lo percibe y cree que el botón no funcionó.

**Independent Test**: Se puede probar de forma independiente haciendo que un estudiante con una clase activa intente inscribirse en un grupo con horario superpuesto y verificando que se abre la alerta modal de error con el detalle del cruce y que la inscripción no se registra.

**Acceptance Scenarios**:

1. **Given** un estudiante con una inscripción activa en un curso que tiene sesión programada en una fecha y rango horario determinado, **When** intenta inscribirse en un grupo de otro curso cuya sesión se solapa total o parcialmente con ese horario, **Then** se muestra una alerta modal de error ("Inscripción fallida") con el detalle de fecha, horario y curso en conflicto, y un botón para cerrarla ("Entendido").
2. **Given** la alerta modal de cruce de horarios está abierta, **When** el estudiante la cierra haciendo clic en el botón de confirmación o presionando Escape, **Then** permanece en la vista de sus clases con el grupo aún disponible para elegir otro horario alternativo sin cruce.

---

### User Story 2 - Alerta modal para todos los demás casos de inscripción fallida (Priority: P1)

Cuando el intento de inscripción del estudiante falla por cualquier otra regla de negocio o condición de error (inscripción duplicada en el curso, grupo no disponible/cerrado/finalizado, grupo inexistente, curso no publicado, curso que no admite matrícula de estudiantes, estudiante inactivo o falla inesperada de comunicación/servidor), el sistema debe mostrar la misma alerta modal de error con el mensaje específico del motivo del fallo.

**Why this priority**: Garantiza consistencia total con el estándar de notificaciones modales del sistema ([[REQ-018 - Notificaciones y Mensajes de Operaciones via Modal Alert]]) y evita fallos silenciosos o mensajes ocultos fuera del área visible del estudiante.

**Independent Test**: Se puede probar provocando cada condición de rechazo (por ejemplo, intentar inscribirse en un curso donde ya tiene grupo activo o en un grupo cerrado/no disponible) y verificando que en todos los casos aparece la alerta modal con el mensaje descriptivo correspondiente.

**Acceptance Scenarios**:

1. **Given** un estudiante que ya cuenta con una inscripción activa en un curso, **When** intenta inscribirse en otro grupo del mismo curso (por ejemplo, desde una pestaña desactualizada), **Then** se muestra una alerta modal de error indicando que ya cuenta con una inscripción activa en ese curso.
2. **Given** un grupo cuya programación académica dejó de estar disponible para matrícula (borrador, cerrada, cancelada o finalizada) o dejó de existir, **When** el estudiante intenta inscribirse en ese grupo, **Then** se muestra una alerta modal de error indicando que la programación académica seleccionada no está disponible o no existe.
3. **Given** un curso no publicado o perteneciente a una categoría que no admite matrícula académica de estudiantes, **When** el estudiante intenta inscribirse, **Then** se muestra una alerta modal de error con el motivo correspondiente.
4. **Given** un estudiante marcado como inactivo o una falla inesperada de conexión o servidor al procesar la solicitud, **When** intenta inscribirse, **Then** se muestra una alerta modal de error informando el impedimento o solicitando reintentar, y el botón de inscripción vuelve a su estado normal (sin quedar bloqueado).

---

### User Story 3 - Confirmación modal clara cuando la inscripción es exitosa (Priority: P2)

Cuando el estudiante se inscribe correctamente en un grupo sin cruces ni errores, el sistema actualiza su lista de clases y horario y le muestra una confirmación clara de inscripción exitosa.

**Why this priority**: Completa el ciclo de retroalimentación del estudiante (éxito vs. fallo) de forma uniforme y evita dudas sobre si el grupo quedó efectivamente inscrito.

**Independent Test**: Se puede probar inscribiendo a un estudiante en un grupo válido sin cruces de horario y verificando la confirmación visual y la aparición del curso en sus clases activas.

**Acceptance Scenarios**:

1. **Given** un estudiante activo y un grupo disponible sin cruces de horario con sus clases actuales, **When** el estudiante hace clic para inscribirse en el grupo, **Then** la inscripción se registra, la vista actualiza sus clases y calendario, y se muestra una notificación modal de éxito confirmando la inscripción.

---

### Edge Cases

- **Doble clic o envío simultáneo**: Mientras una solicitud de inscripción está en curso, el sistema debe evitar envíos duplicados y mostrar estado de procesamiento hasta recibir respuesta, liberando el estado tanto en éxito como en error.
- **Sesiones canceladas en un grupo existente o propuesto**: Una sesión cancelada no debe generar falso positivo de cruce de horario.
- **Foco y accesibilidad del modal**: Al mostrarse la alerta modal de error, el foco debe trasladarse al diálogo para que usuarios de teclado y lectores de pantalla perciban el error de inmediato y puedan cerrarlo con Escape o Enter.
- **Mensajes de error sin texto específico**: Si ocurre un error de red o del servidor sin un mensaje de validación detallado, el sistema debe mostrar un mensaje genérico comprensible en lugar de un diálogo vacío.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Al intentar inscribirse en un curso o grupo desde la vista de estudiante, el sistema MUST presentar toda respuesta de inscripción fallida mediante un diálogo modal de alerta de error, centrado y visible independientemente de la posición de desplazamiento de la página.
- **FR-002**: El diálogo modal de error MUST mostrar el mensaje específico devuelto por la validación de negocio para cada caso contemplado:
  - Cruce de horario (incluyendo fecha, rango horario y nombre del curso/sesión en conflicto).
  - Inscripción activa duplicada en el mismo curso.
  - Programación académica no disponible para matrícula (no publicada, cerrada, cancelada o finalizada) o inexistente.
  - Curso no publicado o no habilitado para matrícula académica de estudiantes.
  - Estudiante inactivo o no autorizado para automatricularse.
  - Error inesperado o de comunicación (mostrando un mensaje de respaldo comprensible cuando no exista detalle específico).
- **FR-003**: El diálogo modal de error informativo MUST mostrar únicamente un botón de confirmación/cierre (por ejemplo, "Entendido"), sin botón de cancelar, y cerrarse con clic o tecla Escape.
- **FR-004**: El estado de carga del botón de inscripción MUST restablecerse siempre al finalizar la operación (tanto si falla como si tiene éxito) para que el estudiante pueda elegir otro grupo tras cerrar la alerta.
- **FR-005**: Cuando la inscripción sea exitosa, el sistema MUST actualizar la lista de clases y horario del estudiante y mostrar una confirmación modal de éxito.
- **FR-006**: El diálogo modal de alerta MUST cumplir con requisitos básicos de accesibilidad (rol `alertdialog`, gestión de foco y cierre por teclado).

### Key Entities *(include if feature involves data)*

- **Inscripción (Matrícula)**: Relación entre el estudiante, el curso y el grupo (programación académica) seleccionado, con estado activo o cancelado.
- **Programación Académica (Grupo)**: Oferta concreta de un curso con código de grupo, estado de disponibilidad, fechas de inicio/fin y sesiones programadas.
- **Sesión de Clase**: Bloque horario específico (fecha, hora de inicio, hora de fin y estado) perteneciente a un grupo, utilizado para detectar cruces de horario.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los intentos de inscripción fallidos en la vista de estudiante (cruce de horarios y demás reglas de negocio o errores inesperados) muestran un diálogo modal de alerta visible sin requerir que el usuario se desplace al inicio de la página.
- **SC-002**: El 100% de los mensajes de error mostrados en el diálogo modal describen el motivo específico del rechazo (o un mensaje claro de respaldo en errores genéricos), sin diálogos vacíos ni bloqueos permanentes del botón de inscripción.
- **SC-003**: El estudiante puede cerrar la alerta modal y seleccionar un grupo alternativo en menos de 5 segundos sin recargar manualmente la página.

## Assumptions

- El backend ya realiza y garantiza las validaciones de cruce de horarios y reglas de negocio de matrícula; esta especificación cubre asegurar que la vista de estudiante capture y presente todos esos casos de error (y éxito) mediante el sistema centralizado de alertas modales (`REQ-018`).
- Se reutiliza el componente y flujo de diálogo modal de alerta ya existente en el sistema de diseño del proyecto, sin introducir librerías nuevas.
- La documentación de referencia en Obsidian (`[[REQ-018 - Notificaciones y Mensajes de Operaciones via Modal Alert]]` y `[[REQ-023 - Modulo de Mis Clases del Estudiante y Restricciones Temporales de Estudio]]`) se mantiene vigente.
