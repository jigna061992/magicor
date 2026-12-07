<?php

namespace App\Http\Controllers\Admin;

use App\Services\Incentive\SalaryService;

class SalaryController extends GoalIncomeController
{
    public function __construct(SalaryService $salary)
    {
        parent::__construct($salary);
    }

    protected function texts(): array
    {
        return [
            'route' => 'admin.salary',
            'number' => 'salary_no',
            'name' => __('Salary'),
            'title' => __('Monthly Salary'),
            'intro' => __('Shared every month among the members with a large enough team.'),
            'period' => __('Month'),
            'any_day' => __('Any day of the month'),
            'help' => __('A calendar month is shared by itself on the 1st of the next month at 00:20 India time. What is not paid goes to the same salary next month.'),
            'empty' => __('No month has been distributed yet.'),
            'goals' => array_map(fn (array $goal) => isset($goal['requires'])
                ? __(':rank first, then :legs directs who reached :leg', ['rank' => $this->income->goals()[$goal['requires']]['name'], 'legs' => $goal['legs'], 'leg' => $this->income->goals()[$goal['leg_salary']]['name']])
                : __(':directs directs, :legs of them Super Star (:leg directs each)', ['directs' => $goal['directs'], 'legs' => $goal['legs'], 'leg' => $goal['leg_directs']]), $this->income->goals()),
            'labels' => array_map(fn (array $goal) => __(':rank Rank', ['rank' => $goal['name']]), $this->income->goals()),
        ];
    }
}
