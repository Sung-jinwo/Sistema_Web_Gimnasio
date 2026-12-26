export function inicializarPagina(Alpine) {
    function toggleCamposUsuario() {
        const role = document.getElementById('role').value;
        const sedeContainer = document.getElementById('sedeContainer');
        const sedeSelect = document.getElementById('fksede');
        const telefonoContainer = document.getElementById('telefonoContainer');
    
        if (role === 'Local') {
            sedeContainer.style.display = '';
            sedeSelect.required = true;
        } else {
            sedeContainer.style.display = 'none';
            sedeSelect.required = false;
            sedeSelect.value = '';
        }
    
        // El usuario de asistencia solo marca asistencia: no necesita teléfono.
        if (role === 'Asistencia') {
            telefonoContainer.style.display = 'none';
            document.getElementById('telefono').value = '';
        } else {
            telefonoContainer.style.display = '';
        }
    }
    function editUsuario(id) {
        fetch(`/usuarios/${id}/edit`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('No se pudieron cargar los datos del usuario.');
            return response.json();
        })
        .then(data => {
            const usuario = data.data;
            document.getElementById('usuarioForm').action = `/usuarios/${id}`;
            document.getElementById('usuario_method').value = 'PUT';
    
            document.getElementById('name').value = usuario.name || '';
            document.getElementById('email').value = usuario.email || '';
            document.getElementById('password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('password_required').style.display = 'none';
            document.getElementById('password_hint').textContent = 'Dejar vacío para mantener la contraseña actual';
            document.getElementById('telefono').value = usuario.telefono || '';
    
            const roleSelect = document.getElementById('role');
            const currentRole = usuario.roles && usuario.roles.length > 0 ? usuario.roles[0].name : '';
            roleSelect.value = currentRole;
    
            const sedeSelect = document.getElementById('fksede');
            sedeSelect.value = usuario.fksede || '';
    
            toggleCamposUsuario();
    
            Alpine.$data(document.getElementById('usuariosRoot')).showUsuarioModal = true;
        })
        .catch(error => alert(error.message));
    }
    Object.assign(window, { toggleCamposUsuario, editUsuario });
}
