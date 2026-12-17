# Feature Specification: Finalización Voluntaria Temprana de Exámenes

**Feature Branch**: `032-early-exam-finalization`

**Created**: 2026-11-26

**Status**: Draft

**Input**: User description: "no se requiere que se hagan todos los intentos para finalizar el examen, el usuario decide si finaliza en el intento 1 si asi lo decide"

## Clarifications

### Session 2026-11-26

- Q: Cuando un participante aprueba o rinde el intento 1 en un examen con múltiples intentos y todavía no ha pulsado "Finalizar examen", ¿el examen debe contar para el progreso del curso y la emisión del certificado de inmediato o solo cuando el usuario lo finalice (manualmente o al agotar intentos)? → A: Solo cuenta como concluido cuando el participante finaliza el examen (voluntariamente en el intento 1+ o al agotar todos los intentos).
- Q: ¿Desde qué pantallas debe poder el participante ejecutar la acción "Finalizar examen" cuando ya envió al menos un intento y aún tiene intentos disponibles? → A: En la vista de Resultados del examen y en la vista de Revisión detallada (el visor del curso solo muestra el estado).
- Q: Una vez que el participante confirma la finalización temprana de su examen, ¿la decisión es definitiva para todos o un docente/administrador debe poder reabrirle los intentos restantes en caso de error? → A: Es definitiva e irreversible para todos tras la confirmación del participante (sin reapertura).

### Session 2026-12-17

- Q: Si un participante ya envió el intento 1, luego inició un segundo intento que sigue en curso (`in_progress`) sin enviarse, ¿qué debe ocurrir si solicita finalizar el examen? → A: Bloquear la finalización hasta que el intento en curso sea enviado.
- Q: Cuando un participante realiza varios intentos (por ejemplo, intento 1 e intento 2) y luego finaliza el examen tempranamente, ¿qué calificación se consolida como nota final del examen? → A: La calificación del último intento enviado.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Finalizar el examen voluntariamente tras el intento 1 o cualquier intento intermedio (Priority: P1)

Cuando un participante rinde un examen que permite más de un intento y envía su primer intento (o cualquier intento posterior antes de agotar el límite), el sistema le permite decidir libremente si desea **finalizar el examen** con los resultados obtenidos hasta ese momento o si prefiere conservar sus intentos restantes para volver a rendirlo más adelante. Si el participante decide finalizarlo, el examen queda cerrado de forma definitiva para ese usuario sin exigirle consumir los intentos pendientes.

**Why this priority**: Es el núcleo del requerimiento del usuario: evitar que los participantes queden obligados a gastar todos los intentos configurados cuando ya están conformes con su desempeño en el primer intento (o en un intento intermedio).

**Independent Test**: Se puede probar configurando un examen con 3 intentos permitidos, enviando el intento 1 como participante, seleccionando la opción de finalizar examen, confirmando la acción y verificando que el examen figura como finalizado y ya no permite iniciar el intento 2 ni 3.

**Acceptance Scenarios**:

1. **Given** un participante que ha enviado el intento 1 de un examen con 2 o más intentos permitidos, **When** visualiza el resumen o resultados de su evaluación, **Then** el sistema muestra claramente que aún tiene intentos disponibles y le ofrece la opción explícita de **Finalizar examen** además de la opción de rendir un nuevo intento.
2. **Given** el participante selecciona la opción **Finalizar examen** teniendo intentos restantes, **When** el sistema solicita confirmación advirtiendo que no podrá realizar más intentos y el usuario confirma, **Then** el examen pasa a estado **Finalizado** para ese participante, los intentos restantes quedan bloqueados y se suprimen los avisos o botones para rendir un nuevo intento.
3. **Given** el participante selecciona **Finalizar examen** pero cancela en el diálogo de confirmación, **When** regresa a la vista de resultados, **Then** el examen no se finaliza y el participante conserva sus intentos disponibles para rendir más adelante.

---

### User Story 2 - Conservar la opción de rendir nuevos intentos mientras no se decida finalizar (Priority: P2)

Si un participante completa el intento 1 (o un intento intermedio) y **no** elige finalizar el examen, el sistema mantiene disponibles sus intentos restantes para que pueda volver a rendir la evaluación en ese momento o posteriormente, hasta que decida finalizarlo manualmente o agote el máximo de intentos permitidos.

**Why this priority**: Garantiza que la finalización temprana sea una decisión voluntaria del usuario y no altere el flujo normal para quienes sí desean aprovechar múltiples intentos para mejorar su calificación.

**Independent Test**: Se puede probar enviando el intento 1 de un examen con 3 intentos, saliendo sin pulsar finalizar, regresando al curso o a resultados y verificando que el botón para rendir el intento 2 sigue disponible.

**Acceptance Scenarios**:

1. **Given** un participante que envió el intento 1 de un examen con múltiples intentos y aún no ha pulsado finalizar, **When** navega fuera de la vista de resultados y vuelve a ingresar al curso o a la evaluación, **Then** el sistema sigue mostrando que dispone de intentos pendientes y le permite iniciar el siguiente intento.
2. **Given** un participante que agota el último intento permitido, **When** envía ese último intento, **Then** el examen queda finalizado automáticamente sin requerir una acción adicional de finalización manual.

---

### User Story 3 - Visibilidad del estado finalizado y calificación consolidada (Priority: P3)

Una vez que el participante finaliza el examen (ya sea de forma voluntaria tras el intento 1 o por haber agotado los intentos), tanto el participante como los docentes o administradores ven claramente que la evaluación está **Finalizada**, con su calificación final consolidada y acceso a la revisión de respuestas en modo solo lectura.

**Why this priority**: Asegura claridad en el progreso del curso, en los resultados y en el seguimiento docente, evitando confusión sobre si un alumno aún tiene pendiente rendir el examen.

**Independent Test**: Se puede probar finalizando un examen en el intento 1 y verificando que tanto en la vista de resultados del participante como en el visor del curso y seguimiento docente el examen figure como finalizado (y no como pendiente de intentos).

**Acceptance Scenarios**:

1. **Given** un participante que finalizó voluntariamente su examen en el intento 1, **When** consulta el visor del curso o sus resultados, **Then** ve el estado de la evaluación como **Finalizado**, su puntaje y estado de aprobación, y el acceso a la revisión de respuestas sin invitación a rendir más intentos.
2. **Given** un examen que solo permite 1 intento, **When** el participante envía su único intento, **Then** el examen se considera finalizado automáticamente sin mostrar el botón de finalización manual adicional.

---

### Edge Cases

- **Intento en curso sin enviar**: Un participante que tenga un intento activo en curso (`in_progress`) sin enviar —ya sea su primer intento o un intento posterior tras haber enviado otros— no debe poder finalizar el examen completo hasta que envíe ese intento en curso.
- **Intento directo de iniciar nuevo intento tras finalizar**: Si un participante intenta acceder directamente a rendir un nuevo intento de un examen que ya finalizó voluntariamente, el sistema debe impedirlo e informarle que el examen ya fue finalizado.
- **Re-finalización idempotente**: Si se solicita finalizar un examen que ya se encuentra finalizado para ese participante, el sistema responde de forma controlada sin duplicar registros ni generar errores.
- **Cálculo de aprobación y certificación**: Mientras el participante no haya finalizado el examen (ni agotado todos sus intentos), la evaluación no se considera concluida para el progreso del curso ni para la emisión del certificado; al finalizar voluntariamente en el intento 1 (o posterior) o al agotar los intentos, el examen queda concluido y su resultado consolidado se evalúa de inmediato para el progreso y la elegibilidad de certificado.
- **Examen eliminado o curso cerrado**: Si el curso finalizó o la evaluación fue eliminada, no se permiten nuevas acciones sobre el examen.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST permitir que un participante finalice un examen después de haber completado y enviado al menos un intento, siempre que no tenga ningún intento activo en curso (`in_progress`), sin exigir que consuma todos los intentos permitidos.
- **FR-002**: Cuando un participante haya enviado al menos un intento y aún disponga de intentos restantes, el sistema MUST presentar de forma visible la opción para **Finalizar examen** tanto en la vista de Resultados del examen como en la vista de Revisión detallada, junto con la información de intentos usados y disponibles; el visor del curso reflejará únicamente el estado de la evaluación.
- **FR-003**: Antes de ejecutar la finalización voluntaria temprana, el sistema MUST solicitar confirmación explícita al participante advirtiendo que, una vez finalizado el examen, no podrá realizar los intentos restantes.
- **FR-004**: Al confirmar la finalización del examen, el sistema MUST registrar dicho estado de finalización para el participante en esa evaluación e impedir el inicio o envío de nuevos intentos, tanto en la interfaz como en las validaciones del servidor.
- **FR-005**: Cuando un examen tiene configurado un único intento permitido o el participante agota el máximo de intentos permitidos al enviar un intento, el sistema MUST considerar el examen finalizado automáticamente sin requerir confirmación manual adicional.
- **FR-006**: Mientras el participante no haya finalizado el examen (ni agotado sus intentos), el sistema MUST seguir permitiéndole iniciar y enviar nuevos intentos hasta alcanzar el límite configurado.
- **FR-007**: Una vez finalizado el examen (voluntaria o automáticamente), el sistema MUST mostrar el estado **Finalizado** y la calificación consolidada correspondiente al último intento enviado en las vistas de resultados, revisión y visor del curso, ocultando las acciones para rendir un nuevo intento y manteniendo accesible la revisión de respuestas en modo solo lectura.
- **FR-008**: La finalización voluntaria temprana MUST ser por participante y evaluación individual, sin afectar los intentos ni el estado de otros participantes del mismo curso.

### Key Entities *(include if feature involves data)*

- **Evaluación (Examen)**: Define la configuración de la prueba, incluyendo el número máximo de intentos permitidos y el puntaje aprobatorio.
- **Intento de Evaluación**: Registro individual de cada vez que un participante rinde el examen, con su estado (en curso o enviado/completado) y puntaje obtenido.
- **Estado de Finalización del Participante en la Evaluación**: Registro o condición que determina si un participante ya dio por concluido definitivamente un examen (por decisión propia tras al menos un intento enviado o por haber agotado el máximo de intentos), bloqueando intentos adicionales y consolidando su resultado final.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los participantes que completen el intento 1 en un examen con múltiples intentos pueden finalizar el examen en máximo 2 clics (seleccionar finalizar y confirmar) sin necesidad de iniciar intentos adicionales.
- **SC-002**: El 0% de los exámenes finalizados voluntariamente permiten iniciar o enviar un intento adicional tras la confirmación.
- **SC-003**: El 100% de los participantes que optan por no finalizar tras el intento 1 conservan la capacidad de rendir sus intentos restantes sin pérdida de disponibilidad.
- **SC-004**: El tiempo de respuesta percibido al confirmar la finalización y actualizar el estado en pantalla es inmediato (sin requerir recargas manuales por parte del usuario).

## Assumptions

- La finalización voluntaria temprana es una acción definitiva e irreversible para todos los roles tras la confirmación del participante (no se contempla reapertura ni reinicio de intentos por parte de docentes o administradores).
- El resultado consolidado de la evaluación tras finalizar voluntariamente se determina con la calificación del último intento enviado.
- Un participante no puede finalizar un examen si no ha enviado al menos un intento completo; el caso de uso aplica a partir del intento 1 enviado en adelante.
- Esta especificación es coherente con la revisión de solo lectura definida en `[[REQ-027 - Visualizacion de Respuestas Marcadas y Correccion Correcto Incorrecto en Vista de Examen No Editable]]` del vault de Obsidian del proyecto.
