# Data Model: Evaluaciones (Borrador, Publicada y Eliminación en Cascada)

Sin cambios de esquema de base de datos. Entidades y transiciones:

## Transiciones de estado (`assessments.is_published`)

- **Borrador (`is_published = false`)**:
  - Editable (`update` permitido con control de concurrencia `lock_version`).
  - Publicable (`publish` valida preguntas/puntajes y cambia a `is_published = true`).
  - Eliminable (`destroy` elimina evaluación, preguntas y opciones).
- **Publicado (`is_published = true`)**:
  - Inmutable (`update` rechazado con `DomainException`).
  - Solo lectura en UI.
  - Eliminable (`destroy` elimina en transacción `attempts` -> `attempt_answers`, `questions` -> `choices` y `assessment`).
