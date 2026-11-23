# Quickstart Validation Guide: Visibilidad de la Presentación del Curso

**Feature**: `023-course-presentation-visibility` | **Date**: 2026-11-23

## Prerrequisitos
- Entorno PHP 8.4 + Composer + Node.js instalados.
- Base de datos de pruebas configurada para Pest (`phpunit.xml`).

## 1. Validación Automatizada

### Backend (Pest)
Ejecutar las pruebas de estudio, clases de docente y presentación de cursos:
```bash
php artisan test --compact --filter=Study
php artisan test --compact --filter=TeacherClass
```
**Resultado esperado**: Todas las pruebas pasan verificando que `StudyController@show` y `TeacherClassController@viewer` entregan `description`, `objectives` e `intro_video_embed_url` cuando están configurados y respetan la autorización por rol.

### Frontend (Vitest)
Ejecutar las pruebas unitarias del visor `CourseViewer.vue`:
```bash
npx vitest run resources/js/__tests__/CourseViewerResume.test.ts
```
**Resultado esperado**:
- Sin avance previo y con presentación configurada: abre en el paso inicial "Presentación del curso", muestra video/descripción/objetivos configurados y avanza a la lección 1 con "Siguiente →".
- Con avance previo: reanuda en la última lección completada y permite volver a la presentación desde el temario o con "← Anterior" desde la lección 1.
- Sin presentación configurada: omite el paso inicial y abre directamente en la lección 1 (o en el estado vacío si tampoco hay lecciones).
- Con presentación configurada y 0 lecciones: muestra la presentación del curso en lugar del estado vacío.

### Formato de Código
```bash
vendor/bin/pint --dirty --format agent
```

## 2. Validación Manual End-to-End
1. Como **Administrador**, crear o editar un curso definiendo descripción, objetivos y URL de video de presentación (YouTube o Vimeo).
2. Como **Docente** asignado a una clase de ese curso, ingresar a **Mis Clases** → abrir el visor de clase: verificar que el paso inicial muestra "Presentación del curso" con el video reproducible, descripción y objetivos, y que al avanzar a las lecciones se mantiene la opción de marcar/desmarcar lecciones dictadas.
3. Como **Estudiante** matriculado (sin avance previo), ingresar al curso: verificar que el paso inicial muestra "Presentación del curso" y al pulsar "Siguiente →" pasa a la primera lección sin afectar el contador de progreso.
4. Como **Estudiante** con la lección 1 completada, volver a ingresar al curso: verificar que reanuda en la lección 1 y puede consultar "Presentación del curso" desde el temario lateral o pulsando "← Anterior".
