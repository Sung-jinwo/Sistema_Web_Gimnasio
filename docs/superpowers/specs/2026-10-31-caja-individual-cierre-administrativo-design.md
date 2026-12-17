# Caja individual y cierre administrativo

## Intención

Cada empleado abre y opera su propia caja. Todas las ventas, abonos, gastos y comisiones generadas durante esa jornada pertenecen exclusivamente a esa caja, incluso cuando un usuario de Redes vende para una sede distinta. El administrador revisa lo generado y es la única persona que ejecuta el cierre.

## Comportamiento acordado

- Local y Redes pueden abrir su propia caja, una por fecha operativa.
- La caja de Local conserva su sede asignada. La caja de Redes puede no tener sede y puede contener operaciones realizadas para distintas sedes, siempre vinculadas a su `fkcaja` individual.
- El administrador no abre una caja en nombre del empleado dentro de este flujo.
- Solo el administrador puede cerrar una caja de empleado.
- La vista principal de Caja contiene solo la apertura y el resumen operativo necesario; no incluye el historial ni el detalle extenso.
- El historial de cajas vive en una página independiente con filtros por empleado y fecha operativa. La fecha queda precargada con el día actual.
- Cada registro del historial abre otra página independiente de detalle con sus ventas, cobros, gastos, comisiones, monto inicial, total esperado, monto total entregado y diferencia total.
- El detalle de una caja abierta refleja lo acumulado hasta el momento de la consulta.
- En una caja cerrada el mismo detalle queda disponible como consulta, sin acciones de modificación.
- El administrador declara el monto total recibido del empleado y confirma el cierre definitivo. No se solicita ni se calcula una entrega o diferencia por cada método de pago.
- Las comisiones mostradas y comprobadas son únicamente las vinculadas a las ventas de esa caja y empleado.
- Una operación histórica sin `fkcaja` solo puede entrar en una caja cuando coincide el empleado y la ventana operativa; además debe coincidir la sede cuando la caja pertenece a un Local. Nunca se agrupa solo por sede.

## Enfoque elegido

Se aplicará un cierre administrativo directo. Se descarta conservar el envío de cierre por parte del empleado y también agregar un estado intermedio de “listo para cierre”, porque ambos agregan pasos que no forman parte de la operación descrita.

## Alcance técnico

- Ajustar autorizaciones para que Local y Redes no puedan cerrar; Administrador sí pueda cerrar cajas abiertas o pendientes de días anteriores.
- Adaptar controlador y servicio para que la declaración del monto total y el cierre definitivo ocurran en una sola operación administrativa y transaccional.
- Mantener la revisión de gastos y comisiones dentro del detalle individual, sin mezclar otros empleados.
- Corregir el alcance de registros históricos sin `fkcaja` agregando el filtro por usuario correspondiente de cada tabla.
- Separar la vista operativa, la página de historial y la página de detalle para evitar aglomeración visual.
- Precargar la fecha operativa actual en el historial y mantener los filtros al navegar.
- Permitir abrir el detalle desde el historial para cajas abiertas y cerradas.
- Agregar pruebas de permisos, aislamiento entre empleados, cálculo de entrega/diferencia, filtros y consulta posterior al cierre.

## Fuera de alcance

- Cajas compartidas entre empleados.
- Cierre general por sede que combine varias cajas.
- Cambios a las reglas de cálculo o liquidación de comisiones.
- Reasignar automáticamente registros históricos ambiguos.

## Criterio de finalización

El flujo queda completo cuando dos empleados pueden operar simultáneamente sin mezclar movimientos, solo Administración puede cerrar cada caja declarando lo recibido, y el detalle filtrado puede consultarse antes y después del cierre con totales correctos.
