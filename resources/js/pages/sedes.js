export function inicializarPagina(Alpine) {
    function editSede(id) {
        fetch(`/sedes/${id}/edit`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            document.getElementById('sedeForm').action = `/sedes/${id}`;
            document.getElementById('sede_method').value = 'PUT';
            document.querySelector('#sedeModalTitle').textContent = 'Editar Sede';
    
            document.getElementById('sede_nombre').value = data.sede_nombre || '';
            document.getElementById('sede_direccion').value = data.sede_direccion || '';
            document.getElementById('sede_horario').value = data.sede_horario || '';
            document.getElementById('sede_estado').checked = data.sede_estado;
    
            Alpine.$data(document.getElementById('sedesRoot')).showSedeModal = true;
        });
    }
    Object.assign(window, { editSede });
}
