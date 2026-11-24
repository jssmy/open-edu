# Feature Specification: Ciclo de Vida, Eliminación con Riesgo y Solo Lectura de Evaluaciones Publicadas

**Feature Branch**: `027-assessment-lifecycle-delete-readonly`

**Created**: 2026-11-23

**Status**: Draft

**Input**: User description: "los test para los cursos deben tener estado borrado, publicado, tambien se puede eliminar. Cuando se eliminar examen tambien se eliminan los intentos realizados. Antes de eliminar debe mostra un mensaje de alerta indicando el riesgo. Despues de ser publicado el examen no puede volver a ser editado asi que los campos estan readonly y un mensaje sobre la misma."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Bloqueo de edición y vista de solo lectura tras publicar un examen (Priority: P1)

Cuando un docente o administrador publica un examen (evaluación) de un curso, el examen pasa de estado **Borrador** a estado **Publicado** y queda bloqueado contra modificaciones posteriores. Al ingresar a ver o gestionar un examen ya publicado, todos sus campos y preguntas se muestran en modo solo lectura junto con un mensaje visible que explica que el examen ya fue publicado y no puede volver a editarse.

**Why this priority**: Evita que se alteren preguntas, puntajes o respuestas correctas después de que el examen esté disponible para los participantes, garantizando la integridad académica de las evaluaciones.

**Independent Test**: Se puede probar creando un examen en borrador, publicándolo y verificando que al abrirlo nuevamente los campos están en solo lectura, aparece el mensaje informativo, no se muestran acciones de edición/guardado y cualquier intento directo de actualización es rechazado.

**Acceptance Scenarios**:

1. **Given** un examen en estado **Borrador**, **When** el usuario autorizado lo revisa y lo edita, **Then** los campos son editables y puede guardarlo o publicarlo cuando cumpla las reglas de publicación.
2. **Given** un examen en estado **Publicado**, **When** el usuario autorizado abre la vista del examen (o inmediatamente después de publicarlo), **Then** se muestra un mensaje claro indicando que el examen está publicado y no puede editarse, todos los campos (título, instrucciones, intentos permitidos, nota aprobatoria, preguntas y opciones) están en modo solo lectura y las acciones de guardar o publicar no están disponibles para modificarlo.
3. **Given** un examen en estado **Publicado**, **When** se intenta enviar una solicitud de modificación de sus datos o preguntas, **Then** el sistema rechaza la operación informando que una evaluación publicada no puede editarse.

---

### User Story 2 - Eliminación de exámenes con alerta de riesgo y borrado de intentos (Priority: P1)

Un usuario autorizado para gestionar evaluaciones puede eliminar cualquier examen de un curso (ya sea en estado Borrador o Publicado, tenga o no intentos registrados). Antes de ejecutar la eliminación, el sistema debe mostrar una alerta modal de advertencia indicando claramente el riesgo irreversible de eliminar el examen junto con todos los intentos y resultados realizados. Al confirmar, se eliminan tanto el examen como todos sus intentos asociados.

**Why this priority**: Permite depurar exámenes obsoletos o creados por error sin quedar bloqueados por intentos previos, protegiendo al usuario contra borrados accidentales mediante una advertencia explícita del impacto.

**Independent Test**: Se puede probar haciendo clic en eliminar un examen (con intentos registrados), cancelando primero en la alerta de riesgo para verificar que nada se borra, y luego confirmando para comprobar que desaparecen el examen y todos sus intentos.

**Acceptance Scenarios**:

1. **Given** un examen de curso (en Borrador o Publicado) visible en la gestión del curso o en la vista del examen, **When** el usuario autorizado selecciona la opción de eliminar, **Then** el sistema muestra una alerta modal de peligro advirtiendo que la acción es irreversible y que se eliminarán el examen y todos los intentos realizados por los participantes.
2. **Given** la alerta modal de riesgo está visible, **When** el usuario cancela la acción, **Then** el examen y sus intentos permanecen intactos.
3. **Given** un examen que tiene intentos realizados (en curso o finalizados), **When** el usuario confirma la eliminación en la alerta modal, **Then** el sistema elimina el examen, sus preguntas, opciones y todos los intentos y respuestas registrados, y notifica que la evaluación fue eliminada.

---

### User Story 3 - Visibilidad clara del estado Borrador / Publicado en el curso (Priority: P2)

En el detalle del curso y en la vista de la evaluación, el usuario autorizado distingue claramente si cada examen se encuentra en estado **Borrador** o **Publicado**, y cuenta con acciones acordes a cada estado (editar/publicar/eliminar en borrador; consultar en solo lectura/eliminar en publicado).

**Why this priority**: Facilita al docente o administrador identificar de un vistazo qué exámenes siguen en preparación y cuáles ya son definitivos para los participantes.

**Independent Test**: Se puede probar listando exámenes en un curso con al menos uno en borrador y uno publicado, verificando los indicadores de estado y las acciones disponibles para cada uno.

**Acceptance Scenarios**:

1. **Given** un curso con exámenes en estado Borrador y Publicado, **When** el usuario autorizado visualiza la sección de evaluaciones del curso, **Then** cada examen muestra su badge de estado (**Borrador** o **Publicado**) y el botón para eliminar.

---

### Edge Cases

- **Eliminación de examen con intentos y certificados o progreso asociado**: Al eliminar un examen junto con sus intentos, el listado de evaluaciones y resultados del curso no debe fallar por referencias huérfanas.
- **Publicación inmediata desde la vista de edición**: Al publicar un examen desde su pantalla de edición, la vista debe pasar de inmediato a modo solo lectura con el mensaje correspondiente sin requerir recarga manual.
- **Usuario sin permisos de gestión**: Un estudiante o usuario sin permisos para gestionar evaluaciones del curso no debe ver opciones de eliminar ni poder invocar la eliminación.
- **Examen ya eliminado**: Si se intenta eliminar un examen que ya fue borrado en otra sesión, el sistema responde de forma controlada sin error inesperado.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Cada examen (evaluación) de un curso MUST tener exactamente uno de dos estados visibles: **Borrador** o **Publicado**.
- **FR-002**: Mientras el examen esté en estado **Borrador**, los usuarios autorizados MUST poder editar sus campos, preguntas y opciones, guardarlo, publicarlo o eliminarlo.
- **FR-003**: Una vez que un examen pasa a estado **Publicado**, el sistema MUST impedir cualquier edición posterior tanto en la interfaz de usuario como en el servidor.
- **FR-004**: En la vista de un examen **Publicado**, todos los campos editables (título, instrucciones, intentos permitidos, puntaje aprobatorio, enunciados, puntajes y opciones de respuesta) MUST mostrarse en modo solo lectura (`readonly`/inhabilitados), sin controles para agregar, quitar o guardar cambios, y MUST mostrarse un mensaje informativo visible explicando que el examen ya fue publicado y no puede volver a editarse.
- **FR-005**: Los usuarios autorizados MUST poder eliminar cualquier examen (en estado Borrador o Publicado, con o sin intentos registrados) desde la gestión del curso y desde la vista del examen.
- **FR-006**: Antes de ejecutar la eliminación de un examen, el sistema MUST mostrar un diálogo modal de confirmación de riesgo (variante de peligro) que advierta explícitamente que se eliminará la evaluación junto con todos los intentos y respuestas realizados de forma irreversible.
- **FR-007**: Al confirmar la eliminación de un examen, el sistema MUST eliminar el examen junto con todas sus preguntas, opciones y todos los intentos y respuestas registrados por los participantes, en una operación atómica.
- **FR-008**: Tras eliminar exitosamente un examen, el sistema MUST redirigir o actualizar la vista del curso y mostrar una confirmación modal de éxito.

### Key Entities *(include if feature involves data)*

- **Evaluación (Examen)**: Pertenece a un curso; posee título, instrucciones, intentos permitidos, puntaje aprobatorio, puntaje total y estado (**Borrador** o **Publicado**).
- **Pregunta y Opción de Respuesta**: Pertenecen a una evaluación; no son modificables una vez publicada la evaluación.
- **Intento de Evaluación**: Registro de un participante al rendir una evaluación, junto con sus respuestas y calificación; se elimina en cascada al eliminar la evaluación.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los exámenes publicados muestran todos sus campos en modo solo lectura con el mensaje explicativo y rechazan cualquier intento de edición en el servidor.
- **SC-002**: El 100% de las solicitudes de eliminación de exámenes muestran primero la alerta modal de advertencia de riesgo antes de ejecutar la acción.
- **SC-003**: El 100% de las eliminaciones confirmadas de exámenes con intentos previos borran tanto el examen como todos sus intentos asociados, dejando cero registros huérfanos.

## Assumptions

- Se mantiene la regla existente de que solo usuarios con permisos para gestionar el curso pueden crear, editar, publicar o eliminar evaluaciones.
- La eliminación de un examen es permanente (no requiere papelera ni restauración), de ahí la obligatoriedad de la alerta modal de riesgo previa.
- Se reutiliza el componente de diálogo modal de alerta ya existente en el sistema de diseño (`REQ-018`) para la advertencia de riesgo y la notificación de resultado.
