export default () => ({
    sidebarOpen: false,
    mobileMenuOpen: false,
    expandedMenus: {},
    isMobile: false,
    sidebarCollapsed: false,
    navegando: false,

    toggleSubmenu(menuId) {
        this.expandedMenus[menuId] = !this.expandedMenus[menuId];
    },

    isExpanded(menuId) {
        return this.expandedMenus[menuId] || false;
    },

    init() {
        this.actualizarViewport();
        this.alCambiarViewport = () => this.actualizarViewport();
        window.addEventListener('resize', this.alCambiarViewport);
    },

    actualizarViewport() {
        this.isMobile = window.innerWidth < 1024;
        this.sidebarOpen = !this.isMobile || this.mobileMenuOpen;
        if (!this.isMobile) this.mobileMenuOpen = false;
    },

    destroy() {
        window.removeEventListener('resize', this.alCambiarViewport);
    },
});
