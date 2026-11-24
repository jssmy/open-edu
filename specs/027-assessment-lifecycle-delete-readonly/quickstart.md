# Quickstart Validation Guide: Evaluaciones (Solo Lectura y Eliminación con Riesgo)

## Validación automatizada

1. **Pruebas Feature de Laravel (Pest)**:
   ```bash
   php artisan test --compact tests/Feature/Assessments/AssessmentManagementTest.php tests/Feature/Assessments/ConcurrentAssessmentUpdateTest.php
   ```
   - Verifica creación en borrador, publicación, rechazo de edición tras publicar, y eliminación de evaluación con intentos (verificando que `assessments` y `attempts` quedan eliminados).

2. **Pruebas de componente Vue (Vitest)**:
   ```bash
   npx vitest run resources/js/__tests__/AssessmentEdit.test.ts
   ```
   - Verifica que una evaluación publicada muestra el mensaje informativo, campos en solo lectura y oculta botones de edición/guardado.
   - Verifica que al hacer clic en eliminar se muestra `requestAlertDialog` con advertencia de riesgo y solo ejecuta `router.delete` tras confirmar.
