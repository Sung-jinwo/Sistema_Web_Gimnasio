const paginas = {
    login: () => import('./login'),
    'asistencia-publica': () => import('./asistencia-publica'),
    alumnos: () => import('./alumnos'),
    'alumno-ficha': () => import('./alumno-ficha'),
    ventas: () => import('./ventas'),
    productos: () => import('./productos'),
    membresias: () => import('./membresias'),
    usuarios: () => import('./usuarios'),
    sedes: () => import('./sedes'),
    gastos: () => import('./gastos'),
    reportes: () => import('./reportes'),
    'reporte-alumnos': () => import('./reportes'),
};

export async function cargarPagina(Alpine) {
    const cargar = paginas[document.body.dataset.page];
    if (cargar) {
        const pagina = await cargar();
        pagina.inicializarPagina(Alpine);
    }
}
