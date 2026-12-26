export function inicializarSidebar() {
    const sidebar = document.getElementById('sigg-sidebar');
    const nav = document.getElementById('sigg-sidebar-nav');
    if (!sidebar || !nav) return;
    const clave = sidebar.dataset.scrollKey;
    let restaurando = false;
    let visible = false;

    const guardar = () => {
        if (restaurando || !nav.clientHeight || document.prerendering) return;
        try { sessionStorage.setItem(clave, String(nav.scrollTop)); } catch (_) {}
    };
    const restaurar = () => {
        if (!nav.clientHeight || document.prerendering) return;
        restaurando = true;
        requestAnimationFrame(() => requestAnimationFrame(() => {
            try {
                const posicion = Number(sessionStorage.getItem(clave));
                if (Number.isFinite(posicion)) nav.scrollTop = Math.max(0, posicion);
            } catch (_) {}
            requestAnimationFrame(() => { restaurando = false; });
        }));
    };

    nav.addEventListener('scroll', guardar, { passive: true });
    nav.addEventListener('click', guardar, true);
    window.addEventListener('pagehide', guardar);
    window.addEventListener('pageshow', restaurar);
    document.addEventListener('DOMContentLoaded', restaurar);
    document.addEventListener('prerenderingchange', restaurar);
    // El menú móvil no tiene altura hasta que Alpine lo abre.
    new MutationObserver(() => {
        const ahoraVisible = nav.clientHeight > 0;
        if (ahoraVisible && !visible) restaurar();
        visible = ahoraVisible;
    }).observe(sidebar, { attributes: true, attributeFilter: ['style', 'class'] });
}
