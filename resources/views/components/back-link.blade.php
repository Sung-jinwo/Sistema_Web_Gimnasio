@props(['href'])

<a href="{{ $href }}" {{ $attributes->class([
    'sigg-back-link inline-flex min-h-[44px] items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-pink-600',
    'hover:bg-pink-50 hover:text-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2',
]) }}>
    <i class="fas fa-arrow-left" aria-hidden="true"></i>
    <span>{{ $slot }}</span>
</a>
