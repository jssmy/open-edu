# Quickstart & Validation Guide: `030-constancy-detail-hide-survey`

**Feature**: `030-constancy-detail-hide-survey` | **Date**: 2026-11-23

## Validación
1. Acceder como Administrador a `/admin/volunteering/requests/{id}` y verificar que:
   - Se muestran únicamente los datos del docente, curso, período, horas dictadas calculadas, estado y acciones de aprobación/rechazo o descarga de constancia.
   - No aparece ninguna tarjeta, texto ni enlace de "Encuesta de Experiencia ONG" ni respuestas de encuesta.
2. Acceder a `/admin/volunteering/responses` y `/admin/volunteering/responses/export` y verificar que las encuestas anónimas y su exportación CSV siguen funcionando normalmente.

```bash
php artisan test --compact tests/Feature/Volunteering/AdminConstancyRequestsTest.php
npx vite build
```
