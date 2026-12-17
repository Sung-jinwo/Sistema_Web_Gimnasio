<header class="bg-white border-b border-gray-200 sticky top-0 z-10 shadow-sm flex-shrink-0">
    <div class="px-3 sm:px-4 lg:px-8 py-3 sm:py-4 flex items-center justify-between gap-2">
        <div class="flex min-w-0 items-center gap-2 sm:gap-4">
            <button 
                @click="mobileMenuOpen = !mobileMenuOpen; if (mobileMenuOpen) { sidebarOpen = true; }"
                aria-label="Abrir menú"
                class="lg:hidden shrink-0 inline-flex h-11 w-11 items-center justify-center hover:bg-gray-100 rounded-lg transition-colors">
                <svg class="w-6 h-6 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>
            <div class="min-w-0">
                <h2 class="text-xl lg:text-2xl font-bold text-gray-900">@yield('page-title', 'Título')</h2>
                <p class="hidden sm:block text-xs lg:text-sm text-gray-600 text-pretty">@yield('page-subtitle', 'Subtítulo')</p>
            </div>
        </div>
        <div class="flex shrink-0 items-center gap-1 sm:gap-3">
            <x-notification-dropdown />

            <a href="{{ route('password.change.form') }}"
               class="inline-flex h-11 w-11 items-center justify-center text-gray-600 hover:text-pink-600 hover:bg-gray-100 rounded-lg transition-colors"
               title="Cambiar contraseña"
               aria-label="Cambiar contraseña">
                <i class="fas fa-key"></i>
            </a>
        </div>
    </div>
</header>
