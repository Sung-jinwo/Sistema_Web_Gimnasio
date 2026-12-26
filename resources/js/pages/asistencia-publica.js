export function inicializarPagina() {
    setTimeout(() => {
        const campo = document.getElementById('codigo_documento');
        if (campo) {
            campo.value = '';
            campo.focus();
        }
    }, 1000);
}
