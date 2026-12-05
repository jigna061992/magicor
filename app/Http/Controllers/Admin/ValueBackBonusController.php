<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ValueBackBonusRun;
use App\Services\Incentive\ValueBackBonusService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Value Back Bonus: runs and manual run. The rules are in ValueBackBonusService. DEMO CREDITS ONLY.
 */
class ValueBackBonusController extends Controller
{
    public function __construct(private readonly ValueBackBonusService $bonus)
    {
    }

    public function index(): View
    {
        return view('admin.value-back.index', [
            'runs' => ValueBackBonusRun::orderByDesc('run_date')->paginate(ValueBackBonusService::PER_PAGE),
            'totals' => $this->bonus->totals(),
            'date' => $this->bonus->defaultDate(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $date = $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];

        try {
            $run = $this->bonus->distribute($date);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable) {
            return back()->with('error', __('The run failed and nothing was paid. The reason is in the list.'));   // already reported
        }

        return redirect()->route('admin.value-back.show', $run)
            ->with('success', __(':date distributed: :amount demo USDT paid.', ['date' => $run->dateLabel(), 'amount' => number_format((float) $run->paid_total, 2)]));
    }

    public function show(Request $request, ValueBackBonusRun $run): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        return view('admin.value-back.show', [
            'run' => $run,
            'search' => $search,
            'payouts' => $run->payouts()->with('user:id,name')
                ->when($search, fn ($q, $term) => $q->whereHas('user', fn ($u) => $u->search($term)))
                ->orderBy('user_id')->paginate(ValueBackBonusService::PER_PAGE)->withQueryString(),
        ]);
    }
}
