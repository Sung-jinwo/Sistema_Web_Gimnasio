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
<body class="bg-gray-50" :class="{ 'sigg-menu-movil': mobileMenuOpen }" x-data="appShell" data-page="@yield('page-module')">
  
    <x-toast-notifications />
    <div id="sigg-topbar" aria-hidden="true"></div>

    <div class="flex h-screen bg-gray-50">
        <x-sidebar />
        <main class="flex-1 flex flex-col overflow-hidden w-full">

            @include('partials.header')

            <div class="flex-1 overflow-auto p-3 sm:p-4 lg:p-8 bg-gray-50 sigg-contenido">
                {{-- Contenido real: oculto solo mientras navega (Alpine `navegando`). --}}
                @fragment('page-content')
                <div id="sigg-page-content" x-show="!navegando">
                    @include('partials.validation-errors')
                    @yield('content')
                </div>
                @endfragment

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

</body>
</html>
