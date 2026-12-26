import { leerConfiguracion } from '../ui/page-config';

function loginForm() {
    const config = leerConfiguracion();
    return {
        email: config.email,
        password: '',
        showPassword: false,
        isLoading: false,
        errors: {
            email: config.errors.email,
            password: config.errors.password
        },
        
        validateEmail() {
            if (!this.email) {
                this.errors.email = 'El email es requerido';
                return false;
            }
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(this.email)) {
                this.errors.email = 'Ingrese un email válido';
                return false;
            }
            this.errors.email = '';
            return true;
        },
        
        validatePassword() {
            if (!this.password) {
                this.errors.password = 'La contraseña es requerida';
                return false;
            }
            if (this.password.length < 5) {
                this.errors.password = 'La contraseña debe tener al menos 5 caracteres';
                return false;
            }
            this.errors.password = '';
            return true;
        },
        
        validateForm() {
            const emailValid = this.validateEmail();
            const passwordValid = this.validatePassword();
            return emailValid && passwordValid;
        },
        
        handleSubmit() {
            if (!this.validateForm()) {
                return;
            }
            this.isLoading = true;
            this.$refs.form.submit();
        }
    };
}

export function inicializarPagina(Alpine) {
    Alpine.data('loginForm', loginForm);
}
