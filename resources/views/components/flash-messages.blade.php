{{-- Success / error notifications from session flash data. --}}
@foreach (['success' => ['bg-emerald-400/15 border-emerald-400/40 text-emerald-300', 'check'], 'info' => ['bg-sky-400/15 border-sky-400/40 text-sky-200', 'info'], 'error' => ['bg-rose-400/15 border-rose-400/40 text-rose-300', 'alert']] as $key => [$classes, $icon])
    @if (session($key))
        <div role="alert" data-autohide="5000" class="mb-6 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm {{ $classes }}">
            <x-icon :name="$icon" />
            <p class="flex-1">{{ session($key) }}</p>
        </div>
    @endif
@endforeach
