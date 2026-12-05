<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EligibilityFilterRequest;
use App\Http\Requests\LedgerFilterRequest;
use App\Services\Circle\CircleIncomeReportService;
use Illuminate\View\View;

/**
 * Audit of the circle income rules of 2026-12-05: eligibility per member and circle, held and released income,
 * and every Activation Fund movement. View only.
 */
class CircleIncomeController extends Controller
{
    public function __construct(private readonly CircleIncomeReportService $reports)
    {
    }

    public function eligibility(EligibilityFilterRequest $request): View
    {
        return view('admin.circle-eligibility', [
            'totals' => $this->reports->platformTotals(),
            'rows' => $this->reports->adminRows($request->validated()),
            'filters' => $request->validated(),
        ]);
    }

    public function activationFund(LedgerFilterRequest $request): View
    {
        return view('admin.activation-fund', [
            'totals' => $this->reports->platformTotals(),
            'entries' => $this->reports->activationHistory(null, $request->validated()),
            'filters' => $request->validated(),
        ]);
    }
}
