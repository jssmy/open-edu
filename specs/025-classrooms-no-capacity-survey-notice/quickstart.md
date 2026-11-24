# Quickstart Validation Guide

**Feature**: `025-classrooms-no-capacity-survey-notice`

## 1. Pruebas Automatizadas (Backend + Frontend)

```bash
# Ejecutar pruebas de programación de aulas y horarios
php artisan test --compact tests/Feature/Scheduling/

# Ejecutar pruebas de voluntariado y encuestas ONG
php artisan test --compact tests/Feature/Volunteering/

# Ejecutar pruebas unitarias de frontend (Vitest)
npm test -- --run

# Formateo PHP (Pint) y verificación TypeScript/build
vendor/bin/pint --dirty --format agent
npm run build
```

## 2. Validación Manual / Funcional

1. **Aulas sin cupos**:
   - Ingresar como Administrador a `/scheduling/classrooms`.
   - Verificar que la tabla solo muestra `Aula`, `Estado` y `Acciones` (sin `Capacidad`).
   - Crear y editar un aula desde el modal verificando que solo solicita `Nombre del aula` (sin campo de capacidad).
   - Ir a `/scheduling`, abrir el modal de nueva programación presencial y verificar que el selector de aulas muestra únicamente el nombre del aula (sin `(X cupos)`).
2. **Banner de alerta antes y después de la encuesta ONG**:
   - Ingresar como Docente con un curso programado finalizado a `/teacher/volunteering`.
   - Entrar a responder la encuesta (`/teacher/volunteering/offerings/{id}/survey`) y verificar que aparece el banner de alerta indicando que la encuesta es anónima y no influye en la emisión del certificado/constancia.
   - Completar y enviar la encuesta; verificar que tras la redirección a `/teacher/volunteering` se muestra de inmediato el banner de alerta con el mismo mensaje.
   - Recargar `/teacher/volunteering` y verificar que el banner post-envío desaparece tras la carga inicial.
3. **Anonimato en Administración**:
   - Ingresar como Administrador a `/admin/volunteering/requests/{id}` y verificar que no aparecen las respuestas de la encuesta asociadas al docente.
   - Acceder a `/admin/volunteering/responses` (o enlace desde preguntas de encuesta) y verificar que las respuestas se muestran sin nombre, correo ni identificador del docente.
