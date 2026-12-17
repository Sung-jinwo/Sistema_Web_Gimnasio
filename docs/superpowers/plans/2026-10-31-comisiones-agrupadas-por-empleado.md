# Comisiones agrupadas por empleado Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mostrar una sola fila por empleado en el listado administrativo de comisiones y abrir un modal con las comisiones individuales que componen sus totales filtrados.

**Architecture:** `ComisionController::index()` conservará una consulta base con los filtros actuales, calculará agregados sobre el conjunto completo y paginará grupos por `fkuser`. Para los empleados de la página actual cargará sus comisiones filtradas con relaciones eager-loaded y las adjuntará a cada grupo; Blade renderizará una fila resumen y un modal compartido cuyo contenido cambia según el empleado seleccionado.

**Tech Stack:** Laravel 12, Eloquent, Blade, Alpine.js, Tailwind CSS 4, PHPUnit 11.

**Spec:** `docs/superpowers/specs/2026-10-31-comisiones-agrupadas-por-empleado-design.md`

## Global Constraints

- Solo cambia el listado administrativo `comisiones.index` y los datos preparados para esa vista.
- Los filtros por empleado, estado y fecha afectan resumen, grupos y detalle.
- No modificar cálculos, estados, aprobación, observación, liquidación, auditoría, `Mis comisiones`, esquema ni migraciones.
- Reutilizar `x-modal-form`, los componentes de badges y el patrón responsive registrado.
- Mantener todo texto de dominio en español.

## Review Focus

- Un empleado con varias comisiones debe producir exactamente una fila y sumas aritméticas correctas.
- Dos empleados deben permanecer separados aunque sus comisiones compartan fecha y estado.
- Los filtros de empleado, estado y fecha deben excluir las mismas comisiones del grupo, resumen y modal.
- La paginación debe conservar los parámetros de filtro y no mezclar detalles de empleados fuera de la página actual.
- Un resultado vacío debe mostrar el estado vacío de la tabla sin renderizar modales huérfanos.

---

### Task 1: Consulta agrupada y contrato de datos

**Files:**
- Modify: `app/Http/Controllers/ComisionController.php:23-70`
- Test: `tests/Feature/Comisiones/FlujoRevisionTest.php`

**Interfaces:**
- Consumes: filtros GET `empleado`, `estado`, `fecha` y relaciones `usuario`, `venta.alumno`, `venta.producto`.
- Produces: paginator `$gruposEmpleados`; cada elemento expone `fkuser`, `usuario`, `cantidad`, `total_base`, `total_penalizaciones`, `total_final` y `comisiones`; `$resumen` representa todo el conjunto filtrado.

- [ ] **Step 1: Escribir la prueba fallida `test_indice_agrupa_comisiones_por_empleado_con_totales_y_detalles()`**

Crear dos ventas/comisiones para `$this->vendedor` y una para otro empleado. Solicitar `route('comisiones.index')` como administrador y afirmar mediante `assertViewHas` que hay dos grupos, que el grupo del vendedor tiene `cantidad = 2`, dos detalles y sumas iguales a sus registros reales.

- [ ] **Step 2: Ejecutar la prueba y confirmar RED**

Run: `php artisan test --filter=test_indice_agrupa_comisiones_por_empleado_con_totales_y_detalles`

Expected: FAIL porque la vista todavía recibe `$comisiones` individuales y no `$gruposEmpleados`.

- [ ] **Step 3: Implementar el agrupamiento mínimo en `ComisionController::index()`**

Construir una consulta base sin mutarla, aplicar los tres filtros una sola vez, calcular `SUM` sobre clones, agrupar/paginar por `fkuser`, cargar solo los detalles de los empleados presentes en la página y transformar la colección del paginator al contrato descrito. Usar `withQueryString()`.

- [ ] **Step 4: Escribir la prueba fallida `test_indice_aplica_los_mismos_filtros_al_resumen_grupo_y_detalle()`**

Crear comisiones del mismo empleado con estados y fechas distintos; solicitar un estado y fecha concretos y afirmar que cantidad, detalle y total contienen solo la comisión coincidente.

- [ ] **Step 5: Ejecutar las pruebas de agrupamiento y confirmar GREEN**

Run: `php artisan test --filter='test_indice_(agrupa|aplica)'`

Expected: 2 tests PASS.

### Task 2: Tabla resumen y modal de detalle

**Files:**
- Modify: `resources/views/comisiones/index.blade.php:1-120`
- Test: `tests/Feature/Comisiones/FlujoRevisionTest.php`

**Interfaces:**
- Consumes: `$gruposEmpleados` y `$resumen` de Task 1.
- Produces: filas `tr[data-empleado-id]`, botón `Detalle`, y un `x-modal-form` con filas `tr[data-comision-id]` del empleado seleccionado.

- [ ] **Step 1: Escribir la prueba fallida `test_indice_renderiza_una_fila_por_empleado_y_detalles_dentro_del_modal()`**

Crear dos comisiones para el mismo empleado, cargar el índice, parsear el HTML con `DOMDocument`/`DOMXPath` y afirmar: una fila principal para ese empleado, dos filas de comisión en su detalle, presencia del título del modal y ausencia del texto `Por empleado y día`.

- [ ] **Step 2: Ejecutar la prueba y confirmar RED**

Run: `php artisan test --filter=test_indice_renderiza_una_fila_por_empleado_y_detalles_dentro_del_modal`

Expected: FAIL porque la vista actual renderiza una fila principal por comisión y el bloque externo.

- [ ] **Step 3: Reemplazar el bloque y la tabla en `comisiones/index.blade.php`**

Eliminar `Por empleado y día`; inicializar Alpine con el empleado seleccionado; renderizar columnas `Empleado`, `Comisiones`, `Base`, `Penalizaciones`, `Total final`, `Detalle`; abrir un único `x-modal-form` con la tabla de fecha, venta/alumno, tipo, base, penalización, final, estado y enlace a `comisiones.show`.

- [ ] **Step 4: Confirmar GREEN y ejecutar pruebas del módulo**

Run: `php artisan test tests/Feature/Comisiones/FlujoRevisionTest.php tests/Unit/Services/CommissionServiceTest.php`

Expected: todos los tests PASS.

- [ ] **Step 5: Verificar build y comportamiento visual**

Run: `npm run build`

Expected: Vite termina con exit code 0. En navegador: un empleado con dos comisiones ocupa una fila; el modal muestra dos filas; desktop y móvil no desbordan.

### Task 3: Verificación global

**Files:**
- Verify only.

**Interfaces:**
- Consumes: salida terminada de Tasks 1 y 2.
- Produces: evidencia de no regresión.

- [ ] **Step 1: Ejecutar formato PHP sobre archivos modificados**

Run: `vendor/bin/pint app/Http/Controllers/ComisionController.php tests/Feature/Comisiones/FlujoRevisionTest.php`

Expected: exit code 0.

- [ ] **Step 2: Ejecutar la suite completa**

Run: `php artisan test`

Expected: 0 failures; reportar el conteo exacto de tests y assertions.

