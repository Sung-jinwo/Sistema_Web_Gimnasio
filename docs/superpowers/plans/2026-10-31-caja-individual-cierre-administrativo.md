# Caja Individual y Cierre Administrativo Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Separar la operación, el historial y el detalle de cajas, manteniendo cada caja aislada por empleado y reservando el cierre definitivo al administrador.

**Architecture:** `CajaController@index` quedará como pantalla operativa ligera; `historial()` listará cajas filtradas y `show()` presentará el detalle individual. `CashClosingService` calculará el alcance por `fkcaja` y, para datos legacy, por usuario+sede+ventana operativa; el cierre administrativo recibirá un único monto total entregado y persistirá el resultado en una transacción.

**Tech Stack:** Laravel 12, PHP 8.2, Blade, Alpine.js, Tailwind CSS 4, PHPUnit, SQLite in-memory.

**Spec:** `docs/superpowers/specs/2026-10-31-caja-individual-cierre-administrativo-design.md`

## Global Constraints

- Todo texto de interfaz, validación y dominio permanece en español.
- Local y Redes abren exclusivamente su propia caja; solo Administrador puede cerrarla.
- La caja de Redes admite `fksede=null` y sus operaciones pueden pertenecer a distintas sedes si conservan el mismo `fkcaja`.
- No se agrega conciliación de monto entregado ni diferencia por método de pago.
- El historial y el detalle no permanecen dentro de la vista operativa principal.
- Las operaciones críticas de cierre usan `DB::transaction()` y `AuditService`.
- Se preservan las modificaciones locales ajenas ya presentes en el worktree.

## Review Focus

- Una operación legacy sin `fkcaja` de otro empleado, aunque comparta sede y horario, no debe aparecer ni sumar en la caja seleccionada; Task 1 lo prueba.
- Un usuario Redes sin sede debe poder abrir su caja y registrar en ella ventas destinadas a distintas sedes; Task 1 lo prueba.
- Un usuario Local o Redes que invoque directamente la ruta de cierre debe recibir 403; Task 2 lo prueba.
- Una caja cerrada debe seguir siendo consultable desde su detalle, pero sin formulario de cierre; Task 3 lo prueba.
- El historial sin filtros explícitos debe usar la fecha operativa actual, mientras una fecha solicitada debe conservarse; Task 3 lo prueba.
- Dos solicitudes de cierre sobre la misma caja no deben cerrarla dos veces ni sobrescribir el primer resultado; Task 2 lo prueba.

---

### Task 1: Aislar operaciones y comisiones por caja y empleado

**Files:**
- Create: `database/migrations/2026_10_31_000003_make_cajas_fksede_nullable.php`
- Modify: `app/Services/CashClosingService.php`
- Modify: `tests/Unit/Services/CashClosingServiceTest.php`
- Modify: `tests/Feature/Caja/CajaPorEmpleadoTest.php`

**Interfaces:**
- Consumes: columnas de usuario `ventas.fkusers`, `abonos.fkuser` y `gastos.fkuser`.
- Produces: `cajas.fksede` nullable; `alcanceCaja($query, Caja $caja, string $colFecha, string $colUsuario)` usado por ventas, abonos y gastos.

- [ ] **Step 1: Escribir la prueba fallida de aislamiento legacy**

Agregar `test_legacy_operations_without_cash_box_are_scoped_to_the_employee()` creando dos empleados, dos cajas simultáneas en la misma sede y abonos sin `fkcaja`; verificar que `calcularMontoEsperado($cajaEmpleadoA)` solo incluya el abono cuyo `fkuser` sea el empleado A. Agregar una prueba feature donde Redes con `fksede=null` abre una caja y registra en esa misma caja ventas para dos sedes distintas.

- [ ] **Step 2: Ejecutar la prueba y confirmar el fallo**

Run: `php artisan test tests/Unit/Services/CashClosingServiceTest.php --filter=legacy_operations_without_cash_box`

Run: `php artisan test tests/Feature/Caja/CajaPorEmpleadoTest.php --filter=redes_sin_sede`

Expected: FAIL porque el abono del empleado B también se suma por compartir sede y horario y la FK actual impide abrir una caja sin sede.

- [ ] **Step 3: Corregir el alcance legacy**

Crear una migración reversible que haga nullable `cajas.fksede`; el `down()` debe negarse con una excepción clara si existen cajas sin sede. Modificar `alcanceCaja($query, Caja $caja, string $colFecha, string $colUsuario)` para exigir `where($colUsuario, $caja->fkuser)` dentro de la rama `whereNull('fkcaja')` y aplicar `fksede` solo cuando la caja tenga sede. Pasar `fkusers` desde `obtenerVentas()` y `fkuser` desde `obtenerPagos()` y `obtenerGastosAprobados()`.

- [ ] **Step 4: Ejecutar las pruebas del servicio**

Run: `php artisan test tests/Unit/Services/CashClosingServiceTest.php tests/Feature/Caja/CajaPorEmpleadoTest.php`

Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_10_31_000003_make_cajas_fksede_nullable.php app/Services/CashClosingService.php tests/Unit/Services/CashClosingServiceTest.php tests/Feature/Caja/CajaPorEmpleadoTest.php
git commit -m "fix: aislar operaciones legacy por empleado"
```

### Task 2: Convertir el cierre en una acción administrativa directa

**Files:**
- Modify: `app/Policies/CajaPolicy.php`
- Modify: `app/Http/Controllers/CajaController.php`
- Modify: `app/Services/CashClosingService.php`
- Modify: `tests/Feature/Caja/CajaPorEmpleadoTest.php`
- Modify: `tests/Feature/Caja/CierreDiarioCajaTest.php`
- Modify: `tests/Feature/Redes/RedesAlcancePropioTest.php`

**Interfaces:**
- Consumes: `CashClosingService::calcularMontoEsperado(Caja): float`, estados `abierta` y `pendiente_cierre`.
- Produces: `CashClosingService::cerrarCaja(Caja $caja, float $montoEntregado, int $adminId, ?string $observacion = null): Caja`; `CajaPolicy::cerrar(User, Caja): bool` exclusivo de Administrador.

- [ ] **Step 1: Escribir pruebas fallidas de permisos y cierre total**

Actualizar/agregar pruebas para afirmar: Administrador no abre cajas operativas; Local y Redes reciben 403 al hacer `POST caja.cierre`; Administrador cierra una caja abierta ajena con `monto_entregado`; la caja queda `cerrada`, registra `revisada_por`, `fecha_cierre`, `total_ingresos_esperado`, `monto_entregado` y `diferencia`; gastos o comisiones sin resolver bloquean el cierre; una segunda solicitud no sobrescribe el primer resultado y devuelve error de validación.

- [ ] **Step 2: Ejecutar las pruebas enfocadas y confirmar el fallo**

Run: `php artisan test tests/Feature/Caja/CajaPorEmpleadoTest.php tests/Feature/Caja/CierreDiarioCajaTest.php tests/Feature/Redes/RedesAlcancePropioTest.php`

Expected: FAIL porque empleados aún pueden enviar cierres y el controlador espera importes por método.

- [ ] **Step 3: Restringir la policy**

Cambiar `CajaPolicy::abrir(User $user): bool` para permitir Local y Redes, no Administrador. Cambiar `CajaPolicy::cerrar(User $user, Caja $caja): bool` para permitir solo Administrador cuando el estado sea `abierta` o `pendiente_cierre`.

- [ ] **Step 4: Adaptar la entrada HTTP del cierre**

En `CajaController::cierre(Request $request, $id)`, validar `monto_entregado` como `required|numeric|min:0` y `observacion` como `nullable|string|max:1000`; llamar a la nueva firma de `cerrarCaja()` y responder con el mensaje `Caja cerrada y entrega verificada.`.

- [ ] **Step 5: Implementar el cierre transaccional e idempotente por estado**

En `CashClosingService::cerrarCaja(Caja $caja, float $montoEntregado, int $adminId, ?string $observacion = null): Caja`, recargar con `lockForUpdate()`, rechazar estados distintos de `abierta`/`pendiente_cierre`, bloquear si existen gastos o comisiones por resolver, calcular totales, persistir el cierre y revisor, generar/vincular comisiones de la caja y auditar dentro del flujo transaccional.

- [ ] **Step 6: Ejecutar las pruebas enfocadas**

Run: `php artisan test tests/Feature/Caja/CajaPorEmpleadoTest.php tests/Feature/Caja/CierreDiarioCajaTest.php tests/Feature/Redes/RedesAlcancePropioTest.php`

Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Policies/CajaPolicy.php app/Http/Controllers/CajaController.php app/Services/CashClosingService.php tests/Feature/Caja/CajaPorEmpleadoTest.php tests/Feature/Caja/CierreDiarioCajaTest.php tests/Feature/Redes/RedesAlcancePropioTest.php
git commit -m "feat: reservar cierre de caja al administrador"
```

### Task 3: Separar vista operativa, historial y detalle

**Files:**
- Modify: `routes/web.php`
- Modify: `app/Http/Controllers/CajaController.php`
- Modify: `resources/views/caja/index.blade.php`
- Create: `resources/views/caja/historial.blade.php`
- Create: `resources/views/caja/show.blade.php`
- Modify: `tests/Feature/Caja/CajaPorEmpleadoTest.php`
- Modify: `tests/Feature/Caja/CierreDiarioCajaTest.php`

**Interfaces:**
- Consumes: cálculos públicos de `CashClosingService` y autorizaciones `view`, `viewAny`, `cerrar`, `verPdf`.
- Produces: rutas GET `caja.historial` (`/caja/historial`) y `caja.show` (`/caja/{caja}`); acciones `CajaController::historial(Request)` y `CajaController::show(Caja)`.

- [ ] **Step 1: Escribir pruebas fallidas de navegación, filtros y detalle**

Probar que: `caja.index` no contiene la tabla de historial ni el detalle extenso; `caja.historial` precarga/filtra por `fecha_operativa=today()` y acepta `empleado`; Local/Redes solo ven sus cajas; cada fila enlaza a `caja.show`; `caja.show` presenta solo operaciones y comisiones de la caja seleccionada; una caja abierta muestra el formulario de cierre solo al Administrador; una cerrada muestra sus totales sin formulario.

- [ ] **Step 2: Ejecutar las pruebas y confirmar el fallo**

Run: `php artisan test tests/Feature/Caja/CajaPorEmpleadoTest.php tests/Feature/Caja/CierreDiarioCajaTest.php`

Expected: FAIL porque las rutas/vistas separadas aún no existen y `index` contiene todo.

- [ ] **Step 3: Registrar rutas en orden no ambiguo**

Agregar `GET /caja/historial` antes de `GET /caja/{caja}` y nombrarlas `caja.historial` y `caja.show`, manteniéndolas dentro de `permission:caja.ver`.

- [ ] **Step 4: Implementar `CajaController::historial(Request $request)`**

Autorizar `viewAny`; usar `fecha` solicitada o `today()->toDateString()` como valor efectivo; filtrar por `fecha_operativa`; permitir filtro `empleado` solo al Administrador; restringir `fkuser=auth()->id()` para otros roles; cargar `usuario` y `sede`; paginar 15 y enviar `fechaOperativa`, `empleados` y filtros a la vista.

- [ ] **Step 5: Implementar `CajaController::show(Caja $caja)`**

Autorizar `view`; cargar relaciones de usuario/sede/revisor; obtener operaciones, ventas, pagos, gastos, comisiones y monto esperado desde `CashClosingService`; devolver `caja.show` con los totales actuales o persistidos según el estado.

- [ ] **Step 6: Reducir `caja.index` a la operación actual**

Mantener apertura propia, avisos pertinentes y acceso visible a `caja.historial`; retirar filtros, tabla histórica, panel de detalle, revisión de comisiones y formularios de cierre de esta vista.

- [ ] **Step 7: Crear la página de historial**

Crear `resources/views/caja/historial.blade.php` con filtros de fecha operativa precargada y empleado para Administrador, tabla responsive con empleado, sede, fecha, apertura/cierre, totales y estado, y enlace de detalle en todas las cajas abiertas o cerradas.

- [ ] **Step 8: Crear la página de detalle y cierre administrativo**

Crear `resources/views/caja/show.blade.php` con resumen de titular/fecha/estado, ventas, cobros, gastos y comisiones aisladas, total esperado, total entregado y diferencia total. Conservar aquí las acciones administrativas existentes para resolver gastos y comisiones; deshabilitar el cierre mientras haya pendientes. Mostrar modal/formulario de `monto_entregado` y observación solo cuando `@can('cerrar', $caja)`; para cerradas mostrar PDF cuando corresponda.

- [ ] **Step 9: Ejecutar pruebas de caja y build de vistas/assets**

Run: `php artisan test tests/Feature/Caja/CajaPorEmpleadoTest.php tests/Feature/Caja/CierreDiarioCajaTest.php`

Expected: PASS.

Run: `npm run build`

Expected: exit code 0.

- [ ] **Step 10: Commit**

```bash
git add routes/web.php app/Http/Controllers/CajaController.php resources/views/caja/index.blade.php resources/views/caja/historial.blade.php resources/views/caja/show.blade.php tests/Feature/Caja/CajaPorEmpleadoTest.php tests/Feature/Caja/CierreDiarioCajaTest.php
git commit -m "feat: separar historial y detalle de cajas"
```

### Task 4: Verificación integral del módulo

**Files:**
- Modify only if a regression directly caused by Tasks 1-3 is found.

**Interfaces:**
- Consumes: rutas, servicios, policy y vistas terminadas en Tasks 1-3.
- Produces: evidencia de que el módulo de caja y sus integraciones inmediatas funcionan sin ampliar alcance.

- [ ] **Step 1: Ejecutar suites relacionadas**

Run: `php artisan test tests/Unit/Services/CashClosingServiceTest.php tests/Unit/Services/CommissionServiceTest.php tests/Feature/Caja tests/Feature/Comisiones/FlujoRevisionTest.php tests/Feature/Redes/RedesAlcancePropioTest.php tests/Feature/Ventas/VentaTest.php`

Expected: PASS; si aparece un fallo preexistente de factory/FK, documentarlo separadamente y comprobar que no nace del diff.

- [ ] **Step 2: Ejecutar formato en archivos PHP modificados**

Run: `./vendor/bin/pint app/Policies/CajaPolicy.php app/Http/Controllers/CajaController.php app/Services/CashClosingService.php tests/Unit/Services/CashClosingServiceTest.php tests/Feature/Caja tests/Feature/Redes/RedesAlcancePropioTest.php`

Expected: exit code 0.

- [ ] **Step 3: Repetir pruebas después del formato**

Run: `php artisan test tests/Unit/Services/CashClosingServiceTest.php tests/Feature/Caja tests/Feature/Redes/RedesAlcancePropioTest.php`

Expected: PASS.

- [ ] **Step 4: Revisar el diff final contra el diseño**

Confirmar que no exista cierre para empleados, conciliación por método, mezcla por sede, historial embebido en `caja.index` ni cambios fuera del módulo causados por esta implementación.

- [ ] **Step 5: Commit final si hubo correcciones de regresión**

```bash
git add <solo-archivos-corregidos>
git commit -m "test: verificar flujo individual de caja"
```
