# Quickstart Validation Guide: Alumnos Inscritos y Exámenes Rendidos por Clase

**Feature**: `031-teacher-class-students-exams` | **Date**: 2026-11-26

## Prerrequisitos

- Entorno local Laravel + Vite operativo (`composer run dev` o `php artisan serve` + `npm run dev`).
- Base de datos migrada y con datos de prueba (o ejecución mediante suite Pest).

## Escenarios de Validación End-to-End

### 1. Pruebas Automatizadas (Backend)
Ejecutar la suite específica de la feature:
```bash
php artisan test --compact tests/Feature/Scheduling/TeacherClassStudentsExamsTest.php
```
**Resultado esperado**:
- Docente asignado (a la oferta o a una sesión) ve únicamente los alumnos inscritos en esa clase.
- Paginación y búsqueda `?q=` filtran correctamente por nombre, correo o documento.
- Docente no asignado recibe `403 Forbidden` al intentar ver alumnos o exámenes de la clase.
- Alumno no inscrito en la clase retorna `404 Not Found`.
- En exámenes con múltiples intentos completados, se muestra y revisa únicamente el último intento completado.
- Exámenes `in_progress` se muestran como "En curso" sin exponer respuestas correctas ni permitir edición.

### 2. Verificación de Calidad y Tipado
```bash
vendor/bin/pint --dirty --format agent && npm run typecheck && npm run lint
```
**Resultado esperado**: Cero errores de formato PHP, cero errores de TypeScript en Vue y cero errores de ESLint.

### 3. Validación Manual en Navegador
1. Iniciar sesión como docente con al menos una clase asignada.
2. Ir a `/my/classes` y hacer clic en **Ver alumnos** en una tarjeta de clase.
3. Verificar el listado paginado de alumnos inscritos, su avance y el resumen `X / Y rendidos`.
4. Probar el buscador por nombre/documento y verificar que la URL actualiza `?q=...`.
5. Hacer clic en **Ver exámenes** en la fila de un alumno y comprobar que solo aparecen las evaluaciones del curso de esa clase.
6. En un examen completado, hacer clic en **Ver detalle / Revisar** y confirmar que abre `Assessments/Review` en modo solo lectura con el último intento completado.
