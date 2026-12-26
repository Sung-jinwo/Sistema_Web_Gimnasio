import { obtenerHtml } from '../http';
import { iniciarCargaLocal, animarResultados, mostrarErrorLocal, iniciarBotones } from './partial-loading';

// Solo filtros y paginación de la misma vista: cada módulo conserva su Alpine.
export function inicializarListadosParciales() {
    let controlador;
    let finalizarCarga;
    let restablecerBotones;
    const cargar = async (url, push = true, form) => {
        const region = document.getElementById('sigg-page-content');
        if (!region) return;
        controlador?.abort();
        finalizarCarga?.();
        restablecerBotones?.();
        controlador = new AbortController();
        const signal = controlador.signal;
        finalizarCarga = iniciarCargaLocal(region);
        restablecerBotones = iniciarBotones(form, 'Filtrando…');
        try {
            const html = await obtenerHtml(url, { signal, headers: { 'X-SIGG-Fragment': 'page-content' } });
            if (signal.aborted) return;
            const nuevo = new DOMParser().parseFromString(html, 'text/html').getElementById('sigg-page-content');
            if (!nuevo) throw new Error('No se pudo actualizar la vista. Vuelve a intentarlo.');
            const scroll = document.querySelector('.sigg-contenido')?.scrollTop;
            region.replaceWith(nuevo);
            if (push) history.pushState({ siggListado: true }, '', url);
            if (scroll !== undefined) document.querySelector('.sigg-contenido').scrollTop = scroll;
            animarResultados(nuevo);
        } catch (error) {
            if (error.name !== 'AbortError') mostrarErrorLocal(region, error.message);
        } finally {
            if (controlador.signal === signal) { finalizarCarga?.(); restablecerBotones?.(); }
        }
    };
    const habilitado = () => !document.querySelector('[data-reporte-resultados]');
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !habilitado() || !(form instanceof HTMLFormElement)
            || form.method.toLowerCase() !== 'get' || form.target || form.hasAttribute('data-no-loader')) return;
        const url = new URL(form.action || location.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname) return;
        url.search = new URLSearchParams(new FormData(form)).toString();
        event.preventDefault();
        cargar(url, true, form);
    });
    document.addEventListener('click', event => {
        if (event.defaultPrevented || !habilitado() || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || !link.closest('#sigg-page-content') || link.target || link.hasAttribute('download') || link.hasAttribute('data-no-loader')) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname
            || ![...url.searchParams.keys()].some(key => key === 'page' || key.endsWith('_page'))) return;
        event.preventDefault();
        cargar(url);
    });
    window.addEventListener('popstate', () => {
        if (habilitado()) cargar(location.href, false);
    });
}
