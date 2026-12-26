import { obtenerHtml } from '../http';
import { iniciarCargaLocal, animarResultados, mostrarErrorLocal, iniciarBotones } from './partial-loading';

export function inicializarReportes() {
    let controlador;
    let finalizarCarga;
    let restablecerBotones;
    const resultados = () => document.querySelector('[data-reporte-resultados]');
    // La primera página también debe volver al snapshot original al usar Atrás.
    const urlInicial = resultados()?.dataset.resultsUrl;
    if (urlInicial) history.replaceState(history.state, '', urlInicial);
    const construirUrl = form => {
        const url = new URL(form.action || location.href);
        url.search = new URLSearchParams(new FormData(form)).toString();
        return url;
    };
    const actualizarExportaciones = () => {
        document.querySelectorAll('a[data-reporte-export]').forEach(enlace => {
            const url = new URL(enlace.href);
            url.search = location.search;
            ['page', 'parcial', 'preview_id'].forEach(clave => url.searchParams.delete(clave));
            url.searchParams.set('export', enlace.dataset.reporteExport);
            enlace.href = url;
        });
    };
    const cargar = async (url, { push = true, form } = {}) => {
        const region = resultados();
        if (!region) return;
        controlador?.abort();
        finalizarCarga?.();
        restablecerBotones?.();
        controlador = new AbortController();
        const signal = controlador.signal;
        finalizarCarga = iniciarCargaLocal(region);
        restablecerBotones = iniciarBotones(form, 'Cargando…');
        form?.querySelectorAll('[data-carga-error]').forEach(error => error.remove());
        try {
            const parcial = new URL(url, location.origin);
            parcial.searchParams.set('parcial', '1');
            const html = await obtenerHtml(parcial, { signal, erroresJson: true });
            if (signal.aborted) return;
            const nuevo = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-reporte-resultados]');
            if (!nuevo) throw new Error('No se pudieron actualizar los resultados. Vuelve a intentarlo.');
            region.replaceWith(nuevo);
            if (push) history.pushState({ siggReporte: true }, '', nuevo.dataset.resultsUrl || url);
            actualizarExportaciones();
            window.dispatchEvent(new CustomEvent('reporte-cargado'));
            animarResultados(nuevo);
        } catch (error) {
            if (error.name !== 'AbortError') {
                const alerta = mostrarErrorLocal(form || region, error.message);
                alerta.scrollIntoView({ block: 'nearest', behavior: 'instant' });
            }
        } finally {
            if (controlador.signal === signal) { finalizarCarga?.(); restablecerBotones?.(); }
        }
    };
    const descargar = async (url, form) => {
        if (form.dataset.descargando) return;
        form.dataset.descargando = '1';
        const terminar = iniciarBotones(form, 'Generando…');
        try {
            const respuesta = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const tipo = respuesta.headers.get('content-type') || '';
            if (!respuesta.ok || (!tipo.includes('pdf') && !tipo.includes('spreadsheetml'))) {
                let mensaje = 'No se pudo descargar el reporte. Vuelve a intentarlo.';
                if (respuesta.status === 401 || respuesta.status === 419 || respuesta.redirected) mensaje = 'Tu sesión expiró. Recarga e inicia sesión nuevamente.';
                else if (tipo.includes('json')) {
                    const datos = await respuesta.json();
                    mensaje = Object.values(datos.errors || {}).flat()[0] || datos.message || mensaje;
                }
                throw new Error(mensaje);
            }
            const blob = await respuesta.blob();
            const enlace = document.createElement('a');
            enlace.href = URL.createObjectURL(blob);
            const disposicion = respuesta.headers.get('content-disposition') || '';
            const nombreUtf8 = disposicion.match(/filename\*=utf-8''([^;]+)/i)?.[1];
            enlace.download = (nombreUtf8 ? decodeURIComponent(nombreUtf8) : disposicion.match(/filename="?([^";]+)/i)?.[1]) || (tipo.includes('pdf') ? 'reporte.pdf' : 'reporte.xlsx');
            document.body.append(enlace);
            enlace.click();
            enlace.remove();
            setTimeout(() => URL.revokeObjectURL(enlace.href), 1000);
        } catch (error) { mostrarErrorLocal(resultados() || form, error.message); }
        finally { delete form.dataset.descargando; terminar(); }
    };
    document.addEventListener('submit', evento => {
        const form = evento.target;
        if (evento.defaultPrevented || !(form instanceof HTMLFormElement) || (form.target && form.target !== '_self')) return;
        if (form.matches('[data-reporte-form]') && resultados()) {
            evento.preventDefault();
            cargar(construirUrl(form), { form });
        } else if (form.matches('[data-reporte-descarga]')) {
            evento.preventDefault();
            descargar(construirUrl(form), form);
        }
    });
    document.addEventListener('click', evento => {
        if (evento.defaultPrevented || evento.button || evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) return;
        const enlace = evento.target.closest('[data-reporte-resultados] a[href]');
        if (!enlace || enlace.target || enlace.hasAttribute('download') || enlace.hasAttribute('data-no-loader')) return;
        const url = new URL(enlace.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname || !url.searchParams.has('page')) return;
        evento.preventDefault();
        cargar(url);
    });
    window.addEventListener('popstate', () => {
        if (resultados()) cargar(location.href, { push: false });
    });
}
