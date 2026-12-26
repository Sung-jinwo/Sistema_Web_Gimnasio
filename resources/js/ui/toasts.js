export function toastManager() {
    return {
        toasts: [],
        counter: 0,

        add(data) {
            const id = ++this.counter;
            const toast = {
                id,
                message: data.message,
                type: data.type || 'info',
                visible: false
            };

            this.toasts.push(toast);

            // Mostrar con pequeño delay para animación
            setTimeout(() => {
                const index = this.toasts.findIndex(t => t.id === id);
                if (index !== -1) {
                    this.toasts[index].visible = true;
                }
            }, 100);

            // Auto-remover después del duration
            const duration = data.duration || 3000;
            if (data.type !== 'loading') {
                setTimeout(() => this.remove(id), duration);
            }
        },

        remove(id) {
            const index = this.toasts.findIndex(t => t.id === id);
            if (index !== -1) {
                this.toasts[index].visible = false;
                setTimeout(() => {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }, 300);
            }
        }
    };
}


export function inicializarNotificaciones(Alpine) {
    Alpine.data('toastManager', toastManager);
    window.notify = Object.fromEntries(['success', 'error', 'warning', 'info', 'loading'].map(type => [
        type,
        (message, duration = type === 'loading' ? 0 : 3000) => window.dispatchEvent(new CustomEvent('notify', {
            detail: { message, type, duration },
        })),
    ]));

    document.addEventListener('alpine:initialized', () => {
        document.querySelectorAll('[data-flash-notification]').forEach(element => {
            window.notify[element.dataset.type]?.(element.dataset.message);
        });
    }, { once: true });
}
