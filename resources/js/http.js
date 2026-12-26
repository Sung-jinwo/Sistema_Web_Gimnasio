function mensajeSesionExpirada() {
    return 'Tu sesión expiró. Recarga la página e inicia sesión nuevamente.';
}

export async function obtenerJson(url, { signal } = {}) {
    let respuesta;
    try {
        respuesta = await fetch(url, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal,
        });
    } catch (error) {
        if (error?.name === 'AbortError') throw error;
        throw new Error('No se pudo conectar con el servidor. Revisa tu conexión e inténtalo nuevamente.');
    }
    const esJson = respuesta.headers.get('content-type')?.includes('application/json');
    if (!respuesta.ok || !esJson) {
        if (respuesta.status === 401 || respuesta.status === 419 || respuesta.redirected) {
            throw new Error(mensajeSesionExpirada());
        }
        throw new Error('No se pudo completar la consulta. Inténtalo nuevamente.');
    }
    return respuesta.json();
}

async function mensajeErrorHtml(respuesta) {
    if (respuesta.status === 401 || respuesta.status === 419) {
        return mensajeSesionExpirada();
    }
    if (respuesta.status === 403) {
        return 'No tienes permiso para ver estos datos.';
    }
    if (respuesta.status === 422) {
        try {
            const datos = await respuesta.json();
            const primero = Object.values(datos.errors || {}).flat()[0];
            if (primero) return String(primero);
        } catch {
            // Respuesta 422 sin JSON válido: se usa el mensaje genérico.
        }
        return 'Los filtros no son válidos. Revísalos e inténtalo nuevamente.';
    }
    return 'No se pudieron cargar los resultados. Inténtalo nuevamente.';
}

export async function obtenerHtml(url, { signal, headers = {}, erroresJson = false } = {}) {
    let respuesta;
    try {
        respuesta = await fetch(url, {
            headers: { Accept: erroresJson ? 'application/json' : 'text/html', 'X-Requested-With': 'XMLHttpRequest', ...headers },
            credentials: 'same-origin',
            signal,
        });
    } catch (error) {
        if (error?.name === 'AbortError') throw error;
        throw new Error('No se pudo conectar con el servidor. Revisa tu conexión e inténtalo nuevamente.');
    }
    if (respuesta.redirected && /\/login\b/.test(respuesta.url)) {
        throw new Error(mensajeSesionExpirada());
    }
    const esHtml = respuesta.headers.get('content-type')?.includes('text/html');
    if (!respuesta.ok || !esHtml) {
        throw new Error(await mensajeErrorHtml(respuesta));
    }
    return respuesta.text();
}
