# Feature Specification: Diferenciación entre Certificado Opcional de Curso y Constancia Obligatoria de Voluntariado Docente

**Feature Branch**: `028-course-certificate-vs-constancy`  
**Created**: 2026-11-23  
**Status**: Draft  
**Input**: User description: "la emision de certificado es opcional al momento de crear el cursos, entonces si un estudindo o un docente o cualquiera que tme un curso y esta opcon esta marcada al finaliar el curso se emitira un certificado por hacer el curso. Cuando el docente dicta el curso al finalizar todo el taller (tolas las unidades) este se entrega una constancia por hacer el voluntariado, es decir despues de finalizar el docente que dicta el curso recibe una constancia sin excepciones claro pero primero tiene que hacer las encuentas sobre su experiencia. Esta constancia no es la misma que se entrega por hacer un curso este curso puede ser una capacitacion que recibe el docente dentro de la ONG"

## Clarifications

### Session 2026-11-23

- Q1: ¿Al crear un curso nuevo, la casilla opcional "Emitir certificado" debe iniciar desmarcada por defecto o marcada por defecto? → A: Desmarcada (`false`) por defecto; el administrador la marca explícitamente solo en los cursos que sí emiten certificado.
- Q2: ¿Qué condición exacta habilita al docente la encuesta y su Constancia de Voluntariado al "finalizar todo el taller (todas las unidades)"? → C: El docente completa el 100% de las unidades/lecciones del taller asignado, habilitando la encuesta y la solicitud de constancia apenas termina todas las unidades.
- Q3: Una vez que el docente completa todas las unidades del taller y envía la encuesta de experiencia ONG, ¿la Constancia de Voluntariado se emite de inmediato o sigue requiriendo aprobación del Administrador? → B: Tras responder la encuesta se genera una solicitud pendiente que el Administrador debe aprobar antes de emitir la Constancia de Voluntariado (según el flujo de `021`).
- Q4: Si el Administrador intenta cambiar la opción de emitir certificado en un curso después de que participantes lo finalizaron, ¿cómo debe comportarse el sistema? → Después de publicar un curso ya no se puede editar, por lo que la configuración de certificado queda fija desde su publicación.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Configuración Opcional de Certificado al Crear/Editar Curso y Emisión al Participante (Priority: P1)

Al crear o editar un curso (mientras aún no esté publicado), el administrador decide opcionalmente si el curso emitirá un **Certificado** al finalizarlo. Una vez publicado el curso, ya no se puede editar. Cualquier participante que tome el curso como alumno —ya sea un estudiante, un docente tomando una capacitación interna dentro de la ONG u otro rol autorizado— recibirá el **Certificado de Curso** al completarlo **únicamente si** dicha opción está habilitada en el curso; si la opción no está marcada, el curso puede completarse sin emitir certificado.

**Why this priority**: Define la regla base de negocio para todos los cursos de la plataforma y separa claramente el reconocimiento por *cursar/capacitarse* (certificado condicional) del reconocimiento por *dictar/voluntariado* (constancia incondicional).

**Independent Test**: Crear un curso con la opción de certificado activada y otro con la opción desactivada; completar ambos cursos con un estudiante y con un docente inscrito como participante (por ejemplo, en una capacitación ONG) y verificar que solo el curso con la opción marcada emite Certificado.

**Acceptance Scenarios**:

1. **Given** un administrador creando o editando un curso, **When** configura los datos del curso, **Then** dispone de la opción de emisión de certificado como una configuración opcional (desmarcada por defecto al crear un curso nuevo) que puede activar o desactivar libremente.
2. **Given** un participante (estudiante, docente en capacitación u otro rol) inscrito en un curso con la opción de certificado **activada**, **When** finaliza satisfactoriamente el curso (100% de avance y evaluaciones aprobadas si las hubiera), **Then** el sistema habilita y emite su **Certificado** de culminación del curso.
3. **Given** un participante (estudiante, docente en capacitación u otro rol) inscrito en un curso con la opción de certificado **desactivada**, **When** finaliza el curso, **Then** el sistema registra la finalización del curso pero no ofrece ni emite Certificado de curso.

---

### User Story 2 - Constancia de Voluntariado Incondicional para el Docente que Dicta el Taller (Priority: P1)

Cuando un docente dicta un curso/taller en calidad de voluntario, al finalizar todo el taller (todas las unidades) recibe obligatoriamente y sin excepciones una **Constancia de Voluntariado** —independientemente de si el curso tiene marcada o no la opción de emitir certificado para los participantes—, siendo el único requisito previo responder la encuesta sobre su experiencia en la ONG.

**Why this priority**: Garantiza que ningún docente voluntario quede sin su constancia por una configuración de certificado del curso, reforzando que enseñar en la ONG siempre otorga constancia tras la encuesta de experiencia.

**Independent Test**: Asignar un docente para dictar un curso que tenga la opción de certificado **desactivada**; al finalizar el taller completo y responder la encuesta de experiencia ONG, verificar que el docente sí accede y obtiene su **Constancia de Voluntariado**.

**Acceptance Scenarios**:

1. **Given** un docente asignado a dictar un curso/taller cuya opción de certificado de curso está desactivada (o activada), **When** completa el 100% de las unidades/lecciones del taller asignado (independientemente de si la fecha de fin programada ya pasó o no), **Then** el sistema le habilita el acceso al flujo de **Constancia de Voluntariado** sin excepciones.
2. **Given** un docente que finalizó de dictar todo el taller, **When** intenta obtener su **Constancia de Voluntariado** sin haber completado la encuesta de experiencia ONG para ese taller, **Then** el sistema le exige completar primero la encuesta antes de generar o solicitar la constancia.
3. **Given** un docente que finalizó de dictar todo el taller y completó la encuesta de experiencia ONG, **When** envía la encuesta, **Then** se genera automáticamente la solicitud pendiente de **Constancia de Voluntariado** y, tras la aprobación del Administrador, el docente recibe su constancia claramente identificada como reconocimiento por su labor voluntaria dictando el taller.

---

### User Story 3 - Separación Clara entre Constancia de Voluntariado (Dictado) y Certificado de Curso/Capacitación (Participación) (Priority: P2)

Un mismo docente puede desempeñar dos roles distintos dentro de la ONG: (a) **tomar cursos** (como capacitaciones internas u onboarding dentro de la ONG), por los cuales obtiene un **Certificado** únicamente si el curso lo tiene habilitado, y (b) **dictar talleres/cursos** como voluntario, por los cuales obtiene siempre una **Constancia de Voluntariado** previa encuesta de experiencia. Ambos documentos, sus flujos, títulos y registros son distintos y no deben mezclarse ni confundirse en la interfaz ni en los PDFs emitidos.

**Why this priority**: Evita confusión operativa y documental cuando un docente participa simultáneamente en capacitaciones internas y en el dictado de talleres para estudiantes.

**Independent Test**: Con un mismo usuario docente: (1) completar un curso de capacitación con certificado habilitado y verificar la emisión de un **Certificado**, y (2) finalizar el dictado de un taller, responder la encuesta y verificar la emisión de una **Constancia de Voluntariado** distinta en contenido, flujo y sección de consulta.

**Acceptance Scenarios**:

1. **Given** un usuario docente que ha completado una capacitación interna dentro de la ONG (con certificado habilitado) y también ha dictado un taller completo a estudiantes, **When** consulta sus reconocimientos, **Then** visualiza por separado el **Certificado** correspondiente al curso/capacitación tomado y la **Constancia de Voluntariado** correspondiente al taller dictado.
2. **Given** un documento generado como **Certificado** (por tomar un curso) y un documento generado como **Constancia de Voluntariado** (por dictar un taller), **When** se comparan ambos documentos, **Then** muestran títulos, redacción y propósito diferenciados (culminación de curso/capacitación vs. labor voluntaria como docente del taller).
3. **Given** un docente que dicta un taller con opción de certificado habilitada para los alumnos, **When** el taller finaliza, **Then** los estudiantes reciben el **Certificado** del curso y el docente recibe la **Constancia de Voluntariado** (nunca un certificado de alumno por el taller que dictó).

---

### Edge Cases

- ¿Qué sucede si se intenta editar un curso (o su opción de certificado) después de haberlo publicado? El sistema no permite editar el curso una vez publicado, manteniendo inmutable su configuración de emisión de certificado.
- ¿Qué sucede si un curso de capacitación para docentes tiene desactivada la opción de certificado? El docente que lo toma como alumno completa el curso normalmente, pero no recibe Certificado ni Constancia de Voluntariado (pues no lo dictó como voluntario).
- ¿Qué sucede si un curso dictado por un docente tiene desactivada la opción de certificado para estudiantes? Los estudiantes no reciben certificado al finalizar, pero el docente que dictó todo el taller **sí** recibe su Constancia de Voluntariado sin excepciones tras responder la encuesta de experiencia.
- ¿Qué sucede si un docente dicta un taller que aún tiene unidades pendientes por completar o no ha finalizado? El sistema no habilita aún la encuesta ni la constancia hasta que se cumpla la condición de finalización completa del taller.
- ¿Qué sucede si un docente dicta más de un taller o dicta el mismo curso en distintos períodos? Cada taller dictado y finalizado requiere su propia encuesta de experiencia y genera su propia Constancia de Voluntariado independiente.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST permitir que la emisión de certificado al finalizar un curso sea una opción configurable (desmarcada por defecto al crear un curso nuevo) que el administrador pueda activar o desactivar libremente antes de publicar el curso; una vez publicado el curso, ya no podrá editarse.
- **FR-002**: El sistema MUST emitir un **Certificado de Curso** al finalizar satisfactoriamente un curso **únicamente cuando** la opción de emisión de certificado del curso esté habilitada, aplicando por igual a estudiantes, docentes que toman capacitaciones dentro de la ONG y cualquier otro participante inscrito como alumno.
- **FR-003**: El sistema MUST NOT emitir un Certificado de Curso cuando la opción de certificado del curso esté desactivada, aun cuando el participante alcance el 100% de avance.
- **FR-004**: El sistema MUST otorgar una **Constancia de Voluntariado** al docente que dicta un curso/taller en cuanto complete el 100% de las unidades/lecciones del taller asignado, **sin excepciones** y con total independencia de si el curso tiene activada o desactivada la opción de emitir certificado.
- **FR-005**: El sistema MUST exigir obligatoriamente que el docente complete la encuesta sobre su experiencia en la ONG como paso previo indispensable para enviar la solicitud de **Constancia de Voluntariado**, la cual queda pendiente de aprobación administrativa antes de emitir el documento descargable.
- **FR-006**: El sistema MUST diferenciar explícitamente la **Constancia de Voluntariado** (por dictar un taller) del **Certificado de Curso** (por tomar un curso o capacitación dentro de la ONG), tanto en el flujo de obtención como en la presentación visual, denominación del documento y contenido del comprobante emitido.
- **FR-007**: El sistema MUST impedir que un docente reciba un Certificado de Curso por un taller en el que actuó únicamente como docente instructor, y MUST impedir que reciba una Constancia de Voluntariado por un curso que únicamente tomó como participante/capacitando.

### Key Entities *(include if feature involves data)*

- **Curso (`Course`)**: Programa formativo configurable con la opción booleana de si emite certificado de culminación para sus participantes.
- **Certificado de Curso (`Certificate`)**: Documento que acredita que un participante (estudiante, docente en capacitación u otro rol) completó satisfactoriamente un curso que tiene habilitada la emisión de certificado.
- **Constancia de Voluntariado (`VolunteerConstancy`)**: Documento exclusivo e incondicional que acredita que un docente dictó completamente un taller como voluntario de la ONG, emitido únicamente tras completar la encuesta de experiencia correspondiente.
- **Encuesta de Experiencia ONG (`SurveySubmission`)**: Formulario obligatorio sobre la experiencia del docente voluntario con la ONG que habilita la solicitud/emisión de su Constancia de Voluntariado al finalizar el taller.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los cursos creados permiten activar o desactivar de forma opcional la emisión de certificado para los participantes.
- **SC-002**: El 100% de los participantes (estudiantes o docentes en capacitación) que finalizan un curso con certificado habilitado pueden obtener su Certificado, y el 0% lo obtiene si la opción está desactivada.
- **SC-003**: El 100% de los docentes que finalizan el dictado completo de un taller (todas las unidades) y responden la encuesta de experiencia obtienen su Constancia de Voluntariado, incluso en cursos donde la emisión de certificado para participantes está desactivada.
- **SC-004**: El 100% de los documentos emitidos distinguen inequívocamente entre Certificado (por cursar/capacitación) y Constancia de Voluntariado (por dictar taller como voluntario).

## Assumptions

- Las capacitaciones internas para docentes dentro de la ONG se modelan como cursos asignados a categorías del rol docente (por ejemplo, "Capacitación" u "Onboarding") donde el docente participa como alumno/autoinscrito, conforme a [[REQ-034 - Categorias de Cursos Audiencia Docente-Estudiante y Emision de Certificados]].
- El flujo base de encuesta de experiencia ONG y aprobación administrativa de Constancia de Voluntariado definido en `specs/021-teacher-volunteer-constancy` y el aviso de anonimato definido en `specs/025-classrooms-no-capacity-survey-notice` permanecen vigentes como base del proceso de constancias.
