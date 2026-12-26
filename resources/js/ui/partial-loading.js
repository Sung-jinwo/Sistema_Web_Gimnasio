import { setButtonLoading } from '../form-ajax';

// Un indicador local compartido; las respuestas rápidas no muestran skeleton.
export function iniciarCargaLocal(region) {
    let overlay;
    const posicion = region.style.position;
    region.style.position = 'relative';
    region.setAttribute('aria-busy', 'true');
    const timer = setTimeout(() => {
        overlay = document.createElement('div');
        overlay.className = 'sigg-carga-local';
        overlay.setAttribute('role', 'status');
        const texto = document.createElement('span');
        texto.className = 'sr-only';
        texto.textContent = 'Cargando resultados';
        overlay.append(texto);
        for (let i = 0; i < 5; i++) {
            const fila = document.createElement('div');
            fila.className = 'sigg-carga-fila';
            overlay.append(fila);
        }
        region.append(overlay);
    }, 150);
    return () => {
        clearTimeout(timer);
        overlay?.remove();
        region.removeAttribute('aria-busy');
        region.style.position = posicion;
    };
}

export function animarResultados(region) {
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
        region.animate([{ opacity: 0.4 }, { opacity: 1 }], { duration: 160 });
    }
}

export function mostrarErrorLocal(region, mensaje) {
    region.querySelector('[data-carga-error]')?.remove();
    const error = document.createElement('p');
    error.dataset.cargaError = '';
    error.className = 'm-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700';
    error.setAttribute('role', 'alert');
    error.textContent = mensaje;
    region.prepend(error);
    return error;
}

// form.elements incluye los botones del footer asociados mediante form="id".
export function iniciarBotones(form, texto) {
    const botones = form ? [...form.elements].filter(elemento => elemento instanceof HTMLButtonElement && elemento.type === 'submit') : [];
    const estados = botones.map(boton => [boton, boton.disabled, boton.dataset.loadingText]);
    estados.forEach(([boton]) => { boton.dataset.loadingText = texto; setButtonLoading(boton, true); });
    return () => estados.forEach(([boton, disabled, textoAnterior]) => {
        setButtonLoading(boton, false);
        boton.disabled = disabled;
        if (textoAnterior === undefined) delete boton.dataset.loadingText;
        else boton.dataset.loadingText = textoAnterior;
    });
}
