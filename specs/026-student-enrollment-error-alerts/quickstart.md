# Quickstart Validation Guide: Alertas de Inscripción Fallida

## Prerrequisitos

- Dependencias PHP y Node instaladas (`composer install`, `npm install`).
- Base de datos de pruebas configurada para Pest.

## Validación automatizada

1. **Pruebas de componente Vue (Vitest)**:
   ```bash
   npx vitest run resources/js/__tests__/StudentClasses.test.ts
   ```
   - Verifica que `enrollInOffering` dispara `notifyError` con `'Inscripción fallida'` cuando `onError` recibe:
     - Error de cruce de horarios (`course_offering_id`)
     - Error de curso (`course`)
     - Error general (`general`) o sin mensaje específico (fallback)
   - Verifica que `enrollInOffering` dispara `notifySuccess` cuando `onSuccess` se ejecuta.
   - Verifica que `busyOfferingId` se libera al finalizar.

2. **Pruebas Feature de Laravel (Pest)**:
   ```bash
   php artisan test --compact tests/Feature/Scheduling/StudentSelfEnrollmentTest.php
   ```
   - Verifica los rechazos de backend: cruce de horarios, inscripción duplicada, grupo no disponible/cerrado, categoría no estudiantil y estudiante inactivo.
