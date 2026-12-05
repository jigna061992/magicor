{{--
    The wand and its gold and violet dust behind the member pages. Decoration only. The admin panel has no moving picture (client 2026-12-04).
    Included once, in layouts/app.blade.php. Look: resources/css/magic-background.css. Movement: resources/js/magic-background.js.
--}}
@unless (auth()->user()->isSuperAdmin())
    <div class="magic-background" data-magic-background aria-hidden="true">
        <canvas data-magic-dust></canvas>
        <div class="magic-wand" data-magic-wand>
            <img src="/images/magicor-wand.svg" alt="" width="300" height="920" decoding="async">
            <span class="magic-wand-star"></span>
        </div>
    </div>
@endunless
