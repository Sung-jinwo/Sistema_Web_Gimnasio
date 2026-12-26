// Transición de navegación SIGG: barra de progreso inmediata + skeleton en el área de contenido en cargas lentas.
export function inicializarNavegacion() {
    const topbar = () => document.getElementById('sigg-topbar');
    let overlayTimer = null;
    const OVERLAY_DELAY_MS = 250;
    let interfazLista = false;
    document.addEventListener('alpine:initialized', () => { interfazLista = true; }, { once: true });

    const restablecerVista = () => {
        clearTimeout(overlayTimer);
        topbar()?.classList.remove('activa');
        if (interfazLista && document.body.matches('[x-data="appShell"]')) {
            window.Alpine.$data(document.body).navegando = false;
        }
        const contenido = document.querySelector('.sigg-contenido');
        if (contenido) contenido.scrollTop = 0;
    };
    window.addEventListener('pageshow', restablecerVista);

    const iniciarTransicion = () => {
        topbar()?.classList.add('activa');
        clearTimeout(overlayTimer);
        overlayTimer = setTimeout(() => {
            window.dispatchEvent(new CustomEvent('navegando-iniciar'));
        }, OVERLAY_DELAY_MS);
    };

    const esNavegacionInterna = (a) => {
        if (!a || !a.href) return false;
        if (a.target && a.target !== '_self') return false;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-loader')) return false;
        if (a.href.startsWith('javascript:') || a.href.startsWith('mailto:') || a.href.startsWith('tel:')) return false;
        let url;
        try { url = new URL(a.href, window.location.origin); } catch { return false; }
        if (url.origin !== window.location.origin) return false;
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;
        return true;
    };

    document.addEventListener('click', (e) => {
        if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest?.('a');
        // Esperar al final del evento: otros listeners pueden cancelar la navegación.
        setTimeout(() => {
            if (!e.defaultPrevented && a && esNavegacionInterna(a)) iniciarTransicion();
        });
    });

    document.addEventListener('submit', (e) => {
        const form = e.target.closest?.('form');
        if (!form || form.hasAttribute('data-no-loader') || (form.target && form.target !== '_self')) return;
        // Esperar al final del evento: otros listeners pueden cancelar la navegación.
        setTimeout(() => {
            if (!e.defaultPrevented) iniciarTransicion();
        });
    });

    // Precarga al pasar el mouse por el menú: la siguiente vista abre casi al instante.
    const precargados = new Set();
    document.querySelectorAll('aside a[href]').forEach((a) => {
        if (!esNavegacionInterna(a)) return;
        a.addEventListener('mouseenter', () => {
            if (precargados.has(a.href)) return;
            precargados.add(a.href);
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = a.href;
            document.head.appendChild(link);
        }, { once: true });
    });
}
