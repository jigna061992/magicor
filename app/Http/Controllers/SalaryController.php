<?php

namespace App\Http\Controllers;

use App\Services\Incentive\SalaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalaryController extends Controller
{
    public function __invoke(Request $request, SalaryService $salary): View
    {
        return view('incentives.salary', [
            'overview' => $salary->memberOverview($request->user()),
            'payouts' => $salary->memberPayouts($request->user()),
        ]);
    }
}
