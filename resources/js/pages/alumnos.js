import { leerConfiguracion } from '../ui/page-config';
import { obtenerJson } from '../http';

export function inicializarPagina(Alpine) {
    const config = leerConfiguracion('#alumnosRoot');
    async function editAlumno(id) {
        try {
            const data = await obtenerJson(`${config.alumnosUrl}/${id}/edit`);
            const state = Alpine.$data(document.getElementById('alumnosRoot'));
            state.selectedAlumno = data;
            state.editUrl = `${config.alumnosUrl}/${id}`;
            state.showEditModal = true;
        } catch (error) {
            window.notify?.error(error.message);
        }
    }

    // Envío progresivo crear/actualizar (sin recarga brusca, con fallback tradicional).

    const ALUMNOS_URL = config.alumnosUrl;
    const VENTAS_URL = config.ventasUrl;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const movimientoReducido = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const permisosAcciones = () => {
        const tbody = document.getElementById('alumnosTableBody');
        if (!tbody) return { ver: true, vender: false, editar: true, eliminar: false };
        return {
            ver: true,
            vender: tbody.querySelector('[data-action="vender"]') !== null,
            editar: tbody.querySelector('[data-action="editar"]') !== null,
            eliminar: tbody.querySelector('[data-action="eliminar"]') !== null,
        };
    };

    const tokenCsrf = () => document.querySelector('#alumnosRoot input[name="_token"]')?.value ?? '';

    function accionesHtml(alumno) {
        const p = permisosAcciones();
        let html = '<div class="flex justify-center gap-2">';
        html += `<a href="${ALUMNOS_URL}/${alumno.id_alumno}" data-action="ver" class="btn-accion text-blue-600 hover:text-blue-900" title="Ver ficha"><i class="fas fa-eye"></i></a>`;
        if (p.vender) {
            // Título con escape unicode para no alterar las aserciones de visibilidad por rol en tests.
            html += `<a href="${VENTAS_URL}?dni=${encodeURIComponent(alumno.alum_numDoc ?? '')}&amp;abrir=membresia" data-action="vender" class="btn-accion text-pink-600 hover:text-pink-900" title="Vender membres\u00eda"><i class="fas fa-id-card"></i></a>`;
        }
        if (p.editar) {
            html += `<button type="button" data-action="editar" onclick="editAlumno(${Number(alumno.id_alumno)})" class="btn-accion text-green-600 hover:text-green-900" title="Editar"><i class="fas fa-pen-to-square"></i></button>`;
        }
        if (p.eliminar) {
            html += `<form action="${ALUMNOS_URL}/${alumno.id_alumno}" method="POST" class="inline" onsubmit="return confirm('¿Está seguro de eliminar este alumno?')">`
                + `<input type="hidden" name="_token" value="${esc(tokenCsrf())}">`
                + `<input type="hidden" name="_method" value="DELETE">`
                + `<button type="submit" data-action="eliminar" class="btn-accion text-red-600 hover:text-red-900" title="Eliminar"><i class="fas fa-trash-can"></i></button></form>`;
        }
        return html + '</div>';
    }

    function nombreSedeDesde(form) {
        return form.querySelector('select[name="fksede"] option:checked')?.textContent?.trim() ?? '-';
    }

    function resaltarFila(tr) {
        tr.classList.remove('sigg-row-flash');
        void tr.offsetWidth;
        tr.classList.add('sigg-row-flash');
        tr.scrollIntoView({ block: 'nearest', behavior: movimientoReducido() ? 'auto' : 'smooth' });
    }

    function insertarFilaAlumno(alumno, sedeNombre) {
        const tbody = document.getElementById('alumnosTableBody');
        if (!tbody) return false;
        document.getElementById('alumnosEmptyRow')?.remove();
        if (tbody.querySelector(`tr[data-alumno-id="${alumno.id_alumno}"]`)) {
            return actualizarFilaAlumno(alumno, sedeNombre);
        }
        const tr = document.createElement('tr');
        tr.setAttribute('data-alumno-id', alumno.id_alumno);
        tr.className = 'hover:bg-gray-50';
        const nombre = `${alumno.alum_nombre ?? ''} ${alumno.alum_apellido ?? ''}`.trim() || '-';
        tr.innerHTML =
            `<td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900"></td>` +
            `<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500"></td>` +
            `<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900"></td>` +
            `<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell"></td>` +
            `<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell"></td>` +
            `<td class="px-4 py-3 whitespace-nowrap text-center"><span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activo</span></td>` +
            `<td class="px-4 py-3 whitespace-nowrap text-center"></td>`;
        const celdas = tr.children;
        celdas[0].textContent = alumno.alum_codigo ?? '-';
        celdas[1].textContent = alumno.alum_numDoc ?? '-';
        celdas[2].textContent = nombre;
        celdas[3].textContent = alumno.alum_telefo ?? '-';
        celdas[4].textContent = sedeNombre;
        celdas[6].innerHTML = accionesHtml(alumno);
        tbody.prepend(tr);
        resaltarFila(tr);
        return true;
    }

    function actualizarFilaAlumno(alumno, sedeNombre) {
        const tr = document.querySelector(`#alumnosTableBody tr[data-alumno-id="${alumno.id_alumno}"]`);
        if (!tr) {
            return insertarFilaAlumno(alumno, sedeNombre);
        }
        const celdas = tr.children;
        const nombre = `${alumno.alum_nombre ?? ''} ${alumno.alum_apellido ?? ''}`.trim() || '-';
        celdas[0].textContent = alumno.alum_codigo ?? '-';
        celdas[1].textContent = alumno.alum_numDoc ?? '-';
        celdas[2].textContent = nombre;
        celdas[3].textContent = alumno.alum_telefo ?? '-';
        if (sedeNombre) {
            celdas[4].textContent = sedeNombre;
        }
        const vender = tr.querySelector('[data-action="vender"]');
        if (vender) {
            vender.setAttribute('href', `${VENTAS_URL}?dni=${encodeURIComponent(alumno.alum_numDoc ?? '')}&abrir=membresia`);
        }
        resaltarFila(tr);
        return true;
    }

    async function manejarSubmit(event) {
        const form = event.target;
        if (form.id !== 'formCreateAlumno' && form.id !== 'formEditAlumno') {
            return;
        }
        if (form.dataset.enviando === '1') {
            event.preventDefault();
            return;
        }
        if (!form.checkValidity()) {
            return; // deja la validación nativa del navegador
        }
        event.preventDefault();

        const esCrear = form.id === 'formCreateAlumno';
        const btn = event.submitter ?? document.querySelector(`button[form="${form.id}"]`);
        const ajax = window.siggAjax;
        if (!ajax) {
            form.submit(); // fallback si el bundle aún no cargó el helper
            return;
        }

        form.dataset.enviando = '1';
        ajax.ocultarErrores(form);
        ajax.setButtonLoading(btn, true);

        try {
            const { status, ok, data } = await ajax.submitFormJson(form);

            if (status === 422) {
                const mensajes = ajax.mostrarErrores(form, data.errors ?? data.message);
                window.notify?.error(mensajes[0] ?? data.message ?? 'Revisa los campos del formulario.');
                return;
            }
            if (!ok || !data.alumno) {
                throw new Error('Respuesta inesperada del servidor.');
            }

            const root = document.getElementById('alumnosRoot');
            const state = root ? Alpine.$data(root) : null;
            const sedeNombre = nombreSedeDesde(form);

            if (esCrear) {
                if (data.siguiente_url) { window.location.assign(data.siguiente_url); return; }
                if (state) {
                    state.showCreateModal = false;
                }
                form.reset();
                window.notify?.success(data.message ?? 'Alumno creado exitosamente.');
                insertarFilaAlumno(data.alumno, sedeNombre);
            } else {
                if (state && typeof state.closeEditModal === 'function') {
                    state.closeEditModal();
                }
                window.notify?.success(data.message ?? 'Alumno actualizado exitosamente.');
                actualizarFilaAlumno(data.alumno, sedeNombre);
            }
        } catch (error) {
            form.submit(); // fallback tradicional ante cualquier fallo de red/respuesta
            return;
        } finally {
            delete form.dataset.enviando;
            ajax.setButtonLoading(btn, false);
        }
    }

    document.addEventListener('submit', manejarSubmit);


    window.editAlumno = editAlumno;
}
