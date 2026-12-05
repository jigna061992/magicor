{{--
    Multi-colour line that runs around a card. Put it first inside an element with the class magic-neon, magic-raised or magic-panel.
    `hidden` only keeps Tailwind's divide-* and space-* from counting it as a child; the CSS shows it.
--}}
<span class="magic-spin-border" hidden wire:ignore style="--wait: -{{ random_int(0, 70) / 10 }}s" aria-hidden="true"></span>
