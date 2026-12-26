import { leerConfiguracion } from '../ui/page-config';

export function inicializarPagina(Alpine) {
    Alpine.data('alumnoFicha', () => {
        const config = leerConfiguracion();
        return {
            activeTab: config.activeTab || 'info',
            accionesAbiertas: false,
            showEditModal: config.editar,
            showTransferModal: false,
            transferMembresiaId: null,
            transferAlumnoDestino: '',
            transferSearch: '',
            transferCargando: false,
            transferError: '',
            transferControlador: null,
            alumnosTransferencia: config.alumnosTransferencia,
            showPreviewModal: false,
            previewUrl: '',
            previewLoading: false,
            modalCongelar: false,
            urlCongelar: '',
            modalAjustar: false,
            urlAjustar: '',
            selectedAlumno: config.alumno,
            editUrl: config.editarUrl,

            openEditModal() {
                this.selectedAlumno = { ...config.alumno };
                this.showEditModal = true;
            },
            closeEditModal() {
                this.showEditModal = false;
            },
            openTransferModal(id) {
                this.transferMembresiaId = id;
                this.transferAlumnoDestino = '';
                this.transferSearch = '';
                this.showTransferModal = true;
            },
            async buscarTransferencia() {
                this.transferControlador?.abort();
                this.alumnosTransferencia = [];
                this.transferAlumnoDestino = '';
                this.transferError = '';
                if (this.transferSearch.trim().length < 2) { this.transferCargando = false; return; }
                const controlador = new AbortController();
                this.transferControlador = controlador;
                this.transferCargando = true;
                try {
                    const url = new URL(config.transferenciaUrl, location.origin);
                    url.searchParams.set('q', this.transferSearch.trim());
                    const respuesta = await fetch(url, { headers: { Accept: 'application/json' }, signal: controlador.signal });
                    if (!respuesta.ok) throw new Error('No se pudieron buscar alumnos. Vuelva a intentarlo.');
                    const alumnos = await respuesta.json();
                    if (!controlador.signal.aborted) this.alumnosTransferencia = alumnos;
                } catch (error) {
                    if (error.name !== 'AbortError') this.transferError = error.message;
                } finally {
                    if (this.transferControlador === controlador) this.transferCargando = false;
                }
            },
            destroy() { this.transferControlador?.abort(); },
            openPreview(url) {
                this.previewLoading = true;
                this.previewUrl = '';
                this.showPreviewModal = true;
                this.$nextTick(() => { this.previewUrl = url; });
            },
            closePreview() {
                this.showPreviewModal = false;
                this.previewUrl = '';
                this.previewLoading = false;
            },
        };
    });
}
