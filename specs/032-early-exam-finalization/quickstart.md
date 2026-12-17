# Quickstart Validation Guide: Finalización Voluntaria Temprana de Exámenes

**Feature**: `032-early-exam-finalization` | **Date**: 2026-11-26

## Prerrequisitos
- Migraciones ejecutadas (`php artisan migrate`).
- Dependencias frontend compiladas o dev server activo (`npm run build` / `npm run dev`).

## Escenarios de Validación End-to-End

1. **Finalización voluntaria en el intento 1 (examen con 3 intentos)**:
   - Iniciar sesión como estudiante matriculado en un curso con un examen publicado de `max_attempts = 3`.
   - Rendir y enviar el intento 1 en `/assessments/{id}/take`.
   - Verificar en `/assessments/{id}/results` que aparece la información de intentos (1 de 3), el botón **Rendir nuevo intento** y el botón **Finalizar examen**.
   - Hacer clic en **Finalizar examen**, cancelar en el modal y confirmar que `canTake` sigue activo.
   - Hacer clic nuevamente en **Finalizar examen** y confirmar en el modal (`POST /assessments/{id}/finalize`).
   - Verificar que la vista muestra estado **Finalizado**, desaparece **Rendir nuevo intento**, y al intentar visitar `/assessments/{id}/take` el servidor deniega el acceso (`403`).

2. **Finalización desde la vista de Revisión (`/assessments/{id}/review`)**:
   - Repetir el envío del intento 1, navegar a `/assessments/{id}/review` y confirmar que el botón **Finalizar examen** funciona con el mismo diálogo de confirmación y bloquea intentos posteriores.

3. **Progreso y certificado**:
   - En un curso con 100% de lecciones completadas y 1 examen de `max_attempts = 3` aprobado en el intento 1:
     - Antes de finalizar el examen: verificar que el certificado aún no es elegible (`can_claim_certificate === false`).
     - Después de confirmar **Finalizar examen**: verificar que `all_assessments_passed === true` y `can_claim_certificate === true`.

4. **Examen de 1 solo intento (`max_attempts = 1`)**:
   - Enviar el intento 1 y verificar que el estado pasa automáticamente a **Finalizado** sin mostrar el botón de finalización manual.

## Comandos de Verificación

```bash
php artisan test --compact tests/Feature/Assessments/EarlyExamFinalizationTest.php
vendor/bin/pint --dirty --format agent
npm test
```
