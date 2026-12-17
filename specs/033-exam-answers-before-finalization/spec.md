# Feature Specification: Visibilidad de Respuestas Marcadas antes de Finalizar el Examen

**Feature Branch**: `033-exam-answers-before-finalization`

**Created**: 2026-12-17

**Status**: Draft

**Input**: User description: "https://aulavirtual.bugzilo.com/assessments/21/take no puedes ver las respuestas que marcaste en el examen si el examen aun no a sido finalizado"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Restricción de visibilidad de respuestas marcadas mientras el examen no está finalizado (Priority: P1)

Un participante (estudiante o docente cursante) que rinde una evaluación con múltiples intentos no debe poder visualizar las respuestas que marcó en intentos anteriores ni la revisión detallada mientras la evaluación aún no haya sido finalizada definitivamente. Al iniciar un nuevo intento en la vista de toma del examen, el formulario debe mostrarse limpio sin respuestas previas, y en la vista de revisión/resultados las respuestas marcadas deben permanecer ocultas hasta que el examen sea finalizado.

**Why this priority**: Protege la integridad evaluativa impidiendo que el participante consulte sus selecciones previas o respuestas mientras todavía dispone de intentos o no ha dado por concluido su examen.

**Independent Test**: Se puede probar de forma independiente haciendo que un participante rinda un primer intento de una evaluación con múltiples intentos (sin finalizarla aún) y verificando que: (1) al iniciar un nuevo intento en la vista de toma, todas las preguntas aparecen sin opciones marcadas, y (2) al consultar la revisión antes de finalizar, no se muestran las respuestas marcadas ni la corrección, mostrándose un aviso claro de que debe finalizar el examen para verlas.

**Acceptance Scenarios**:

1. **Given** un participante con al menos un intento enviado en una evaluación que aún no ha sido finalizada, **When** accede a la vista de toma del examen para rendir un nuevo intento, **Then** todas las preguntas se presentan sin respuestas seleccionadas (formulario limpio) y sin mostrar lo marcado en intentos anteriores.
2. **Given** un participante con al menos un intento enviado en una evaluación que aún no ha sido finalizada, **When** accede a la vista de revisión de la evaluación, **Then** el sistema oculta las respuestas que marcó el participante (y cualquier indicador de acierto/error) y muestra un mensaje informativo indicando que podrá ver sus respuestas una vez finalizado el examen.
3. **Given** un participante cuya evaluación ya fue finalizada (por agotamiento de intentos o finalización anticipada), **When** accede a la vista de revisión de la evaluación, **Then** puede visualizar todas las respuestas que marcó en su último intento junto con su corrección y resultado definitivo.

---

### User Story 2 - Selección de respuestas durante un intento en curso sin guardado parcial (Priority: P2)

Cuando un participante se encuentra rindiendo un intento activo en la vista de toma del examen, las opciones seleccionadas permanecen en su sesión de formulario actual y solo se registran cuando envía el intento. Si recarga la página o abandona la vista sin enviar el intento, las selecciones no enviadas no se conservan ni se muestran como respuestas marcadas.

**Why this priority**: Mantiene un comportamiento simple, predecible y coherente con la regla de no exponer respuestas marcadas antes del envío y finalización del examen.

**Independent Test**: Se puede probar iniciando un intento, seleccionando opciones sin enviar, recargando la vista de toma y verificando que el formulario vuelve a mostrarse sin selecciones guardadas hasta que el participante envíe el intento.

**Acceptance Scenarios**:

1. **Given** un participante con un intento en curso en la vista de toma del examen, **When** selecciona respuestas y recarga la página o vuelve a ingresar al intento sin haberlo enviado, **Then** el formulario se muestra limpio sin selecciones previas persistidas.

---

### Edge Cases

- ¿Qué ocurre cuando una evaluación permite un único intento (`max_attempts = 1`) y el participante envía su respuesta? Al enviarse se finaliza automáticamente, por lo que pasa a estado finalizado y el participante puede consultar de inmediato las respuestas marcadas en la vista de revisión.
- ¿Qué ocurre cuando el participante tiene un intento enviado y abre un segundo intento (`in_progress`)? El examen sigue sin finalizar; el segundo intento inicia sin respuestas marcadas y la vista de revisión continúa ocultando las respuestas del intento anterior hasta que finalice el examen.
- ¿Qué ocurre si el participante intenta acceder directamente por URL a la vista de revisión mientras el examen no está finalizado? El sistema respeta la restricción y no expone las respuestas marcadas ni las alternativas correctas en la respuesta de la vista.
- ¿Cómo se comporta la regla para docentes que revisan evaluaciones de sus alumnos? Un docente (o administrador) que consulta la revisión de un estudiante mantiene acceso de solo lectura a las respuestas marcadas por el estudiante en sus intentos enviados, independientemente de si el estudiante finalizó o no.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST determinar de forma explícita si una evaluación se encuentra finalizada o no finalizada para el participante antes de exponer las respuestas marcadas.
- **FR-002**: Mientras la evaluación no haya sido finalizada para el participante, el sistema MUST iniciar cada nuevo intento en la vista de toma sin respuestas preseleccionadas y MUST ocultar las respuestas marcadas y la corrección en la vista de revisión.
- **FR-003**: Mientras las respuestas estén ocultas por falta de finalización, el sistema MUST mostrar un mensaje claro indicando al participante que debe finalizar la evaluación para poder visualizar las respuestas marcadas y su revisión detallada.
- **FR-004**: Una vez finalizada la evaluación (por finalización anticipada o por agotar el máximo de intentos), el participante MUST poder visualizar todas las respuestas que marcó en su intento definitivo junto con su corrección.
- **FR-005**: Durante un intento en curso no enviado, las selecciones del participante MUST persistirse únicamente al momento de enviar el intento (sin guardado parcial en servidor al recargar la página).
- **FR-006**: Los docentes y administradores que revisan evaluaciones de estudiantes MUST conservar acceso de solo lectura a las respuestas marcadas en intentos enviados, sin verse afectados por la restricción de participante.

### Key Entities *(include if feature involves data)*

- **Evaluación (Assessment)**: Instrumento evaluativo con un límite configurable de intentos (`max_attempts`).
- **Intento (Attempt)**: Registro de una ejecución de la evaluación por parte de un participante, con estado (`in_progress` o `submitted`) y conjunto de respuestas marcadas.
- **Finalización de Evaluación (AssessmentFinalization)**: Registro que indica que el participante dio por concluida la evaluación de manera definitiva.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los accesos de participantes a evaluaciones no finalizadas (tanto en la vista de toma como en la vista de revisión) ocultan las respuestas marcadas de intentos previos hasta que el examen sea finalizado.
- **SC-002**: El 100% de las evaluaciones finalizadas muestran al participante las respuestas que marcó en su último intento enviado sin restricciones adicionales.
- **SC-003**: Los participantes visualizan de forma inmediata un mensaje claro que explica que deben finalizar el examen para consultar sus respuestas marcadas.

## Assumptions

- La lógica existente de finalización anticipada y agotamiento de intentos (`032-early-exam-finalization`) sigue siendo la fuente de verdad para determinar si un examen está finalizado.
- Los docentes que actúan como revisores de estudiantes mantienen visibilidad completa de los intentos enviados.
