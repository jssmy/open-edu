# Implementation Plan: Finalización Voluntaria Temprana de Exámenes

**Branch**: `032-early-exam-finalization` | **Date**: 2026-12-17 | **Spec**: [spec.md](file:///Users/jssmy/Documents/projects/open-edu/specs/032-early-exam-finalization/spec.md)

**Input**: Feature specification from `/specs/032-early-exam-finalization/spec.md`

## Summary

Permitir que un participante (estudiante o docente matriculado) finalice voluntariamente un examen con múltiples intentos después de haber enviado al menos un intento (por ejemplo, el intento 1), sin obligarlo a consumir los intentos restantes. El backend registrará la finalización temprana por participante y evaluación en una tabla dedicada (`assessment_finalizations`), bloqueará nuevos intentos en `AssessmentPolicy` y en el caso de uso de inicio/envío, y exigirá que el examen esté finalizado (voluntariamente o por haber agotado `max_attempts`) para considerarlo concluido en el progreso del curso y elegibilidad de certificado. En el frontend, `Assessments/Results.vue` y `Assessments/Review.vue` ofrecerán la acción **Finalizar examen** con diálogo de confirmación (`requestAlertDialog`), mientras `Study/CourseViewer.vue` reflejará el estado **Finalizado**.

## Technical Context

**Language/Version**: PHP 8.4 (Laravel 12/13) + TypeScript / Vue 3 (`<script setup lang="ts">`, Inertia.js v3)  
**Primary Dependencies**: Laravel, Eloquent ORM, Spatie Laravel Permission, Inertia.js v3, Tailwind CSS v3  
**Storage**: PostgreSQL (migración para `assessment_finalizations`)  
**Testing**: Pest 4 (`php artisan test --compact`) + Vitest (`npm test`)  
**Target Platform**: Web SPA (Monolito Modular Laravel + Vue)  
**Project Type**: Web application (monolito modular con arquitectura hexagonal)  
**Performance Goals**: Respuesta inmediata al confirmar finalización (<300ms en operaciones locales); consultas indexadas por `(assessment_id, student_id)` y `(assessment_id, user_id)`  
**Constraints**: Cumplimiento estricto de arquitectura hexagonal (`Domain` y `Application` sin dependencias de Eloquent/Facades), autorización en backend (`AssessmentPolicy`), diálogo de confirmación obligatorio mediante `requestAlertDialog`, y formato PSR-12 vía Laravel Pint  
**Scale/Scope**: Afecta principalmente al módulo `Assessments`, la consulta de elegibilidad en `Progress`, y 3 páginas Vue (`Results.vue`, `Review.vue`, `CourseViewer.vue`)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **I. Monolito Modular con Arquitectura Hexagonal**: PASS. Se añade el caso de uso `FinalizeAssessment` en `app/Modules/Assessments/Application/` y el puerto en `AssessmentRepository`; la persistencia Eloquent queda en `Infrastructure`. Controlador delgado que autoriza e invoca el caso de uso.
- **II. Principios SOLID**: PASS. Caso de uso único (`FinalizeAssessment`), política dedicada (`AssessmentPolicy::finalize`), sin acoplamiento innecesario.
- **III. DRY, KISS, YAGNI**: PASS. Tabla pequeña `assessment_finalizations` y regla unificada `isFinalizedForParticipant` reutilizada entre política, resultados y progreso. Sin reapertura administrativa (YAGNI).
- **IV. Clean Code**: PASS. Nombres explícitos, tipos estrictos en PHP 8.4 y TypeScript, formateo con Pint.
- **V. Frontend con Vue y Componentes Reutilizables**: PASS. Uso de `<script setup lang="ts">` y componentes del sistema de diseño (`Button`, `Badge`, `Alert`, `requestAlertDialog`).
- **VI. Sistema de Diseño**: PASS. Sin estilos ad-hoc; reutiliza tokens y componentes existentes.
- **VII. Calidad y Pruebas**: PASS. Pruebas Feature en Pest cubriendo flujo feliz, confirmación/idempotencia, bloqueo de nuevos intentos y gating de certificado.
- **VIII. Seguridad**: PASS. Autorización por `AssessmentPolicy` verificando matrícula y pertenencia del participante; validaciones exclusivamente garantizadas en servidor.
- **IX. Gestión de Errores y Registros**: PASS. Excepciones de dominio controladas si no tiene intentos enviados o tiene intento en curso.
- **X. Gestión de Dependencias**: PASS. Cero dependencias nuevas.
- **XI. Interfaz y Experiencia de Usuario**: PASS. Confirmación obligatoria con `requestAlertDialog` (variante warning/info) antes de una acción irreversible; nunca `confirm()` nativo.
- **XII. Desarrollo Asistido por IA**: PASS. Alineado con `spec.md` y con `[[REQ-027 - Visualizacion de Respuestas Marcadas y Correccion Correcto Incorrecto en Vista de Examen No Editable]]` en Obsidian.

## Project Structure

### Documentation (this feature)

```text
specs/032-early-exam-finalization/
├── plan.md              # This file
├── research.md          # Phase 0 output
├── data-model.md        # Phase 1 output
├── quickstart.md        # Phase 1 output
├── contracts/
│   └── early-finalization.md
└── tasks.md             # Phase 2 output (/speckit-tasks)
```

### Source Code (repository root)

```text
app/Modules/Assessments/
├── Application/
│   ├── FinalizeAssessment.php                  # Nuevo caso de uso
│   └── GetResults.php                          # Mantiene resultados; estado de finalización expuesto vía repositorio/controlador
├── Domain/
│   └── AssessmentRepository.php                # Métodos finalizeForParticipant / hasFinalized / attemptStats
└── Infrastructure/
    ├── EloquentAssessmentRepository.php        # Implementación Eloquent de finalización y consultas de estado
    ├── Http/
    │   └── AssessmentController.php            # Acción finalize() y props en results() / review()
    ├── Models/
    │   └── AssessmentFinalization.php          # Modelo Eloquent para assessment_finalizations
    └── Policies/
        └── AssessmentPolicy.php                # Actualiza take() y añade finalize()

app/Modules/Progress/
└── Infrastructure/
    ├── EloquentProgressRepository.php          # hasPassedAllPublishedAssessments exige evaluación finalizada
    └── Http/
        └── StudyController.php                 # Expone estado is_finalized / attempts_used / max_attempts por evaluación

database/migrations/
└── YYYY_MM_DD_HHMMSS_create_assessment_finalizations_table.php

routes/
└── web.php                                     # POST /assessments/{assessment}/finalize

resources/js/pages/
├── Assessments/
│   ├── Results.vue                             # Botón "Finalizar examen", confirmación y estado Finalizado
│   └── Review.vue                              # Botón "Finalizar examen", confirmación y estado Finalizado
└── Study/
    └── CourseViewer.vue                        # Badge "Finalizado" y ocultamiento de "Rendir" cuando aplica

tests/Feature/
└── Assessments/
    └── EarlyExamFinalizationTest.php           # Pruebas Feature end-to-end
```

**Structure Decision**: Se mantiene exactamente la estructura de monolito modular existente (`app/Modules/Assessments`, `app/Modules/Progress`, `resources/js/pages/`, `tests/Feature/`), sin crear carpetas base nuevas.

## Complexity Tracking

> Sin violaciones a la Constitución; no se requiere justificación adicional.
