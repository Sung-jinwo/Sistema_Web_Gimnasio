# Comisiones agrupadas por empleado

## Intención

El listado administrativo de comisiones debe resumir a cada empleado una sola vez. El administrador necesita ver inmediatamente cuánto ha acumulado cada empleado y consultar las ventas que originaron ese total sin duplicar empleados en la tabla principal.

## Resultado esperado

- La tabla principal mostrará una fila por empleado dentro de los filtros activos.
- Cada fila mostrará cantidad de comisiones, total base, penalizaciones y total final.
- El botón `Detalle` abrirá un modal con una tabla de todas las comisiones individuales de ese empleado incluidas en el filtro actual.
- El detalle identificará fecha, venta o alumno, tipo, base, penalización, importe final, estado y enlace al detalle individual existente.
- Los totales superiores seguirán representando el conjunto filtrado completo.
- Se eliminará el bloque externo `Por empleado y día`, porque su información quedará integrada en la tabla.

## Alcance y restricciones

- Solo cambia el listado administrativo `comisiones.index` y los datos preparados para esa vista.
- Los filtros por empleado, estado y fecha deben afectar tanto al resumen como al contenido de cada modal.
- Se conservarán permisos, cálculos, estados, aprobación, observación, liquidación, auditoría y la vista `Mis comisiones`.
- No se modificarán tablas ni migraciones.
- El modal reutilizará `x-modal-form`, el patrón responsive y los estilos registrados en el sistema de interfaz.

## Enfoques considerados

1. **Modal con tabla de detalle — elegido.** Mantiene el resumen limpio, evita salir del listado y se adapta al patrón de formularios/modales del sistema.
2. **Página separada por empleado.** Escala mejor para miles de registros, pero añade navegación, ruta y una vista nueva innecesarias para esta corrección.
3. **Fila desplegable dentro de la tabla.** Reduce navegación, pero complica la tabla responsive y genera una tabla anidada difícil de leer en móvil.

## Pruebas de aceptación

- Dos comisiones del mismo empleado producen una sola fila principal con cantidad `2` y sumas correctas.
- Comisiones de empleados distintos producen filas separadas.
- El modal del empleado contiene exactamente sus comisiones incluidas por los filtros activos.
- El bloque externo `Por empleado y día` deja de renderizarse.
- Los módulos de cálculo y revisión de comisiones continúan pasando sus pruebas existentes.
