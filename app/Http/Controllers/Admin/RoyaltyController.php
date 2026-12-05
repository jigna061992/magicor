<?php

namespace App\Http\Controllers\Admin;

use App\Services\Incentive\RoyaltyService;

class RoyaltyController extends GoalIncomeController
{
    public function __construct(RoyaltyService $royalty)
    {
        parent::__construct($royalty);
    }

    protected function texts(): array
    {
        return [
            'route' => 'admin.royalty',
            'number' => 'royalty_no',
            'name' => __('Royalty'),
            'title' => __('Weekly Royalty'),
            'intro' => __('Shared every week among the members who have entered Circle 5 or Circle 10.'),
            'period' => __('Week'),
            'any_day' => __('Any day of the week'),
            'help' => __('A week is Monday to Sunday. It is shared by itself on Monday at 00:15 India time. What is not paid goes to the same royalty next week.'),
            'empty' => __('No week has been distributed yet.'),
            'goals' => array_map(fn (array $goal) => __('Circle :n', ['n' => $goal['circle']]), $this->income->goals()),
        ];
    }
}
