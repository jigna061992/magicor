{{-- One member and everyone below. Native <details>, so it opens and closes without JavaScript. --}}
@php($person = $node['user'])
<li>
    @if ($node['children'])
        <details @if ($open) open @endif class="group">
            <summary class="cursor-pointer rounded-lg border border-white/10 px-3 py-2.5 text-sm marker:text-mist-300 hover:bg-white/5">
                @include('referrals.person', ['person' => $person])
                <span class="ml-1 text-mist-300">· {{ trans_choice(':count direct|:count direct', count($node['children'])) }}</span>
            </summary>
            <ul class="ml-3 mt-2 space-y-2 border-l border-white/10 pl-3 sm:ml-5 sm:pl-5">
                @foreach ($node['children'] as $child)
                    @include('referrals.node', ['node' => $child, 'open' => false])
                @endforeach
            </ul>
        </details>
    @else
        <div class="rounded-lg border border-white/10 px-3 py-2.5 text-sm">@include('referrals.person', ['person' => $person])</div>
    @endif
</li>
