export function inicializarPagina(Alpine) {
    function toggleModalidad(valor) {
        const duracionField = document.getElementById('duracionField');
        const duracionInput = document.getElementById('mem_duracion');
        const fechasField = document.getElementById('fechasField');
        
        if (valor === 'por_fechas') {
            duracionField.style.display = 'none';
            duracionInput.removeAttribute('required');
            fechasField.classList.remove('hidden');
            document.getElementById('fecha_inicio_fija').required = true;
            document.getElementById('fecha_fin_fija').required = true;
        } else {
            duracionField.style.display = 'block';
            duracionInput.setAttribute('required', 'required');
            fechasField.classList.add('hidden');
            document.getElementById('fecha_inicio_fija').required = false;
            document.getElementById('fecha_fin_fija').required = false;
        }
    }
    
    function toggleEditModalidad(valor) {
        const duracionField = document.getElementById('editDuracionField');
        const duracionInput = document.getElementById('edit_mem_duracion');
        const fechasField = document.getElementById('editFechasField');
        
        if (valor === 'por_fechas') {
            duracionField.style.display = 'none';
            duracionInput.removeAttribute('required');
            fechasField.classList.remove('hidden');
        } else {
            duracionField.style.display = 'block';
            duracionInput.setAttribute('required', 'required');
            fechasField.classList.add('hidden');
        }
    }
    
    function editMembresia(id) {
        fetch(`/membresias/${id}/edit`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('editForm').action = `/membresias/${id}`;
            document.getElementById('edit_mem_nombre').value = data.mem_nombre || '';
            document.getElementById('edit_mem_precio').value = data.mem_precio || '';
            document.getElementById('edit_comision').value = data.comision || 0;
            document.getElementById('edit_fecha_inicio_fija').value = data.fecha_inicio_fija ? data.fecha_inicio_fija.substring(0, 10) : '';
            document.getElementById('edit_fecha_fin_fija').value = data.fecha_fin_fija ? data.fecha_fin_fija.substring(0, 10) : '';
            document.getElementById('edit_mem_duracion').value = data.mem_duracion || '';
            document.getElementById('edit_mem_categoria').value = data.mem_categoria || 'Regular';
            document.getElementById('edit_mem_tipo').value = data.mem_tipo || 'Mensual';
            document.getElementById('edit_mem_beneficios').value = data.mem_beneficios || '';
            document.getElementById('edit_permite_congelamiento').checked = Boolean(Number(data.permite_congelamiento));
            
            const modalidad = data.modalidad === 'por_duracion' ? 'por_meses' : (data.modalidad || 'por_meses');
            document.getElementById('editForm').querySelector(`input[name="modalidad"][value="${modalidad}"]`).checked = true;
            toggleEditModalidad(modalidad);
            
            Alpine.$data(document.getElementById('membresiasRoot')).showEditModal = true;
        });
    }
    Object.assign(window, { toggleModalidad, toggleEditModalidad, editMembresia });
}
