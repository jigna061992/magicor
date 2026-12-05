<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReferralIncentiveSettingsRequest;
use App\Models\DirectReferralIncentiveRun;
use App\Models\DirectReferralIncentiveSetting as Setting;
use App\Services\Incentive\DirectReferralIncentiveService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Direct Referral Incentive: runs, report and settings. The rules are in DirectReferralIncentiveService. DEMO CREDITS ONLY.
 */
class ReferralIncentiveController extends Controller
{
    public function __construct(private readonly DirectReferralIncentiveService $incentive)
    {
    }

    public function index(): View
    {
        return view('admin.referral-incentive.index', [
            'runs' => DirectReferralIncentiveRun::orderByDesc('run_date')->paginate(DirectReferralIncentiveService::PER_PAGE),
            'date' => $this->incentive->defaultDate(),
            'enabled' => Setting::current()->is_enabled,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $date = $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];

        try {
            $run = $this->incentive->distribute($date);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable) {
            return back()->with('error', __('The run failed and nothing was paid. The reason is in the list.'));   // already reported
        }

        return redirect()->route('admin.referral-incentive.show', $run)
            ->with('success', __(':date distributed: :amount demo USDT paid.', ['date' => $run->dateLabel(), 'amount' => number_format((float) $run->paid_total, 2)]));
    }

    public function show(Request $request, DirectReferralIncentiveRun $run): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'tier' => ['nullable', 'integer', 'in:1,2,3']]);

        return view('admin.referral-incentive.show', [
            'run' => $run,
            'filters' => $filters,
            'payouts' => $run->payouts()->with('user:id,name,email')
                ->when($filters['tier'] ?? null, fn ($q, $tier) => $q->where('tier', $tier))
                ->when($filters['search'] ?? null, fn ($q, $term) => $q->whereHas('user', fn ($u) => $u->search($term)))
                ->orderBy('tier')->orderBy('user_id')->paginate(DirectReferralIncentiveService::PER_PAGE)->withQueryString(),
        ]);
    }

    public function report(): View
    {
        return view('admin.referral-incentive.report', ['report' => $this->incentive->report()]);
    }

    public function edit(): View
    {
        return view('admin.referral-incentive.settings', ['settings' => Setting::current()]);
    }

    public function update(ReferralIncentiveSettingsRequest $request): RedirectResponse
    {
        Setting::current()->fill($request->validated())->save();

        return back()->with('success', __('Settings saved. They apply from the next run.'));
    }
}
