import { obtenerJson } from '../http';

export function inicializarPagina(Alpine) {
    async function editGasto(id) {
        try {
            const gasto = await obtenerJson(`/gastos/${id}/edit`);
            const form = document.getElementById('gastoForm');
            form.action = `/gastos/${id}`;

            let method = form.querySelector('[name="_method"]');
            if (!method) {
                method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                form.appendChild(method);
            }
            method.value = 'PUT';

            for (const campo of ['gas_concepto', 'fkcategoria', 'gas_monto', 'fkmetodo', 'gas_observacion']) {
                const control = document.getElementById(campo);
                if (control) control.value = gasto[campo] ?? '';
            }
            Alpine.$data(document.getElementById('gastosRoot')).showRegistrarModal = true;
        } catch (error) {
            window.notify?.error(error.message);
        }
    }
    Object.assign(window, { editGasto });
}
