# Quickstart Validation Guide: Visibilidad de Respuestas Marcadas antes de Finalizar el Examen

**Feature**: `033-exam-answers-before-finalization`

## Prerrequisitos

- Dependencias PHP y JS instaladas (`composer install`, `npm install`).
- Base de datos de pruebas configurada para Pest.

## Escenarios de Validación

### 1. Pruebas automatizadas (Pest)

```bash
php artisan test --compact tests/Feature/Assessments/
```

**Resultados esperados**:
- Un participante con 1 de 2 intentos enviados (`isFinalized = false`) que accede a `/assessments/{id}/review` recibe `isFinalized = false` y `questions = []` (sin `student_answer` ni `is_correct`).
- Al iniciar el intento 2 en `/assessments/{id}/take`, `assessment.questions` no incluye respuestas previas.
- Tras finalizar el examen (anticipadamente o agotando `max_attempts`), `/assessments/{id}/review` retorna `isFinalized = true` y `questions` con `student_answer` y `is_correct`.
- Un docente que consulta `/assessments/{id}/review?student_id={studentId}` sigue viendo `questions` con `student_answer` e `is_correct` aunque el estudiante no haya finalizado.

### 2. Verificación de formato y compilación

```bash
vendor/bin/pint --dirty --format agent
```
