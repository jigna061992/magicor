{{--
    Opening animation, once per browser session. resources/js/intro.js runs it.
    Hidden by CSS unless <html> has the class "intro-on" (set by x-intro-gate), so the page works without JavaScript or 3D.
--}}
<div class="magic-intro" data-magic-intro role="dialog" aria-modal="true" aria-label="{{ __('MAGICOR opening animation') }}">
    <div class="magic-intro-sky" data-intro-sky></div>
    <svg class="magic-intro-ring" data-intro-ring viewBox="0 0 200 200" aria-hidden="true">
        <circle cx="100" cy="100" r="100" fill="none" stroke="#8d47ea" stroke-width="7" opacity=".5" pathLength="1" stroke-dasharray="1" stroke-dashoffset="1" />
        <circle cx="100" cy="100" r="100" fill="none" stroke="#ffd561" stroke-width="2.5" pathLength="1" stroke-dasharray="1" stroke-dashoffset="1" />
    </svg>
    <img src="/images/magicor-logo.png" alt="" width="640" height="640" class="magic-intro-logo" data-intro-logo>
    <button type="button" class="magic-intro-skip" data-intro-skip>{{ __('Skip Intro') }}</button>
</div>
