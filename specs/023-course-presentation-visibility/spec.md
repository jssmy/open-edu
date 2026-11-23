# Feature Specification: Visibilidad de la Presentación del Curso para Estudiantes y Docentes

**Feature Branch**: `023-course-presentation-visibility`  
**Created**: 2026-11-23  
**Status**: Draft  
**Input**: User description: "cuando el admin crea el curso y define la presentacion del curso el studiante y el docente no puden ver la presentacion de curso, eso tambien deberia estar disponible para el docente"

## Clarifications

### Session 2026-11-23

- Q: ¿Cómo debe mostrarse o accederse a la presentación del curso dentro del visor de estudio/clase para estudiantes y docentes? → A: Se muestra como un paso inicial (step) al comienzo del visor, al igual que las lecciones, antes de la primera lección del temario.
- Q: ¿Qué contenido debe incluirse dentro del paso inicial de "Presentación del curso" cuando esté configurado? → A: Video de presentación, descripción del curso y objetivos del curso (mostrando solo los definidos).

## User Scenarios & Testing *(mandatory)*

### User Story 1 - El estudiante visualiza la presentación del curso en el visor de estudio (Priority: P1)

Cuando un administrador o gestor de cursos define la presentación de un curso (video introductorio, descripción y objetivos), el estudiante matriculado que ingresa al visor del curso puede consultar esa presentación antes o durante su estudio, sin perder su progreso ni su posicionamiento en las lecciones.

**Why this priority**: Es la necesidad principal reportada: los estudiantes actualmente no tienen acceso a la presentación del curso desde su espacio de estudio, lo que les impide conocer el contexto, objetivos y bienvenida del curso.

**Independent Test**: Se puede probar de forma independiente creando un curso con video de presentación, descripción y objetivos, matriculando a un estudiante e ingresando al visor de estudio del curso para verificar que la presentación se muestra y se reproduce correctamente.

**Acceptance Scenarios**:

1. **Given** un curso publicado que tiene configurado un video de presentación, descripción u objetivos, **When** un estudiante matriculado abre el visor del curso, **Then** puede acceder y visualizar la presentación del curso (video reproducible, descripción y objetivos).
2. **Given** un curso que tiene solo video de presentación (o solo descripción/objetivos), **When** el estudiante abre la presentación del curso, **Then** se muestran únicamente los elementos que fueron configurados, sin errores ni secciones vacías innecesarias.
3. **Given** un curso que no tiene ningún elemento de presentación configurado, **When** el estudiante abre el visor del curso, **Then** no se muestra una sección de presentación vacía ni se bloquea el acceso a las lecciones.
4. **Given** un estudiante que ingresa a un curso finalizado en modo consulta, **When** abre el visor del curso, **Then** también puede consultar la presentación del curso en modo lectura.

---

### User Story 2 - El docente visualiza la presentación del curso en su visor de clases y proyección (Priority: P1)

Cuando un docente ingresa a una clase programada (modo docente / proyección) o a un curso dirigido a docentes donde estudia por su cuenta, también tiene disponible la presentación del curso para proyectarla en clase, contextualizar la sesión o revisarla personalmente.

**Why this priority**: El usuario indicó explícitamente que la presentación del curso también debe estar disponible para el docente, tanto cuando dicta/proyecta una clase como cuando accede como participante de un curso.

**Independent Test**: Se puede probar asignando un docente a una oferta académica de un curso con presentación configurada, ingresando al visor del docente desde sus clases y verificando que puede ver y proyectar la presentación del curso.

**Acceptance Scenarios**:

1. **Given** un curso con presentación configurada y una clase programada asignada a un docente, **When** el docente abre el visor de la clase en modo docente/proyección, **Then** puede visualizar y reproducir la presentación del curso (video, descripción y objetivos).
2. **Given** un curso dirigido a docentes con presentación configurada, **When** un docente ingresa al visor de estudio del curso, **Then** puede visualizar la presentación del curso de la misma manera que un estudiante.
3. **Given** un docente en el visor de clase que consulta la presentación del curso, **When** regresa o continúa hacia las lecciones, **Then** su capacidad de navegar diapositivas y marcar o desmarcar lecciones dictadas permanece intacta.

---

### User Story 3 - Acceso directo sin interferir con la reanudación de lecciones (Priority: P2)

Tanto estudiantes como docentes pueden consultar la presentación del curso en cualquier momento desde el visor sin alterar el comportamiento esperado al entrar al curso (por ejemplo, retomar la última lección completada o la primera pendiente cuando ya existe avance).

**Why this priority**: Garantiza una experiencia fluida y evita regresiones sobre el flujo de estudio y proyección de clases existente.

**Independent Test**: Se puede probar con un usuario que ya tiene progreso parcial en un curso: al entrar al visor se posiciona en su lección correspondiente según su avance, y desde el mismo visor puede abrir o alternar a la presentación del curso y volver a su lección sin perder el contexto.

**Acceptance Scenarios**:

1. **Given** un estudiante o docente con avance previo en las lecciones de un curso con presentación, **When** ingresa al visor del curso, **Then** se mantiene el posicionamiento esperado en las lecciones y la presentación permanece accesible a un clic.
2. **Given** un curso que aún no tiene lecciones creadas, pero sí tiene presentación configurada, **When** el estudiante o docente ingresa al visor del curso, **Then** aún puede visualizar la presentación del curso aunque no haya diapositivas de lecciones disponibles.

---

### Edge Cases

- ¿Qué ocurre si el curso tiene configurado un video de presentación pero no tiene descripción ni objetivos (o viceversa)? Solo se muestran los campos de presentación que tengan contenido válido.
- ¿Qué ocurre si el curso no tiene ningún dato de presentación configurado? El visor omite el acceso o panel de presentación sin mostrar errores visuales ni mensajes confusos.
- ¿Qué ocurre si un curso tiene presentación configurada pero aún tiene cero lecciones? El estudiante o docente puede ver la presentación del curso en lugar de quedar bloqueado únicamente por el estado vacío de lecciones.
- ¿Qué ocurre si el enlace del video de presentación es inválido o no soportado? El sistema no debe mostrar un reproductor roto; solo muestra presentaciones con video válido o el texto de descripción/objetivos disponible.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: El sistema MUST permitir que los estudiantes matriculados visualicen la presentación del curso (video introductorio, descripción y objetivos, según lo configurado por el administrador) dentro del visor del curso.
- **FR-002**: El sistema MUST permitir que los docentes visualicen la presentación del curso dentro del visor de clase (modo docente/proyección) y dentro del visor de estudio cuando cursen capacitaciones dirigidas a docentes.
- **FR-003**: El sistema MUST mostrar la presentación del curso respetando únicamente los elementos que hayan sido definidos por el administrador (video de presentación, descripción del curso y/o objetivos del curso).
- **FR-004**: El sistema MUST ocultar o no ofrecer la sección de presentación del curso cuando el curso no tenga ni video de presentación válido, ni descripción, ni objetivos configurados.
- **FR-005**: El sistema MUST mantener disponible la presentación del curso incluso cuando el curso se encuentre en modo consulta (curso finalizado) o cuando el curso aún no tenga lecciones creadas.
- **FR-006**: El sistema MUST mostrar la presentación del curso como el paso inicial (primer step del recorrido) antes de la primera lección, permitiendo navegar entre la presentación y las lecciones con los controles de anterior/siguiente y desde el temario, sin contar la presentación como lección evaluable para el porcentaje de progreso ni alterar la reanudación automática en la última lección cuando ya existe avance.
- **FR-007**: El sistema MUST conservar las restricciones de autorización existentes: solo usuarios con acceso autorizado al curso o a la clase programada (administradores, gestores, docentes asignados o estudiantes habilitados) pueden visualizar su presentación.

### Key Entities *(include if feature involves data)*

- **Curso**: Contiene la información de presentación definida al crearse o editarse: descripción del curso, objetivos del curso y video introductorio de presentación.
- **Visor de Curso**: Espacio de estudio o proyección donde estudiantes y docentes consultan las lecciones, evaluaciones y la presentación del curso.
- **Rol de Acceso (Estudiante / Docente)**: Determina el modo de visualización en el visor (estudio personal o proyección/dictado de clase), ambos con acceso de lectura a la presentación del curso.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de los cursos con presentación configurada muestran dicha presentación de forma visible y accesible tanto para estudiantes como para docentes desde el visor del curso.
- **SC-002**: Estudiantes y docentes sin avance previo visualizan la presentación del curso directamente en el paso inicial al abrir el visor, y quienes retoman una lección posterior pueden acceder a ella en máximo 1 clic desde el temario o la navegación.
- **SC-003**: El 100% de los cursos sin presentación configurada mantienen el visor libre de secciones vacías o reproductores rotos.
- **SC-004**: La reanudación automática de lecciones para usuarios con avance previo mantiene el 100% de su comportamiento actual sin regresiones.

## Assumptions

- La "presentación del curso" comprende el video introductorio ("Presentación del curso") y, cuando estén definidos, la descripción y los objetivos del curso configurados por el administrador o gestor de cursos en la creación o edición del curso.
- La edición de la presentación del curso continúa siendo exclusiva de los roles autorizados para gestionar cursos (administrador / gestor de cursos); estudiantes y docentes tienen acceso de solo lectura desde el visor.
- Cuando un usuario ya tiene avance en un curso con lecciones, el ingreso al visor sigue priorizando la reanudación de su última lección según las reglas vigentes, dejando la presentación accesible dentro del mismo visor.
