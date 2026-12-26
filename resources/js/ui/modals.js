// Bloqueo de scroll de fondo con modal abierto: congela .sigg-contenido y el menú
// lateral mientras algún overlay sea visible (incluye modales apilados).
export function inicializarModales() {
    // Ojo: no usar offsetParent (es null en position:fixed); el display computado
    // cubre x-show de Alpine y x-cloak inicial.
    const hayModalAbierto = () => [...document.querySelectorAll('.sigg-modal-overlay')]
        .some((el) => window.getComputedStyle(el).display !== 'none');

    const sincronizar = () => {
        document.documentElement.classList.toggle('sigg-bloqueado', hayModalAbierto());
    };

    document.addEventListener('DOMContentLoaded', sincronizar);
    document.addEventListener('alpine:initialized', sincronizar, { once: true });

    if (typeof MutationObserver !== 'undefined') {
        const mo = new MutationObserver(sincronizar);
        mo.observe(document.documentElement, {
            subtree: true,
            childList: true,
            attributes: true,
            attributeFilter: ['style', 'class', 'x-cloak'],
        });
    }

    window.siggModales = { sincronizar };
}
