<div x-data="notificationMenu" data-url="{{ route('notificaciones.no-leidas') }}" data-leida-url="{{ route('notificaciones.leida', '__ID__') }}" @keydown.escape.window="open = false" class="relative">
    <button type="button" @click="alternar()" aria-label="Notificaciones" :aria-expanded="open.toString()" aria-controls="notificaciones-menu" class="relative inline-flex h-11 w-11 items-center justify-center rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-pink-600">
        <i class="fas fa-bell text-xl"></i>
        @if($totalNoLeidas > 0)
            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                {{ $totalNoLeidas > 9 ? '9+' : $totalNoLeidas }}
            </span>
        @endif
    </button>

    <div id="notificaciones-menu" x-show="open"
         x-cloak
         @click.away="open = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-x-3 top-16 sm:absolute sm:inset-x-auto sm:right-0 sm:top-full mt-2 sm:w-80 max-h-[calc(100dvh-6rem)] flex flex-col bg-white rounded-lg shadow-lg border border-gray-200 z-50">
        
        <div class="shrink-0 p-3 border-b border-gray-200 flex items-center justify-between gap-2">
            <h3 class="font-semibold text-gray-900">Notificaciones</h3>
            @if($totalNoLeidas > 0)
                <form action="{{ route('notificaciones.marcar-todas') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs text-pink-600 hover:text-pink-700">
                        Marcar todas como leídas
                    </button>
                </form>
            @endif
        </div>

        <div class="min-h-0 max-h-96 overflow-y-auto">
            <p x-show="cargando" role="status" class="p-6 text-center text-sm text-gray-500">Cargando notificaciones…</p>
            <div x-show="error" class="p-3 text-sm text-red-700" role="alert"><span x-text="error"></span><button type="button" @click="cargar()" class="ml-2 underline">Reintentar</button></div>
            <template x-for="aviso in notificaciones" :key="aviso.id_notificacion">
                <div class="p-3 border-b border-gray-100 flex items-start gap-3 hover:bg-gray-50">
                    <i class="fas fa-bell mt-1 text-pink-600" aria-hidden="true"></i>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900" x-text="aviso.titulo"></p>
                        <p class="text-xs text-gray-600 mt-1 break-words" x-text="aviso.mensaje"></p>
                        <p class="text-xs text-gray-400 mt-1" x-text="aviso.fecha_formato"></p>
                    </div>
                    <form :action="$el.closest('[data-leida-url]').dataset.leidaUrl.replace('__ID__', aviso.id_notificacion)" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex h-11 w-11 items-center justify-center text-gray-500 hover:text-pink-600" aria-label="Marcar como leída"><i class="fas fa-check" aria-hidden="true"></i></button>
                    </form>
                </div>
            </template>
            <p x-show="!cargando && !error && notificaciones.length === 0" class="p-6 text-center text-sm text-gray-500">No tienes notificaciones</p>
        </div>

        <div class="shrink-0 p-3 border-t border-gray-200">
            <a href="{{ route('notificaciones.index') }}" class="block text-center text-sm text-pink-600 hover:text-pink-700 font-medium">
                Ver todas las notificaciones
            </a>
        </div>
    </div>
</div>
