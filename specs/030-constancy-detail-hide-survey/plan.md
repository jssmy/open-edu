# Implementation Plan: Ocultar Respuestas de Encuesta en el Detalle de Solicitud de Constancia

**Branch**: `030-constancy-detail-hide-survey` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/030-constancy-detail-hide-survey/spec.md)

**Input**: Feature specification from `/specs/030-constancy-detail-hide-survey/spec.md`

## Summary

Retirar la tarjeta de `"Encuesta de Experiencia ONG"` de la vista de detalle de solicitud de constancia (`resources/js/pages/Admin/Volunteering/ConstancyRequestDetail.vue`), garantizando que `/admin/volunteering/requests/{id}` muestre exclusivamente los datos y acciones propios de la solicitud nominal sin vincular ni referenciar encuestas, mientras las encuestas anónimas y su reporte CSV permanecen en `/admin/volunteering/responses`.

## Technical Context

**Language/Version**: PHP 8.4, TypeScript 5.x  
**Primary Dependencies**: Laravel 12/13, Inertia.js v3, Vue 3, Tailwind CSS v3  
**Storage**: N/A (sin cambios de esquema)  
**Testing**: Pest 4 (`php artisan test --compact`)  
**Target Platform**: Aplicación web monolítica modular  
**Project Type**: Web application (`app/Modules/Volunteering` + `resources/js/pages/Admin/Volunteering/`)  
**Constraints**: No exponer respuestas ni referencias de encuesta en `/admin/volunteering/requests/{id}`

## Constitution Check

- **I–VIII**: PASS — Cambio acotado a presentación (`ConstancyRequestDetail.vue`) y verificación en `AdminConstancyRequestsTest.php`, sin violar límites modulares ni duplicar lógica.

## Project Structure

### Documentation (this feature)

```text
specs/030-constancy-detail-hide-survey/
├── plan.md
├── research.md
├── quickstart.md
└── tasks.md
```

### Source Code (repository root)

```text
resources/js/pages/Admin/Volunteering/ConstancyRequestDetail.vue
tests/Feature/Volunteering/AdminConstancyRequestsTest.php
```

## Complexity Tracking

> Sin violaciones a la Constitución.
