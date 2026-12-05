{{-- Automatic upgrades. Expects $upgrades (boards started by upgrade), $progress (Recycle 1 boards that hold position 1). --}}
@php($isAdmin = auth()->user()->isSuperAdmin())
<section class="p-5 sm:p-6">
    <h2 class="font-semibold text-white">{{ __('In progress') }} <span class="text-mist-300">({{ $progress->count() }})</span></h2>
    <p class="mt-1 text-sm text-mist-200">{{ __('Position 1 of Recycle 1 is held. The next circle starts when position 2 fills.') }}</p>
    @if ($progress->isNotEmpty())
        <ul class="mt-3 divide-y divide-white/10 text-sm">
            @foreach ($progress as $board)
                <li class="flex flex-wrap justify-between gap-3 py-2.5"><span class="font-semibold text-white">{{ $board->user->name }} <span class="font-normal text-mist-300">#{{ $board->user_id }}</span></span><span class="text-mist-100">{{ __(':amount USDT demo held for Circle :n', ['amount' => number_format((float) $board->circle->amount), 'n' => $board->circle->level + 1]) }}</span></li>
            @endforeach
        </ul>
    @endif
</section>

<section class="border-t border-white/10">
    <h2 class="px-5 pt-5 font-semibold text-white sm:px-6">{{ __('Started circles') }} <span class="text-mist-300">({{ $upgrades->total() }})</span></h2>
    @if ($upgrades->isEmpty())
        <p class="px-6 py-8 text-center text-sm text-mist-200">{{ __('No circle has started by upgrade yet.') }}</p>
    @else
        <x-scroll-hint />
        <div class="mt-3 magic-scroll overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-white/5 text-mist-200"><tr>
                    @foreach ([__('Member'), __('New circle'), __('Paid with'), __('Started')] as $heading) <th scope="col" class="px-4 py-2.5 font-medium first:pl-6 last:pr-6">{{ $heading }}</th> @endforeach
                </tr></thead>
                <tbody class="divide-y divide-white/10">
                    @foreach ($upgrades as $board)
                        <tr>
                            <td class="px-4 py-3 pl-6 font-semibold text-white">{{ $board->user->name }} <span class="font-normal text-mist-300">#{{ $board->user_id }}</span></td>
                            <td class="px-4 py-3"><a href="{{ $isAdmin ? route('admin.circles.show', [$board->user_id, $board->circle->level]) : route('circles.show', $board->circle->level) }}" class="font-semibold text-gold-300 hover:underline">{{ $board->circle->name }}</a> <span class="text-mist-200">{{ number_format((float) $board->circle->amount) }} USDT {{ __('demo') }}</span></td>
                            <td class="px-4 py-3 text-mist-100">@if ($board->parent) {{ __(':circle · :board · positions 1 and 2', ['circle' => $board->parent->circle->name, 'board' => $board->parent->boardLabel()]) }} @else — @endif</td>
                            <td class="whitespace-nowrap px-4 py-3 pr-6 text-mist-200">{{ $board->started_at->format('d M Y, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($upgrades->hasPages()) <div class="border-t border-white/10 px-6 py-3">{{ $upgrades->links() }}</div> @endif
    @endif
</section>
