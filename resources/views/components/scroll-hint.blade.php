{{-- Above a wide table on phones. The table itself sits in a div with the class magic-scroll. --}}
<p {{ $attributes->merge(['class' => 'flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold text-gold-200 md:hidden']) }}><span aria-hidden="true">&larr;</span> {{ __('Swipe sideways to see all columns') }} <span aria-hidden="true">&rarr;</span></p>
