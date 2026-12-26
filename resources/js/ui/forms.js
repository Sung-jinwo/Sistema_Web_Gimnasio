// Validación compartida de formularios, incluidos los añadidos por Alpine.
export function inicializarFormularios() {
    // Validación nativa visible solo después del primer intento de envío.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.noValidate) return;
        form.classList.add('sigg-validado');
        form.querySelectorAll(':invalid').forEach((control) => control.setAttribute('aria-invalid', 'true'));
        const primero = form.querySelector(':invalid');
        if (primero) {
            event.preventDefault();
            primero.focus({ preventScroll: true });
            primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, true);

    // Chrome no emite `submit` cuando la validación de restricciones falla.
    document.addEventListener('invalid', (event) => {
        const control = event.target;
        const form = control.form;
        if (!form || form.noValidate) return;
        form.classList.add('sigg-validado');
        control.setAttribute('aria-invalid', 'true');
        if (form.querySelector(':invalid') === control) {
            requestAnimationFrame(() => control.scrollIntoView({ behavior: 'smooth', block: 'center' }));
        }
    }, true);

    document.addEventListener('input', (event) => {
        const control = event.target;
        if (control instanceof HTMLInputElement || control instanceof HTMLSelectElement || control instanceof HTMLTextAreaElement) {
            control.toggleAttribute('aria-invalid', !control.validity.valid);
        }
    });
    document.addEventListener('change', (event) => event.target.dispatchEvent(new Event('input', { bubbles: true })));
}
