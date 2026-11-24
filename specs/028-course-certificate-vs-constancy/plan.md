# Implementation Plan: Diferenciación entre Certificado Opcional de Curso y Constancia Obligatoria de Voluntariado Docente

**Branch**: `028-course-certificate-vs-constancy` | **Date**: 2026-11-23 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/028-course-certificate-vs-constancy/spec.md)

**Input**: Feature specification from `/specs/028-course-certificate-vs-constancy/spec.md`

## Summary

Asegurar la separación estricta entre **Certificado de Curso** (opcional, desmarcado por defecto al crear un curso, inmutable tras publicar, emitido únicamente si `issues_certificate = true` a participantes/capacitandos que completen el curso) y **Constancia de Voluntariado Docente** (otorgada sin excepciones al docente que dicta un taller cuando completa el 100% de las unidades/lecciones activas del taller asignado, responde la encuesta de experiencia ONG y obtiene aprobación administrativa, sin depender de `issues_certificate`).

## Technical Context

**Language/Version**: PHP 8.4, TypeScript 5.x  
**Primary Dependencies**: Laravel 12/13, Inertia.js v3, Vue 3 (Composition API `<script setup>`), Spatie Laravel Permission, DomPDF (PDF generation), Tailwind CSS v3  
**Storage**: PostgreSQL / SQLite (testing), sistema de archivos local/volumen (`storage/app`) para PDFs emitidos  
**Testing**: Pest 4 (`php artisan test --compact`), Laravel Pint (`vendor/bin/pint --dirty --format agent`)  
**Target Platform**: Aplicación web monolítica modular (Linux/Docker + navegador moderno)  
**Project Type**: Web application (Monolito Modular con Arquitectura Hexagonal en `app/Modules/` + SPA Vue 3 en `resources/js/`)  
**Performance Goals**: Consultas agregadas de progreso docente por oferta sin N+1; respuesta <300ms en listados de constancias y edición de cursos  
**Constraints**: Arquitectura Hexagonal estricta (`Dominio` y `Aplicación` sin dependencias de Eloquent/Facades); inmutabilidad de cursos publicados garantizada en backend (`CoursePolicy` + repositorio); sin duplicación de flujos entre `Progress` (Certificados) y `Volunteering` (Constancias)  
**Scale/Scope**: Afecta los módulos `Courses`, `Progress`, `Scheduling` (solo fallback de `issues_certificate`), `Volunteering`, `database/` y vistas Vue de `Courses/` y `Teacher/Volunteering/`

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS — Cambios contenidos en `Courses`, `Progress` y `Volunteering` respetando separación Dominio/Aplicación/Infraestructura. Reglas críticas (`CoursePolicy::update`, `EloquentCourseRepository::updateCourse`, `EloquentVolunteeringRepository`, `EloquentProgressRepository::issueCertificate`) garantizadas en backend.
- **II. Principios SOLID**: PASS — Cada módulo conserva su única razón de cambio (`Progress` para certificados de participantes, `Volunteering` para constancias de docentes voluntarios, `Courses` para ciclo de vida del curso).
- **III. DRY, KISS, YAGNI**: PASS — Se reutiliza `lesson_progress` (`course_offering_id`) para verificar el 100% de unidades/lecciones dictadas sin crear tablas ni abstracciones innecesarias.
- **IV. Clean Code & Pint**: PASS — Se aplicará Pint al modificar PHP y tipado estricto en TypeScript/Vue.
- **V. Frontend con Vue & VI. Sistema de Diseño**: PASS — `Courses/Edit.vue` y `Courses/Show.vue` reutilizan los componentes del sistema de diseño existentes.
- **VII. Calidad y Pruebas**: PASS — Pruebas Feature en Pest cubriendo creación con `issues_certificate = false` por defecto, bloqueo de edición post-publicación, emisión de certificado condicional para estudiantes/docentes capacitandos, y emisión de constancia docente incondicional al 100% de unidades + encuesta + aprobación.
- **VIII. Seguridad**: PASS — Validación y autorización en servidor (`CoursePolicy::update`, `TeacherVolunteeringController`, `StudyController`).

**Post-Design Re-check**: PASS — El diseño en `data-model.md` y `contracts/` no introduce nuevas dependencias, tablas ni violaciones arquitectónicas.

## Project Structure

### Documentation (this feature)

```text
specs/028-course-certificate-vs-constancy/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── certificate-and-constancy-contracts.md
└── tasks.md             # Generado posteriormente por /speckit-tasks
```

### Source Code (repository root)

```text
app/Modules/
├── Courses/
│   ├── Infrastructure/
│   │   ├── EloquentCourseRepository.php       # Default issues_certificate = false; impedir update si status === published
│   │   ├── Http/CourseController.php          # Default fallback false en edit/show
│   │   ├── Models/Course.php                  # $attributes['issues_certificate'] = false
│   │   └── Policies/CoursePolicy.php          # Denegar update() si $course->status === 'published'
├── Progress/
│   ├── Application/GetCourseProgress.php      # Fallback false para issues_certificate
│   └── Infrastructure/
│       └── EloquentProgressRepository.php     # Fallback false en issueCertificate y getCourseProgress
├── Scheduling/
│   └── Application/GetStudentClasses.php      # Fallback false para issues_certificate
└── Volunteering/
    └── Infrastructure/
        └── EloquentVolunteeringRepository.php # Elegibilidad por 100% de lecciones activas dictadas en lesson_progress (sin depender de issues_certificate)

database/
├── migrations/                                # Cambiar default de courses.issues_certificate a false
└── factories/Modules/Courses/Infrastructure/Models/CourseFactory.php

resources/js/pages/
├── Courses/
│   ├── Edit.vue                               # issues_certificate default false
│   └── Show.vue                               # Ocultar acción Editar si course.status === 'published'
└── Teacher/Volunteering/                      # Mostrar avance 100% de unidades del taller para habilitar encuesta

tests/Feature/
├── Courses/CourseCategoriesCertificatesEnrollmentTest.php
└── Volunteering/                              # Pruebas de elegibilidad al 100% de unidades e independencia de issues_certificate
```

**Structure Decision**: Se mantiene la estructura modular hexagonal existente en `app/Modules/{Courses,Progress,Scheduling,Volunteering}` y las vistas Inertia/Vue en `resources/js/pages/`.

## Complexity Tracking

> Sin violaciones a la Constitución; no se requiere justificación adicional.
