export function leerConfiguracion(selector = '[data-page-config]') {
    const elemento = document.querySelector(selector);
    return JSON.parse(elemento?.dataset.pageConfig || '{}');
}
