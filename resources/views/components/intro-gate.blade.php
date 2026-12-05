{{-- In <head>, before the page is painted: show the intro on the first page of a browser session only. --}}
<script>
    try {
        if (!sessionStorage.getItem('magicor-intro') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('intro-on');
            // If the script never starts (slow or blocked), the page opens anyway.
            window.introFailsafe = setTimeout(() => document.documentElement.classList.remove('intro-on'), 6000);
        }
    } catch { /* no session storage: no intro */ }
</script>
