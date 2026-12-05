{{-- Small message at the bottom, shown by the `toast` event (see `copier` in resources/js/app.js). --}}
<div x-data="{ text: '', timer: null }" @toast.window="text = $event.detail; clearTimeout(timer); timer = setTimeout(() => text = '', 1800)"
     class="pointer-events-none fixed inset-x-0 bottom-28 z-50 md:bottom-10 flex justify-center px-4" role="status" aria-live="polite">
    <span x-show="text" x-text="text" x-transition.opacity x-cloak class="rounded-full border border-gold-400/60 bg-night-800 px-5 py-2.5 text-sm font-semibold text-white shadow-2xl"></span>
</div>
