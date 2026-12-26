
@if($errors->any())
    <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-red-800" role="alert">
        <p class="font-semibold"><i class="fas fa-circle-exclamation mr-2"></i>No se pudo completar la operación:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

@unless($soloErrores ?? false)
    @foreach(['success', 'error', 'warning', 'info'] as $tipo)
        @if(session($tipo))
            <span hidden data-flash-notification data-type="{{ $tipo }}" data-message="{{ session($tipo) }}"></span>
        @endif
    @endforeach
@endunless
