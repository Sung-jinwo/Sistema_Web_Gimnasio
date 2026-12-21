@props(['show' => 'false'])

<template x-teleport="body">
    <div
        x-show="{{ $show }}"
        x-cloak
        role="dialog"
        aria-modal="true"
        @keydown.escape.window="{{ $show }} = false"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        {{ $attributes->merge(['class' => 'sigg-modal-overlay fixed inset-0 m-0! bg-black/50 flex items-center justify-center z-[100] p-3 sm:p-4']) }}
        @click.self="{{ $show }} = false">
    
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        class="sigg-modal-panel bg-white rounded-xl w-full {{ $getSizeClass() }} max-h-[calc(100dvh-1.5rem)] sm:max-h-[90dvh] overflow-hidden flex flex-col shadow-lg">
        
        <!-- Header Mejorado -->
        @if($title)
            <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-200 bg-gradient-to-r {{ $getHeaderColorClass() }} flex-shrink-0">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($icon)
                            <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center flex-shrink-0">
                                {!! $icon !!}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h3 id="{{ $attributes->get('id', 'modal') }}Title" class="text-lg sm:text-xl font-bold text-white break-words">{{ $title }}</h3>
                            @if($subtitle)
                                <p class="hidden sm:block text-white/90 text-sm mt-0.5 break-words">{{ $subtitle }}</p>
                            @endif
                        </div>
                    </div>
                    <button 
                        @click="{{ $show }} = false"
                        aria-label="Cerrar modal"
                        class="shrink-0 w-11 h-11 inline-flex items-center justify-center rounded-lg text-white/80 hover:text-white hover:bg-white/15 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>
        @endif

        <!-- Contenido: siempre con scroll interno limitado al viewport -->
        <div class="flex-1 min-h-0 overflow-y-auto p-4 sm:p-6">
            {{ $slot }}
        </div>

        <!-- Footer -->
        @isset($footer)
            <div class="px-4 sm:px-6 py-3 sm:py-4 border-t border-gray-200 bg-gray-50 flex-shrink-0">
                {{ $footer }}
            </div>
        @endisset
        </div>
    </div>
</template>
