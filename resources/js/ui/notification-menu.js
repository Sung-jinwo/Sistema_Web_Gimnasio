import { obtenerJson } from '../http';

export function registrarMenuNotificaciones(Alpine) {
    Alpine.data('notificationMenu', () => ({
        open: false,
        cargando: false,
        error: '',
        notificaciones: [],
        controlador: null,
        alternar() {
            this.open = !this.open;
            if (this.open) this.cargar();
        },
        async cargar() {
            this.controlador?.abort();
            const controlador = new AbortController();
            this.controlador = controlador;
            this.cargando = true;
            this.error = '';
            try {
                const datos = await obtenerJson(this.$el.dataset.url, { signal: controlador.signal });
                if (!controlador.signal.aborted) this.notificaciones = datos.notificaciones;
            } catch (error) {
                if (error.name !== 'AbortError') this.error = error.message;
            } finally {
                if (this.controlador === controlador) this.cargando = false;
            }
        },
        destroy() { this.controlador?.abort(); },
    }));
}
