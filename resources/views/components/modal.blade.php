{{-- resources/views/components/modal.blade.php --}}

@props(['show' => 'false', 'maxWidth' => 'md'])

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
        {{ $attributes->merge(['class' => 'sigg-modal-overlay fixed inset-0 bg-black/50 flex items-center justify-center z-[100] p-3 sm:p-4']) }}
        @click.self="{{ $show }} = false">
    
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        class="sigg-modal-panel bg-white rounded-xl w-full {{ $getSizeClass() }} shadow-lg max-h-[calc(100dvh-1.5rem)] sm:max-h-[90dvh] overflow-hidden flex flex-col">
        @if($title)
            <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-200 flex-shrink-0">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="text-base sm:text-lg font-bold text-gray-900 min-w-0 break-words">{{ $title }}</h3>
                    @if($dismissible)
                        <button 
                            @click="{{ $show }} = false"
                            aria-label="Cerrar modal"
                            class="shrink-0 w-11 h-11 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <div class="p-4 sm:p-6 overflow-y-auto flex-1 min-h-0">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="px-4 sm:px-6 py-3 sm:py-4 border-t border-gray-200 bg-gray-50 rounded-b-lg flex-shrink-0">
                {{ $footer }}
            </div>
        @endisset
        </div>
    </div>
</template>
