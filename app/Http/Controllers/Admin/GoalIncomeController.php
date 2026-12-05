<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Incentive\GoalDistribution;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Runs and manual run of Royalty and Salary. The rules are in the services. DEMO CREDITS ONLY.
 */
abstract class GoalIncomeController extends Controller
{
    public function __construct(protected readonly GoalDistribution $income)
    {
    }

    /**
     * @return array{route: string, number: string, name: string, title: string, intro: string, period: string, any_day: string, help: string, empty: string, goals: array<int, string>}
     */
    abstract protected function texts(): array;

    public function index(): View
    {
        return view('admin.goal-income.index', [
            'texts' => $this->texts(),
            'runs' => $this->income->runList(),
            'totals' => $this->income->totals(),
            'date' => $this->income->defaultDate(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $date = $request->validate(['date' => ['required', 'date_format:Y-m-d']])['date'];

        try {
            $run = $this->income->distribute($date);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable) {
            return back()->with('error', __('The run failed and nothing was paid. The reason is in the list.'));   // already reported
        }

        return redirect()->route($this->texts()['route'].'.show', $run)
            ->with('success', __(':date distributed: :amount demo USDT paid.', ['date' => $run->dateLabel(), 'amount' => number_format((float) $run->paid_total, 2)]));
    }

    public function show(Request $request, int $run): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;
        $run = $this->income->findRun($run);

        return view('admin.goal-income.show', [
            'texts' => $this->texts(),
            'run' => $run,
            'search' => $search,
            'payouts' => $this->income->runPayouts($run, $search),
        ]);
    }
}
