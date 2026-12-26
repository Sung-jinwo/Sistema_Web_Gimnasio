import { leerConfiguracion } from '../ui/page-config';

export function inicializarPagina(Alpine) {
    const config = leerConfiguracion('#productosRoot');
    function productoCrud() {
        return {
            modal: config.modal,
            editando: false,
            showStockModal: false,
            stockTitulo: '',
            url: config.crearUrl,
            form: {},
            nuevo() {
                this.form = {
                    prod_stock_minimo: 5,
                    comision: 0
                };
                this.editando = false;
                this.url = config.crearUrl;
                this.modal = true;
            },
            editar(p) {
                this.form = p;
                this.editando = true;
                this.url = `${config.baseUrl}/${p.id_productos}`;
                this.modal = true;
            }
        }
    }
    
    function editProducto(id) {
        fetch(`/productos/${id}/edit`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            const state = Alpine.$data(document.getElementById('productosRoot'));
            state.form = data;
            state.editando = true;
            state.url = `/productos/${id}`;
            state.modal = true;
        })
        .catch(() => window.notify?.error('No se pudo cargar el producto.'));
    }
    
    let stockProductoId = null;
    
    function verStock(id, nombre) {
        fetch(`/productos/${id}/stock`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(filas => {
            stockProductoId = id;
            const contenedor = document.getElementById('stockFilas');
            contenedor.innerHTML = '';
            filas.forEach(fila => {
                const nombreSede = fila.sede ? fila.sede.sede_nombre : ('Sede ' + fila.fksede);
                const envoltura = document.createElement('div');
                envoltura.className = 'flex items-center justify-between gap-3';
                const etiqueta = document.createElement('label');
                etiqueta.className = 'text-sm font-medium text-gray-700';
                etiqueta.textContent = nombreSede;
                const entrada = document.createElement('input');
                entrada.type = 'number';
                entrada.min = '0';
                entrada.max = '1000000';
                entrada.required = true;
                entrada.name = `stocks[${fila.fksede}]`;
                entrada.value = fila.stock ?? 0;
                entrada.className = 'w-28 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent text-right';
                etiqueta.htmlFor = '';
                envoltura.appendChild(etiqueta);
                envoltura.appendChild(entrada);
                contenedor.appendChild(envoltura);
            });
            const state = Alpine.$data(document.getElementById('productosRoot'));
            state.stockTitulo = nombre || '';
            const nombreEl = document.getElementById('stockProductoNombre');
            if (nombreEl) {
                nombreEl.textContent = nombre || '';
            }
            state.showStockModal = true;
        })
        .catch(() => window.notify?.error('No se pudo cargar el stock.'));
    }
    
    document.addEventListener('submit', (evento) => {
        if (!evento.target || evento.target.id !== 'stockForm') {
            return;
        }
        evento.preventDefault();
        if (stockProductoId === null || stockProductoId === undefined) {
            window.notify?.error('Recarga la página e inténtalo de nuevo.');
            return;
        }
        const formulario = evento.target;
        const boton = formulario.querySelector('[type="submit"]');
        const ajax = window.siggAjax;
        if (ajax) {
            ajax.setButtonLoading(boton, true);
        } else if (boton) {
            boton.disabled = true;
        }
        fetch(`/productos/${stockProductoId}/stock`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': formulario.querySelector('input[name="_token"]').value
            },
            body: new FormData(formulario)
        })
        .then(async (respuesta) => {
            const texto = await respuesta.text();
            let datos = null;
            try {
                datos = texto ? JSON.parse(texto) : null;
            } catch (parseError) {
                throw new Error(`El servidor no devolvió JSON (HTTP ${respuesta.status}). Revisa la consola.`);
            }
            if (!respuesta.ok || !datos) {
                throw datos ?? new Error(`Error HTTP ${respuesta.status} al guardar el stock.`);
            }
            window.notify?.success(datos.message ?? 'Stock actualizado exitosamente.');
            try {
                const total = (datos.stocks || []).reduce((acumulado, fila) => acumulado + Number(fila.stock || 0), 0);
                const celda = document.querySelector(`[data-stock-total="${stockProductoId}"]`);
                if (celda) {
                    celda.textContent = total;
                }
                Alpine.$data(document.getElementById('productosRoot')).showStockModal = false;
            } catch (domError) {
                console.error('[stock] Guardado ok, pero no se pudo refrescar la vista:', domError);
            }
        })
        .catch((error) => {
            console.error('[stock] Falló el guardado:', error);
            const mensajes = [];
            const errores = error && error.errors ? error.errors : null;
            if (errores && typeof errores === 'object') {
                Object.values(errores).forEach((valor) => {
                    if (Array.isArray(valor)) {
                        mensajes.push(...valor);
                    }
                });
            }
            window.notify?.error(mensajes[0] ?? (error && error.message) ?? 'No se pudo guardar el stock.');
        })
        .finally(() => {
            if (ajax) {
                ajax.setButtonLoading(boton, false);
            } else if (boton) {
                boton.disabled = false;
            }
        });
    });
    Alpine.data('productoCrud', productoCrud);
    Object.assign(window, { editProducto, verStock });
}
