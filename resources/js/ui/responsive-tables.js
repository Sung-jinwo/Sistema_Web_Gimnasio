// Reemplaza el etiquetador inicial: siggEtiquetas() es idempotente, procesa filas nuevas
// insertadas por AJAX y respeta las clases de tarjeta compacta.
export function inicializarTablas() {
    const ACCION_REGEX = /^(?:acci[oó]n(?:es)?|detalle(?:s)?|ver)$/i;
    // Con menos de 3 campos no vale la pena un botón "Ver más": se muestran directo.
    const MIN_CAMPOS_PARA_TOGGLE = 3;
    const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function esColAccion(th) {
        return ACCION_REGEX.test(th.textContent.trim());
    }

    function leerPlanTh(tabla) {
        const ths = [...tabla.querySelectorAll(':scope > thead > tr > th')];
        const esCompacta = tabla.dataset.card === 'compacta';
        return ths.map((th, idx) => {
            const etiqueta = th.textContent.trim();
            if (esColAccion(th)) return { idx, etiqueta, rol: 'acciones' };
            if (th.hasAttribute('data-card-prioritario')) return { idx, etiqueta, rol: 'prioritario' };
            if (esCompacta) {
                // En tarjeta compacta todo lo que no es prioritario queda como
                // información opcional y se revela con "Ver más".
                return { idx, etiqueta, rol: 'secundario' };
            }
            if (th.hasAttribute('data-card-oculto') || th.classList.contains('hidden')) {
                return { idx, etiqueta, rol: 'oculto' };
            }
            return { idx, etiqueta, rol: 'visible' };
        });
    }

    function planFinal(tabla, plan) {
        if (tabla.dataset.card !== 'compacta') return plan;
        const opcionales = plan.filter(p => p.rol === 'secundario').length;
        if (opcionales > 0 && opcionales < MIN_CAMPOS_PARA_TOGGLE) {
            return plan.map(p => p.rol === 'secundario' ? { ...p, rol: 'visible' } : p);
        }
        return plan;
    }

    function aplicarPlan(fila, plan) {
        fila.querySelectorAll(':scope > td').forEach((td, i) => {
            const p = plan[i];
            if (!p) return;
            td.dataset.label = p.etiqueta;
            td.dataset.cardRol = p.rol;
            if (p.rol === 'acciones') {
                td.style.justifyContent = 'center';
                td.style.textAlign = 'center';
            }
        });
    }

    // Los botones de acción en móvil son solo icono: garantizar nombre accesible.
    function prepararBotones(raiz) {
        raiz.querySelectorAll('.btn-accion').forEach(boton => {
            const etiqueta = boton.getAttribute('title') || boton.getAttribute('aria-label');
            if (etiqueta && !boton.getAttribute('aria-label')) boton.setAttribute('aria-label', etiqueta);
        });
    }

    function necesitaToggle(fila, plan) {
        return plan.some(p => p.rol === 'secundario') && [...fila.children].some(td => td.dataset.cardRol === 'secundario');
    }

    function construirBotonToggle() {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sigg-ver-mas-btn';
        btn.setAttribute('aria-expanded', 'false');
        btn.innerHTML = '<i class="fas fa-chevron-down" aria-hidden="true"></i><span>Ver más</span>';
        return btn;
    }

    function inyectarToggle(fila) {
        if (fila.nextElementSibling && fila.nextElementSibling.classList.contains('sigg-ver-mas-row')) return;
        fila.classList.add('sigg-con-toggle');
        const toggleRow = document.createElement('tr');
        toggleRow.className = 'sigg-ver-mas-row';
        const toggleCell = document.createElement('td');
        toggleCell.colSpan = fila.children.length;
        toggleCell.appendChild(construirBotonToggle());
        toggleRow.appendChild(toggleCell);
        fila.parentNode.insertBefore(toggleRow, fila.nextSibling);
        toggleRow.addEventListener('click', () => {
            const expandida = fila.classList.toggle('sigg-expandida');
            toggleRow.querySelector('button').setAttribute('aria-expanded', String(expandida));
            toggleRow.querySelector('span').textContent = expandida ? 'Ver menos' : 'Ver más';
            const icono = toggleRow.querySelector('i');
            icono.className = `fas fa-${expandida ? 'chevron-up' : 'chevron-down'}`;
        });
    }

    function procesarTabla(tabla) {
        if (tabla.dataset.responsive === 'off') return;
        const plan = planFinal(tabla, leerPlanTh(tabla));
        if (!plan.length) return;
        if (!tabla.classList.contains('responsive-cards')) {
            tabla.classList.add('responsive-cards');
        }
        tabla.querySelectorAll(':scope > tbody > tr').forEach(tr => {
            if (tr.classList.contains('sigg-ver-mas-row')) return;
            if (!tr.querySelector('td') || tr.querySelector(':scope > td[colspan]')) return;
            aplicarPlan(tr, plan);
            prepararBotones(tr);
            if (tabla.dataset.card === 'compacta' && necesitaToggle(tr, plan)) {
                inyectarToggle(tr);
            }
        });
    }

    const siggEtiquetas = (raiz = document) => {
        const tablas = new Set(raiz.querySelectorAll('table'));
        const tablaPadre = raiz.closest?.('table');
        if (tablaPadre) tablas.add(tablaPadre);
        tablas.forEach(tabla => {
            if (tabla.closest('main, .sigg-modal-panel')) procesarTabla(tabla);
        });
    };

    // El contenido ya está parseado: preparar antes de esperar a Vite/Alpine.
    siggEtiquetas();
    document.addEventListener('DOMContentLoaded', () => siggEtiquetas());

    // Observer para filas añadidas por JS (Alpine/AJAX).
    if (typeof MutationObserver !== 'undefined') {
        const mo = new MutationObserver(mutations => {
            mutations.forEach(m => {
                m.addedNodes.forEach(node => {
                    if (node.nodeType !== 1) return;
                    if (node.tagName === 'TABLE') siggEtiquetas(node.parentNode ?? document);
                    else if (node.querySelector) siggEtiquetas(node);
                });
            });
        });
        mo.observe(document.documentElement, { childList: true, subtree: true });
    }

    window.siggEtiquetas = siggEtiquetas;
}
