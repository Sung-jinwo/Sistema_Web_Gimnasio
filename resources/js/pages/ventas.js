import { obtenerJson } from '../http';
import { leerConfiguracion } from '../ui/page-config';

function ventasApp() {
    const config = leerConfiguracion();
    return {
        modalProductos: config.modalProductos,
        modalMembresia: config.modalMembresia,
        modalAnular: false,
        anularId: null,
        metodos: [],
        cargandoProductos: false,
        datosProductosOk: false,
        cargandoMembresia: false,
        datosMembresiaOk: false,
        carrito: [],
        busquedaProducto: '',
        resultadosProductos: [],
        buscandoProductos: false,
        errorBusquedaProductos: '',
        errorCargaProductos: '',
        sinAlumno: config.sinAlumno,
        alumno: null,
        busquedaAlumno: '',
        resultados: [],
        buscandoAlumno: false,
        errorBusquedaAlumno: '',
        membresiaId: '',
        membresiaSeleccionada: null,
        busquedaMembresia: '',
        resultadosMembresias: [],
        buscandoMembresias: false,
        errorBusquedaMembresias: '',
        errorCargaMembresia: '',
        fechaInicioMembresia: config.fechaInicio,
        montoProducto: Number(config.monto1),
        montoProducto2: Number(config.monto2),
        segundoPagoProducto: config.segundoPago,
        montoMembresia: Number(config.monto1),
        montoMembresia2: Number(config.monto2),
        segundoPagoMembresia: config.segundoPago,
        membresiaAnonima: false,
        get pagadoProducto() {
            return Number(this.montoProducto || 0) + Number(this.montoProducto2 || 0);
        },
        get pagadoMembresia() {
            return Number(this.montoMembresia || 0) + Number(this.montoMembresia2 || 0);
        },
        get total() {
            return this.carrito.reduce((s, i) => s + Number(i.prod_precio) * Number(i.cantidad), 0);
        },
        get membresiaTieneRangoFijo() {
            return Boolean(this.membresiaSeleccionada?.fecha_inicio_fija && this.membresiaSeleccionada?.fecha_fin_fija);
        },
        get fechaInicioVigencia() {
            return this.membresiaTieneRangoFijo
                ? this.membresiaSeleccionada.fecha_inicio_fija.substring(0, 10)
                : this.fechaInicioMembresia;
        },
        get fechaFinVigencia() {
            if (!this.membresiaSeleccionada) return '';
            if (this.membresiaTieneRangoFijo) return this.membresiaSeleccionada.fecha_fin_fija.substring(0, 10);
            if (!this.fechaInicioMembresia) return '';

            const fecha = new Date(`${this.fechaInicioMembresia}T00:00:00`);
            fecha.setDate(fecha.getDate() + Math.max(0, Number(this.membresiaSeleccionada.mem_duracion) - 1));

            return `${fecha.getFullYear()}-${String(fecha.getMonth() + 1).padStart(2, '0')}-${String(fecha.getDate()).padStart(2, '0')}`;
        },
        async restaurarModal() {
            if (this.modalProductos) await this.cargarMetodosProductos(this.sinAlumno);
            if (this.modalMembresia) await this.cargarMetodosMembresia();
        },
        async aperturaDesdeAlumno() {
            const dni = config.dni;
            if (config.abrir !== 'membresia' || !dni) return;
            await this.abrirMembresia();
            this.busquedaAlumno = String(dni).replace(/\D/g, '');
            await this.buscarAlumno();
            if (this.busquedaAlumno === String(dni).replace(/\D/g, '') && this.resultados.length === 1) {
                this.seleccionarAlumno(this.resultados[0]);
            }
        },
        async cargarMetodosProductos(rapida) {
            this.errorCargaProductos = '';
            if (this.datosProductosOk) return;
            this.cargandoProductos = true;
            try {
                const url = rapida ? config.urls.rapida : config.urls.producto;
                const datos = await obtenerJson(url);
                this.metodos = datos.metodos;
                this.datosProductosOk = true;
            } catch (error) {
                this.errorCargaProductos = error.message;
            } finally {
                this.cargandoProductos = false;
            }
        },
        async cargarMetodosMembresia() {
            this.errorCargaMembresia = '';
            if (this.datosMembresiaOk) return;
            this.cargandoMembresia = true;
            try {
                const datos = await obtenerJson(config.urls.membresia);
                this.metodos = datos.metodos;
                this.datosMembresiaOk = true;
            } catch (error) {
                this.errorCargaMembresia = error.message;
            } finally {
                this.cargandoMembresia = false;
            }
        },
        async abrirProductos(rapida) {
            this.sinAlumno = rapida;
            this.carrito = [];
            this.reiniciarAlumno();
            this.busquedaProducto = '';
            this.resultadosProductos = [];
            this.montoProducto = 0;
            this.montoProducto2 = 0;
            this.segundoPagoProducto = false;
            this.modalProductos = true;
            await this.cargarMetodosProductos(rapida);
        },
        async abrirMembresia() {
            this.montoMembresia = 0;
            this.montoMembresia2 = 0;
            this.segundoPagoMembresia = false;
            this.membresiaAnonima = false;
            this.reiniciarAlumno();
            this.limpiarMembresia();
            this.modalMembresia = true;
            await this.cargarMetodosMembresia();
        },
        agregar(p) {
            let i = this.carrito.find(x => x.id_productos === p.id_productos);
            if (i) {
                if (i.cantidad < p.prod_cantidad) i.cantidad++;
            } else {
                this.carrito.push({ ...p, cantidad: 1 });
            }
            this.montoProducto = this.total;
        },
        reiniciarAlumno() {
            this.alumno = null;
            this.busquedaAlumno = '';
            this.resultados = [];
            this.buscandoAlumno = false;
            this.errorBusquedaAlumno = '';
        },
        seleccionarAlumno(alumno) {
            if (alumno.autorizacion_pendiente) {
                this.alumno = null;
                this.resultados = [];
                this.errorBusquedaAlumno = 'Menor pendiente de autorización. Abre su ficha y verifica el documento firmado del apoderado antes de vender.';
                return;
            }
            this.alumno = alumno;
            this.busquedaAlumno = String(alumno.alum_numDoc);
            this.resultados = [];
        },
        async buscarAlumno() {
            const consulta = this.busquedaAlumno.replace(/\D/g, '');
            this.busquedaAlumno = consulta;
            this.errorBusquedaAlumno = '';

            if (this.alumno && consulta !== String(this.alumno.alum_numDoc)) {
                this.alumno = null;
            }
            if (consulta.length < 3) {
                this.resultados = [];
                this.buscandoAlumno = false;
                return;
            }

            this.buscandoAlumno = true;
            try {
                const resultados = await obtenerJson(`${config.urls.alumnos}?q=${encodeURIComponent(consulta)}`);
                if (this.busquedaAlumno === consulta) this.resultados = resultados;
            } catch (error) {
                if (this.busquedaAlumno === consulta) {
                    this.resultados = [];
                    this.errorBusquedaAlumno = error.message;
                }
            } finally {
                if (this.busquedaAlumno === consulta) this.buscandoAlumno = false;
            }
        },
        async buscarProductos() {
            const consulta = this.busquedaProducto.trim();
            this.errorBusquedaProductos = '';
            if (consulta.length < 2) {
                this.resultadosProductos = [];
                this.buscandoProductos = false;
                return;
            }

            this.buscandoProductos = true;
            try {
                const resultados = await obtenerJson(`${config.urls.productos}?q=${encodeURIComponent(consulta)}`);
                if (this.busquedaProducto.trim() === consulta) this.resultadosProductos = resultados;
            } catch (error) {
                if (this.busquedaProducto.trim() === consulta) {
                    this.resultadosProductos = [];
                    this.errorBusquedaProductos = error.message;
                }
            } finally {
                if (this.busquedaProducto.trim() === consulta) this.buscandoProductos = false;
            }
        },
        seleccionarProducto(producto) {
            if (!producto.disponible) return;
            this.agregar(producto);
            this.busquedaProducto = '';
            this.resultadosProductos = [];
        },
        async buscarMembresias() {
            const consulta = this.busquedaMembresia.trim();
            this.errorBusquedaMembresias = '';
            if (this.membresiaSeleccionada && consulta !== this.membresiaSeleccionada.mem_nombre) {
                this.membresiaId = '';
                this.membresiaSeleccionada = null;
                this.fechaInicioMembresia = '';
                this.membresiaAnonima = false;
            }
            if (consulta.length < 2) {
                this.resultadosMembresias = [];
                this.buscandoMembresias = false;
                return;
            }

            this.buscandoMembresias = true;
            try {
                const resultados = await obtenerJson(`${config.urls.membresias}?q=${encodeURIComponent(consulta)}`);
                if (this.busquedaMembresia.trim() === consulta) this.resultadosMembresias = resultados;
            } catch (error) {
                if (this.busquedaMembresia.trim() === consulta) {
                    this.resultadosMembresias = [];
                    this.errorBusquedaMembresias = error.message;
                }
            } finally {
                if (this.busquedaMembresia.trim() === consulta) this.buscandoMembresias = false;
            }
        },
        seleccionarMembresia(membresia) {
            this.membresiaSeleccionada = membresia;
            this.membresiaId = membresia.id_mem;
            this.busquedaMembresia = membresia.mem_nombre;
            this.resultadosMembresias = [];
            this.fechaInicioMembresia = '';
            this.membresiaAnonima = false;
            this.montoMembresia = Number(membresia.mem_precio);
            this.montoMembresia2 = 0;
        },
        limpiarMembresia() {
            this.membresiaSeleccionada = null;
            this.membresiaId = '';
            this.busquedaMembresia = '';
            this.resultadosMembresias = [];
            this.fechaInicioMembresia = '';
            this.membresiaAnonima = false;
            this.montoMembresia = 0;
            this.montoMembresia2 = 0;
        },
        descripcionMembresia(membresia) {
            if (!membresia) return '';
            if (membresia.fecha_inicio_fija && membresia.fecha_fin_fija) {
                return `${this.formatearFecha(membresia.fecha_inicio_fija)} al ${this.formatearFecha(membresia.fecha_fin_fija)}`;
            }

            return `${membresia.mem_duracion} día${Number(membresia.mem_duracion) === 1 ? '' : 's'}`;
        },
        formatearFecha(valor) {
            if (!valor) return '';
            const [anio, mes, dia] = valor.substring(0, 10).split('-');
            return `${dia}/${mes}/${anio}`;
        },
        anular(id) {
            this.anularId = id;
            this.modalAnular = true;
        }
    }
}

export function inicializarPagina(Alpine) {
    Alpine.data('ventasApp', ventasApp);
}
