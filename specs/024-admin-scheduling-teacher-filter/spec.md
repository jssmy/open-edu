# Feature Specification: Programación Académica Global con Filtro y Color por Docente

**Feature Branch**: `024-admin-scheduling-teacher-filter`  
**Created**: 2026-11-23  
**Status**: Draft  
**Input**: User description: "en http://localhost:8000/scheduling admin el banner "Gestión por docente" no debe existiir , tampoco el select en este banner para seleccionar el docente, solo debe quedari el botton de nueva programacion donde se abre el modal y se selecciona el docente que se quiere programar su clase. el horario por defecto muestra de todos los docentes, pero se tiene la opcion para filtrar por docente, debe existir un color unico en items de schedule que indentifiqe el item por docente."

## Clarifications

### Session 2026-11-23

- Q: ¿Dónde debe ubicarse el filtro por docente y a qué secciones de `/scheduling` debe aplicarse? → A: En la barra de filtros existente (junto a Curso, Aula y Estado), filtrando tanto el calendario como la tabla.
- Q: ¿Cómo debe identificarse a qué docente pertenece cada color en el calendario de `/scheduling`? → A: Mostrar el nombre del docente dentro de cada bloque del calendario junto al color único por docente.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Vista global por defecto sin banner de "Gestión por docente" (Priority: P1)

Como administrador académico, al ingresar a la sección de Programación Académica quiero ver directamente el calendario general con las clases programadas de todos los docentes sin el banner superior "Gestión por docente" ni su selector de docente, conservando el botón "Nueva programación" para crear una clase eligiendo al docente dentro del modal.

**Why this priority**: Elimina fricción visual y pasos innecesarios al entrar a la vista administrativa, permitiendo una visión global inmediata del horario institucional y manteniendo la creación centralizada desde el modal.

**Independent Test**: Ingresar como administrador a la vista de Programación Académica sin parámetros de filtro, verificar que no aparece el banner "Gestión por docente" ni su selector, confirmar que el calendario muestra sesiones de todos los docentes y crear una nueva programación desde el botón "Nueva programación" seleccionando al docente en el modal.

**Acceptance Scenarios**:

1. **Given** un administrador con permiso de gestión de horarios ingresa a la vista de Programación Académica sin filtros activos, **When** la página termina de cargar, **Then** no se muestra el banner "Gestión por docente" ni el selector de docente asociado a ese banner, y el calendario presenta por defecto las sesiones programadas de todos los docentes.
2. **Given** el administrador se encuentra en la vista de Programación Académica, **When** hace clic en el botón "Nueva programación", **Then** se abre el modal de creación donde puede seleccionar libremente el docente al que desea programar la clase junto con el resto de datos de la programación.
3. **Given** el administrador completa los datos en el modal de "Nueva programación" eligiendo un docente específico y guarda, **When** la operación concluye exitosamente, **Then** la nueva sesión aparece en el calendario y en el listado asociados al docente seleccionado.

---

### User Story 2 - Color único por docente en los bloques del calendario (Priority: P1)

Como administrador académico, cuando visualizo el horario general con múltiples docentes quiero que cada bloque o sesión en el calendario tenga un color único que identifique al docente asignado, para distinguir rápidamente la carga horaria de cada docente de un vistazo.

**Why this priority**: Al mostrar todos los docentes por defecto en un mismo calendario, la diferenciación cromática por docente es indispensable para que el calendario sea legible y útil operativamente.

**Independent Test**: Tener al menos dos docentes con sesiones programadas en la misma semana; abrir la vista de Programación Académica y verificar que todas las sesiones de un mismo docente comparten exactamente el mismo color y que docentes distintos muestran colores diferenciados con texto legible.

**Acceptance Scenarios**:

1. **Given** existen sesiones programadas para al menos dos docentes diferentes en el calendario, **When** el administrador visualiza el calendario en la vista por defecto (todos los docentes), **Then** cada elemento del calendario muestra un color distintivo asignado de forma consistente por docente.
2. **Given** un mismo docente tiene múltiples sesiones en distintos días, horarios o cursos, **When** se renderizan sus bloques en el calendario, **Then** todas las sesiones de ese docente mantienen el mismo color identificador entre recargas y cambios de semana.
3. **Given** cualquier bloque del calendario con color asignado por docente, **When** se muestra la información de la sesión (curso, horario o docente), **Then** el contraste entre el color de fondo/borde y el texto garantiza lectura clara.

---

### User Story 3 - Filtro opcional por docente (Priority: P2)

Como administrador académico, aunque el horario muestre por defecto a todos los docentes, quiero disponer de una opción para filtrar por un docente específico cuando necesite revisar o gestionar únicamente su carga horaria.

**Why this priority**: Complementa la vista global permitiendo hacer foco en un docente puntual bajo demanda sin obligar a operar en modo individual desde el inicio.

**Independent Test**: Seleccionar un docente en el filtro de docente de la vista de Programación Académica y verificar que tanto el calendario como el listado de ofertas se acotan a ese docente; limpiar o volver a "Todos los docentes" y verificar que se restablece la vista global.

**Acceptance Scenarios**:

1. **Given** el administrador visualiza el horario completo de todos los docentes, **When** selecciona un docente específico en el filtro por docente, **Then** el calendario y el listado muestran únicamente las programaciones correspondientes a ese docente, manteniendo su color identificador.
2. **Given** el administrador tiene activo el filtro de un docente específico, **When** cambia el filtro a la opción global ("Todos los docentes") o limpia los filtros, **Then** el calendario y el listado vuelven a mostrar las programaciones de todos los docentes.

---

### Edge Cases

- ¿Qué ocurre cuando hay más docentes activos que colores base en la paleta? El sistema asigna colores de manera determinista a partir del identificador del docente generando tonos suficientemente diferenciados o rotando de forma predecible sin provocar errores ni bloques sin color.
- ¿Qué ocurre cuando una oferta tiene una sesión cuyo docente asignado difiere o no está presente? El color se determina por el docente responsable de la sesión (o el docente principal de la oferta si la sesión no especifica uno distinto), y si no hubiera docente asignado se aplica un color neutro por defecto.
- ¿Qué ocurre al recargar la página o compartir la URL con un filtro de docente aplicado? El filtro seleccionado se conserva en los parámetros de consulta para mantener la consistencia de la vista, mientras que sin parámetro el estado inicial siempre es "Todos los docentes".
- ¿Qué ocurre cuando no existen programaciones para el docente filtrado o en el rango visible? Se mantiene el estado vacío informativo sin errores visuales.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: La vista administrativa de Programación Académica (`/scheduling`) MUST NOT renderizar el banner "Gestión por docente" ni el selector de docente dentro de dicho banner.
- **FR-002**: La cabecera de la vista MUST conservar el botón "Nueva programación" para abrir el modal de creación de programación académica.
- **FR-003**: El modal de "Nueva programación" MUST permitir al administrador seleccionar el docente al que se le programará la clase, sin depender de un selector de banner previo.
- **FR-004**: Al acceder a la vista administrativa de Programación Académica sin filtro explícito de docente, el calendario y el listado MUST mostrar por defecto las programaciones de todos los docentes.
- **FR-005**: La vista MUST ofrecer un selector de filtro por docente ubicado en la barra de filtros existente (junto a los filtros de búsqueda, curso, aula y estado) que permita acotar tanto el calendario como la tabla a un docente específico o volver a mostrar todos los docentes ("Todos los docentes" por defecto).
- **FR-006**: Cada elemento/sesión mostrado en el calendario administrativo MUST renderizarse con un color único y consistente asociado al docente asignado y mostrar el nombre del docente dentro del bloque, de forma que sesiones del mismo docente compartan color y docentes distintos se diferencien visualmente.
- **FR-007**: El color asignado a cada elemento del calendario MUST mantener un contraste legible para su texto e información visible, y permanecer determinista entre recargas de página o cambios de rango temporal.

### Key Entities *(include if feature involves data)*

- **Programación Académica (Schedule / Offering)**: Conjunto de fechas, modalidad, curso y docente(s) asignados para el dictado de un grupo.
- **Sesión Programada (Session / Schedule Item)**: Bloque horario individual en una fecha y rango horario concreto, vinculado a una programación y a un docente responsable cuya identidad determina su color en el calendario.
- **Docente (Teacher)**: Usuario habilitado para dictar clases, identificable de forma única para filtrado y asignación cromática en el calendario.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100% de las visitas iniciales a la vista administrativa de Programación Académica sin parámetros de filtro muestran todas las sesiones programadas de todos los docentes sin necesidad de seleccionar un docente previamente.
- **SC-002**: Los administradores pueden iniciar la creación de una programación y seleccionar al docente directamente desde el modal de "Nueva programación" en un único flujo continuo (reduciendo al menos un paso previo de selección en banner).
- **SC-003**: El 100% de las sesiones visibles en el calendario administrativo presentan un color determinista asociado a su docente, permitiendo distinguir visualmente a cada docente cuando conviven múltiples docentes en la misma vista semanal.
- **SC-004**: El filtrado por docente acota y restaura la vista completa (calendario y listado) de forma inmediata sin recargar manualmente ni perder consistencia de datos.

## Assumptions

- La regla de color único por docente aplica específicamente a los elementos del calendario administrativo (`/scheduling`), sin alterar el comportamiento propio de la vista personal del docente (`/my/schedule`) donde el docente ve únicamente sus propias clases.
- La asignación de color por docente será determinista en función del identificador del docente, por lo que no requiere almacenar un campo de color personalizado en base de datos salvo que se solicite en el futuro.
