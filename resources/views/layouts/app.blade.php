<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="theme-color" content="#f9fafb">
    @php
        $tituloPestana = trim($__env->yieldContent('page-title')) ?: trim($__env->yieldContent('title'));
    @endphp
    <title>{{ $tituloPestana ? $tituloPestana.' | SIGG' : 'SIGG' }}</title>
    <script>document.documentElement.classList.add('sigg-js');</script>
    <style>
        /* Critical: pinta el fondo antes de que cargue el CSS de Vite (evita flash blanco). */
        html { background-color: #f9fafb; }
        body { background-color: #f9fafb; }
        [x-cloak] { display: none !important; }
        @view-transition { navigation: auto; }
        /* Evita que el canvas (blanco) se vea durante el crossfade: cualquier hueco de alpha pinta el fondo de la página. */
        ::view-transition { background-color: #f9fafb; }
        /* Sin animaciones personalizadas: el crossfade por defecto mantiene la suma de opacidades = 1 (sin parpadeo blanco). */
        @keyframes sigg-fade-out { to { opacity: 0; } }
        @keyframes sigg-fade-in { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) {
            @view-transition { navigation: none; }
            #sigg-topbar { display: none; }
        }
        #sigg-topbar { position: fixed; top: 0; left: 0; height: 3px; width: 0; z-index: 60;
            background: linear-gradient(90deg, #ec4899, #8b5cf6);
            box-shadow: 0 0 8px rgba(236, 72, 153, .7);
            opacity: 0; transition: opacity .2s ease; }
        #sigg-topbar.activa { opacity: 1; animation: sigg-topbar-slide 1.1s ease-in-out infinite; }
        @keyframes sigg-topbar-slide {
            0% { width: 0; margin-left: 0; }
            50% { width: 45%; margin-left: 30%; }
            100% { width: 0; margin-left: 100%; }
        }
        .sigg-contenido { animation: sigg-fade-in .22s ease both; }
        .sigg-back-link { transition: color .18s ease, background-color .18s ease, transform .18s ease; }
        .sigg-back-link > i { transition: transform .18s ease; }
        .sigg-back-link:hover > i, .sigg-back-link:focus-visible > i { transform: translateX(-.2rem); }
        .sigg-back-link:active { transform: scale(.97); }
        form.sigg-validado :is(input, select, textarea):invalid { border-color: #dc2626; box-shadow: 0 0 0 1px #dc2626; }
        form.sigg-validado :is(input, select, textarea):invalid:focus { box-shadow: 0 0 0 3px rgb(244 63 94 / .18); }
        @media (prefers-reduced-motion: reduce) {
            .sigg-contenido { animation: none; }
            .sigg-back-link, .sigg-back-link > i { transition: none; }
            .sigg-back-link:hover > i, .sigg-back-link:focus-visible > i { transform: none; }
        }
        /* Fila recién creada/actualizada vía AJAX: resaltado temporal. */
        @keyframes sigg-row-highlight { 0% { background-color: #fce7f3; } 100% { background-color: transparent; } }
        tr.sigg-row-flash { animation: sigg-row-highlight 2.2s ease both; }
        @media (prefers-reduced-motion: reduce) { tr.sigg-row-flash { animation: none; } }
        /* Skeleton de tabla durante navegación lenta. */
        .sigg-skeleton-row { pointer-events: none; }
        @media (prefers-reduced-motion: reduce) { .sigg-skeleton-row .animate-pulse { animation: none; } }
        /* Sidebar visible por defecto en desktop (NO depende de Alpine): evita que el nav desaparezca al pintar la nueva página. */
        .sigg-sidebar { display: flex; }
        @media (max-width: 1023px) {
            .sigg-sidebar { display: none; }
            body.sigg-menu-movil .sigg-sidebar { display: flex; }
        }
        /* Botones de acción en tablas: pastilla con el color del icono + zoom al hover */
        .btn-accion { display: inline-flex; align-items: center; justify-content: center;
            width: 2rem; height: 2rem; border-radius: 9999px; line-height: 1;
            transition: background-color .15s ease, transform .15s ease, color .15s ease; }
        .btn-accion:hover { background-color: color-mix(in srgb, currentColor 14%, transparent);
            transform: scale(1.2); }
        .btn-accion:active { transform: scale(1.05); }
        .btn-accion:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
        .btn-accion::after { content: none; }
        @media (prefers-reduced-motion: reduce) { .btn-accion, .btn-accion:hover { transform: none; } }
        :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr.sigg-ver-mas-row { display: none; }
        @media (width < 768px) {
            /* No pintar la tabla sin etiquetas mientras se prepara su tarjeta. */
            html.sigg-js :is(main, .sigg-modal-panel) table:has(> thead > tr > th):not(.responsive-cards):not([data-responsive="off"]) { visibility: hidden; }
            :is(main, .sigg-modal-panel) table.responsive-cards, :is(main, .sigg-modal-panel) table.responsive-cards > tbody { display: block; width: 100%; }
            :is(main, .sigg-modal-panel) table.responsive-cards > thead { display: none; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr { display: block; margin: .75rem; padding: .75rem; border: 1px solid #e5e7eb; border-radius: .75rem; background: white; box-shadow: 0 1px 2px rgb(0 0 0 / .05); }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td { display: flex !important; justify-content: space-between; align-items: center; gap: 1rem; width: 100%; padding: .5rem !important; text-align: right !important; white-space: normal !important; overflow-wrap: anywhere; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td::before { content: attr(data-label); color: #6b7280; font-weight: 600; text-align: left; flex-shrink: 0; max-width: 42%; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td > :is(span, a, div, p) { min-width: 0; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td[colspan] { display: block !important; text-align: center !important; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td[colspan]::before { display: none; }
            /* Campos marcados para ocultar en móvil. */
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td[data-card-rol="oculto"] { display: none !important; }
            /* Tarjeta compacta: lo secundario se revela con "Ver más". */
            :is(main, .sigg-modal-panel) table[data-card="compacta"].responsive-cards > tbody > tr > td[data-card-rol="secundario"] { display: none !important; }
            :is(main, .sigg-modal-panel) table[data-card="compacta"].responsive-cards > tbody > tr.sigg-expandida > td[data-card-rol="secundario"] { display: flex !important; }
            /* Fila de acciones: controles táctiles con texto visible para evitar iconos ambiguos. */
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td[data-card-rol="acciones"] { flex-direction: column; align-items: stretch; justify-content: flex-start; text-align: left !important; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td[data-card-rol="acciones"]::before { display: block; width: 100%; max-width: none; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td[data-card-rol="acciones"] > :is(div, form) { display: flex; flex-wrap: wrap; justify-content: flex-start !important; gap: .5rem; width: 100%; }
            :is(main, .sigg-modal-panel) table.responsive-cards .btn-accion { width: auto; min-width: 2.75rem; height: 2.75rem; padding: .625rem .75rem; gap: .5rem; border: 1px solid color-mix(in srgb, currentColor 22%, transparent); border-radius: .5rem; background-color: color-mix(in srgb, currentColor 7%, white); font-size: .95rem; font-weight: 600; }
            :is(main, .sigg-modal-panel) table.responsive-cards .btn-accion::after { content: attr(title); font-size: .8125rem; line-height: 1.1; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td .btn-accion:hover { transform: none; }
            /* Botón "Ver más / Ver menos" como pie de la tarjeta. */
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr.sigg-con-toggle { margin-bottom: 0; border-bottom-left-radius: 0; border-bottom-right-radius: 0; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr.sigg-ver-mas-row { display: block; margin: 0 .75rem .75rem; padding: .25rem .75rem .6rem; border: 1px solid #e5e7eb; border-top: 0; border-radius: 0 0 .75rem .75rem; background: white; }
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr.sigg-ver-mas-row > td { display: block !important; text-align: center !important; padding: 0 !important; }
            .sigg-ver-mas-btn { display: inline-flex; align-items: center; gap: .4rem; padding: .55rem 1rem; min-height: 44px; font-size: .8rem; font-weight: 600; color: #db2777; border-radius: 9999px; }
            .sigg-ver-mas-btn:hover { background-color: #fdf2f8; }
            .sigg-ver-mas-btn:focus-visible { outline: 2px solid #db2777; outline-offset: 2px; }
            /* Inputs dentro de tarjetas (comisiones, caja): sin desborde. */
            :is(main, .sigg-modal-panel) table.responsive-cards input, :is(main, .sigg-modal-panel) table.responsive-cards select, :is(main, .sigg-modal-panel) table.responsive-cards textarea { max-width: 100%; min-width: 0; }
            /* Tablas anidadas: scroll horizontal interno, no tarjeta-dentro-de-tarjeta. */
            :is(main, .sigg-modal-panel) table.responsive-cards > tbody > tr > td > table { display: block; overflow-x: auto; min-width: 0; flex: 1 1 auto; }
            /* Modales en móvil: centrados, con margen seguro y scroll interno. */
            .sigg-modal-overlay { align-items: center !important; justify-content: center !important; padding: .75rem !important; }
            .sigg-modal-panel { width: 100% !important; max-width: none !important; height: auto !important; max-height: calc(100dvh - 1.5rem) !important; border-radius: .75rem !important; margin: 0 !important; }
        }
        /* Bloqueo de scroll de fondo con modal abierto (desktop y móvil). */
        html.sigg-bloqueado, html.sigg-bloqueado body { overflow: hidden; }
        html.sigg-bloqueado .sigg-contenido, html.sigg-bloqueado aside nav { overflow: hidden; }
        .sigg-modal-overlay { z-index: 100; overscroll-behavior: contain; padding-top: max(.75rem, env(safe-area-inset-top)); padding-bottom: max(.75rem, env(safe-area-inset-bottom)); }
        /* El visor necesita una altura definida; su iframe absoluto no aporta altura. */
        .modal-preview-documento .sigg-modal-panel {
            width: 100%;
            max-width: 64rem;
            height: 90dvh;
            max-height: calc(100dvh - 2rem);
        }
        .modal-preview-documento .sigg-modal-panel > div:nth-child(2) {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding: 1rem;
        }
        .modal-preview-documento .sigg-modal-panel > div:nth-child(2) > div {
            flex: 1;
            height: auto;
        }
        @media (width < 768px) {
            .modal-preview-documento .sigg-modal-panel { height: calc(100dvh - 1.5rem) !important; }
            .modal-preview-documento .sigg-modal-panel > div:nth-child(2) { padding: .75rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            :is(main, .sigg-modal-panel) table.responsive-cards .btn-accion { transition: none; }
        }
    </style>

    <link rel="icon" type="image/png" href="{{ asset('icon/icongym.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icon/icongym.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>

    {{-- CSS de CDN sin bloquear el primer pintado (media="print" + onload); fallback sin JS en <noscript>. --}}
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')

    {{-- Prerender de navegaciones internas (Speculation Rules): carga la siguiente vista en segundo plano
         al interactuar (hover/focus), de modo que el cambio de vista sea prácticamente instantáneo
         (sin esperar al servidor ni skeleton). Solo Chromium/Edge; en otros navegadores se ignora. --}}
    <script type="speculationrules">
    {
      "prerender": [
        {
          "where": {
            "and": [
              { "href_matches": "/*" },
              { "not": { "href_matches": "/logout*" } }
            ]
          },
          "eagerness": "moderate"
        }
      ]
    }
    </script>
</head>
<body class="bg-gray-50" :class="{ 'sigg-menu-movil': mobileMenuOpen }" x-data="{
    sidebarOpen: window.innerWidth >= 1024,
    mobileMenuOpen: false,
    expandedMenus: {},
    isMobile: window.innerWidth < 1024,
    sidebarCollapsed: false,
    navegando: false,

    toggleSubmenu(menuId) {
        this.expandedMenus[menuId] = !this.expandedMenus[menuId];
    },
    isExpanded(menuId) {
        return this.expandedMenus[menuId] || false;
    },
    init() {
        this.sidebarOpen = window.innerWidth >= 1024;
        
        // Escuchar cambios de tamaño
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 1024) {
                this.sidebarOpen = true;
                this.mobileMenuOpen = false;
            } else {
                this.sidebarOpen = false;
            }
        });
    }

    
}" x-init="init()">
  
    <x-toast-notifications />
    <div id="sigg-topbar" aria-hidden="true"></div>

    <div class="flex h-screen bg-gray-50">
        <x-sidebar />
        <main class="flex-1 flex flex-col overflow-hidden w-full">

            @include('partials.header')

            <div class="flex-1 overflow-auto p-3 sm:p-4 lg:p-8 bg-gray-50 sigg-contenido">
                {{-- Contenido real: oculto solo mientras navega (Alpine `navegando`). --}}
                <div x-show="!navegando">
                    @include('partials.validation-errors')
                    @yield('content')
                </div>

                {{-- Skeleton de navegación: sustituye al spinner giratorio mientras carga la siguiente vista.
                     Se activa con `navegando-iniciar` (respeta data-no-loader y prefers-reduced-motion vía .sigg-skeleton-row). --}}
                <div x-show="navegando"
                     x-cloak
                     @navegando-iniciar.window="navegando = true"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     class="sigg-skeleton-row"
                     aria-hidden="true">
                    {{-- Toolbar fantasma: título + CTA --}}
                    <div class="flex items-center justify-between gap-3 mb-6">
                        <div class="h-7 sm:h-8 w-48 sm:w-64 bg-gray-200 animate-pulse rounded-lg"></div>
                        <div class="h-11 w-36 sm:w-44 bg-gray-200 animate-pulse rounded-lg"></div>
                    </div>

                    {{-- Tarjetas / stats --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        @for($i = 0; $i < 4; $i++)
                            <div class="bg-white border border-gray-200 rounded-lg shadow-sm p-4 space-y-3">
                                <div class="h-3 w-24 bg-gray-200 animate-pulse rounded"></div>
                                <div class="h-7 w-20 bg-gray-200 animate-pulse rounded"></div>
                            </div>
                        @endfor
                    </div>

                    {{-- Panel de tabla --}}
                    <div class="bg-white border border-gray-200 rounded-lg shadow-sm overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-200">
                            <div class="h-4 w-40 bg-gray-200 animate-pulse rounded"></div>
                        </div>
                        <div class="divide-y divide-gray-100">
                            @for($i = 0; $i < 6; $i++)
                                <div class="px-4 py-3 flex items-center gap-3">
                                    <div class="h-4 flex-1 bg-gray-200 animate-pulse rounded"></div>
                                    <div class="h-4 w-24 bg-gray-200 animate-pulse rounded hidden sm:block"></div>
                                    <div class="h-6 w-16 bg-gray-200 animate-pulse rounded-full hidden sm:block"></div>
                                    <div class="h-8 w-8 bg-gray-200 animate-pulse rounded-lg"></div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    @stack('scripts')
    <script>
        // Transición de navegación SIGG: barra de progreso inmediata + skeleton en el área de contenido en cargas lentas.
        (() => {
            const topbar = () => document.getElementById('sigg-topbar');
            let overlayTimer = null;
            const OVERLAY_DELAY_MS = 250;

            const iniciarTransicion = () => {
                topbar()?.classList.add('activa');
                clearTimeout(overlayTimer);
                overlayTimer = setTimeout(() => {
                    window.dispatchEvent(new CustomEvent('navegando-iniciar'));
                }, OVERLAY_DELAY_MS);
            };

            const esNavegacionInterna = (a) => {
                if (!a || !a.href) return false;
                if (a.target && a.target !== '_self') return false;
                if (a.hasAttribute('download') || a.hasAttribute('data-no-loader')) return false;
                if (a.href.startsWith('javascript:') || a.href.startsWith('mailto:') || a.href.startsWith('tel:')) return false;
                let url;
                try { url = new URL(a.href, window.location.origin); } catch { return false; }
                if (url.origin !== window.location.origin) return false;
                if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;
                return true;
            };

            document.addEventListener('click', (e) => {
                const a = e.target.closest('a');
                if (a && esNavegacionInterna(a)) iniciarTransicion();
            });

            document.addEventListener('submit', (e) => {
                const form = e.target.closest('form');
                if (form && !form.hasAttribute('data-no-loader')) iniciarTransicion();
            });

            // Precarga al pasar el mouse por el menú: la siguiente vista abre casi al instante.
            const precargados = new Set();
            document.querySelectorAll('aside a[href]').forEach((a) => {
                if (!esNavegacionInterna(a)) return;
                a.addEventListener('mouseenter', () => {
                    if (precargados.has(a.href)) return;
                    precargados.add(a.href);
                    const link = document.createElement('link');
                    link.rel = 'prefetch';
                    link.href = a.href;
                    document.head.appendChild(link);
                }, { once: true });
            });
        })();
    </script>
    <script>
        // Reemplaza el etiquetador inicial: siggEtiquetas() es idempotente, procesa filas nuevas
        // insertadas por AJAX y respeta las clases de tarjeta compacta.
        (() => {
            const ACCION_REGEX = /^(?:acci[oó]n(?:es)?|detalle(?:s)?|ver)$/i;
            const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function esColAccion(th) {
                return ACCION_REGEX.test(th.textContent.trim());
            }

            function leerPlanTh(tabla) {
                const ths = [...tabla.querySelectorAll(':scope > thead > tr > th')];
                return ths.map((th, idx) => {
                    const etiqueta = th.textContent.trim();
                    if (esColAccion(th)) return { idx, etiqueta, rol: 'acciones' };
                    if (th.hasAttribute('data-card-prioritario')) return { idx, etiqueta, rol: 'prioritario' };
                    if (th.hasAttribute('data-card-oculto')) return { idx, etiqueta, rol: 'oculto' };
                    return { idx, etiqueta, rol: tabla.dataset.card === 'compacta' ? 'secundario' : 'visible' };
                });
            }

            function aplicarPlan(fila, plan) {
                fila.querySelectorAll(':scope > td').forEach((td, i) => {
                    const p = plan[i];
                    if (!p) return;
                    td.dataset.label = p.etiqueta;
                    td.dataset.cardRol = p.rol;
                    if (p.rol === 'acciones') {
                        td.style.justifyContent = 'center';
                        td.style.textAlign = 'center';
                        prepararBotones(td);
                    }
                });
            }

            function prepararBotones(celda) {
                celda.querySelectorAll('.btn-accion').forEach(boton => {
                    const etiqueta = boton.getAttribute('aria-label') || boton.getAttribute('title');
                    if (etiqueta && !boton.getAttribute('aria-label')) boton.setAttribute('aria-label', etiqueta);
                });
            }

            function necesitaToggle(fila, plan) {
                return plan.some(p => p.rol === 'secundario') && [...fila.children].some(td => td.dataset.cardRol === 'secundario');
            }

            function construirBotonToggle() {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sigg-ver-mas-btn';
                btn.setAttribute('aria-expanded', 'false');
                btn.innerHTML = '<i class="fas fa-chevron-down" aria-hidden="true"></i><span>Ver más</span>';
                return btn;
            }

            function inyectarToggle(fila) {
                if (fila.nextElementSibling && fila.nextElementSibling.classList.contains('sigg-ver-mas-row')) return;
                fila.classList.add('sigg-con-toggle');
                const toggleRow = document.createElement('tr');
                toggleRow.className = 'sigg-ver-mas-row';
                const toggleCell = document.createElement('td');
                toggleCell.colSpan = fila.children.length;
                toggleCell.appendChild(construirBotonToggle());
                toggleRow.appendChild(toggleCell);
                fila.parentNode.insertBefore(toggleRow, fila.nextSibling);
                toggleRow.addEventListener('click', () => {
                    const expandida = fila.classList.toggle('sigg-expandida');
                    toggleRow.querySelector('button').setAttribute('aria-expanded', String(expandida));
                    toggleRow.querySelector('span').textContent = expandida ? 'Ver menos' : 'Ver más';
                    const icono = toggleRow.querySelector('i');
                    icono.className = `fas fa-${expandida ? 'chevron-up' : 'chevron-down'}`;
                });
            }

            function procesarTabla(tabla) {
                if (tabla.classList.contains('responsive-cards')) {
                    tabla.querySelectorAll(':scope > tbody > tr:not(.sigg-ver-mas-row):not([colspan])').forEach(tr => {
                        if (!tr.querySelector('td') || tr.querySelector(':scope > td[colspan]')) return;
                        const plan = leerPlanTh(tabla);
                        aplicarPlan(tr, plan);
                        if (tabla.dataset.card === 'compacta' && necesitaToggle(tr, plan)) {
                            inyectarToggle(tr);
                        }
                    });
                    return;
                }
                if (tabla.dataset.responsive === 'off') return;
                const plan = leerPlanTh(tabla);
                if (!plan.length) return;
                tabla.classList.add('responsive-cards');
                tabla.querySelectorAll(':scope > tbody > tr').forEach(tr => {
                    if (!tr.querySelector('td') || tr.querySelector(':scope > td[colspan]')) return;
                    tr.querySelectorAll(':scope > td').forEach((td, i) => {
                        const p = plan[i];
                        if (!p) return;
                        const th = tabla.querySelector(`:scope > thead > tr > th:nth-child(${i + 1})`);
                        if (th) td.dataset.label = th.textContent.trim();
                        td.dataset.cardRol = p.rol;
                        if (p.rol === 'acciones') {
                            td.style.justifyContent = 'center';
                            td.style.textAlign = 'center';
                            prepararBotones(td);
                        }
                    });
                    if (tabla.dataset.card === 'compacta' && necesitaToggle(tr, plan)) {
                        inyectarToggle(tr);
                    }
                });
            }

            const siggEtiquetas = (raiz = document) => {
                const tablas = new Set(raiz.querySelectorAll('table'));
                const tablaPadre = raiz.closest?.('table');
                if (tablaPadre) tablas.add(tablaPadre);
                tablas.forEach(tabla => {
                    if (tabla.closest('main, .sigg-modal-panel')) procesarTabla(tabla);
                });
            };

            // El contenido ya está parseado: preparar antes de esperar a Vite/Alpine.
            siggEtiquetas();
            document.addEventListener('DOMContentLoaded', () => siggEtiquetas());

            // Observer para filas añadidas por JS (Alpine/AJAX).
            if (typeof MutationObserver !== 'undefined') {
                const mo = new MutationObserver(mutations => {
                    mutations.forEach(m => {
                        m.addedNodes.forEach(node => {
                            if (node.nodeType !== 1) return;
                            if (node.tagName === 'TABLE') siggEtiquetas(node.parentNode ?? document);
                            else if (node.querySelector) siggEtiquetas(node);
                        });
                    });
                });
                mo.observe(document.documentElement, { childList: true, subtree: true });
            }

            window.siggEtiquetas = siggEtiquetas;
        })();
    </script>
    <script>
        // Cada vista comienza arriba aunque el contenedor interno conservara el scroll anterior.
        (() => {
            const reiniciarScroll = () => {
                const contenido = document.querySelector('.sigg-contenido');
                if (contenido) contenido.scrollTop = 0;
            };

            document.addEventListener('DOMContentLoaded', reiniciarScroll);
            window.addEventListener('pageshow', reiniciarScroll);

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
        })();
    </script>
    <script>
        // Bloqueo de scroll de fondo con modal abierto: congela .sigg-contenido y el menú
        // lateral mientras algún overlay sea visible (incluye modales apilados).
        (() => {
            // Ojo: no usar offsetParent (es null en position:fixed); el display computado
            // cubre x-show de Alpine y x-cloak inicial.
            const hayModalAbierto = () => [...document.querySelectorAll('.sigg-modal-overlay')]
                .some((el) => window.getComputedStyle(el).display !== 'none');

            const sincronizar = () => {
                document.documentElement.classList.toggle('sigg-bloqueado', hayModalAbierto());
            };

            document.addEventListener('DOMContentLoaded', sincronizar);

            if (typeof MutationObserver !== 'undefined') {
                const mo = new MutationObserver(sincronizar);
                mo.observe(document.documentElement, {
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['style', 'class'],
                });
            }

            window.siggModales = { sincronizar };
        })();
    </script>

</body>
</html>
