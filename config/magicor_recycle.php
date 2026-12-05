<?php

/*
| What each position of each board does when it is filled. SIMULATION ONLY.
|
| boards:  recycle number => [position 1, position 2, position 3]   (0 = the first board)
| forever: the rule for every recycle after the last one listed
| sources: where the rule is written. "Poster" = MAGICOR (5 USDT) COMING SOON.pdf, "Report" = Simple Report
|
| Actions are App\Enums\PositionAction values. "sponsor_placement:3" = Sponsor 3, "downline_placement:3" = Downline 3.
| Sponsor N is N levels above the member (1 = direct sponsor). Downline 1 is the first member directly under the member,
| Downline 2 the first member directly under Downline 1, and so on (client's picture 2026-12-02; it replaces the posters' worldwide single leg).
| Every circle uses these rules with its own amount (client answer Q1). One exception: Circle 15 has no next circle, so there
| held_for_upgrade and start_next_circle are the owner's income (client 2026-12-04, see CircleRecycleRuleService::resolve).
| Do not add or change a rule without a source.
*/
return [

    'boards' => [
        0 => ['magic_table_start', 'returned_amount', 'next_recycle'],
        1 => ['held_for_upgrade', 'start_next_circle', 'next_recycle'],
        2 => ['club_fund', 'sponsor_placement:1', 'next_recycle'],
        3 => ['member_income', 'downline_placement:1', 'next_recycle'],
        4 => ['club_fund', 'sponsor_placement:2', 'next_recycle'],
        5 => ['member_income', 'downline_placement:2', 'next_recycle'],
        6 => ['club_fund', 'sponsor_placement:3', 'next_recycle'],
        7 => ['member_income', 'downline_placement:3', 'next_recycle'],
        8 => ['club_fund', 'sponsor_placement:4', 'next_recycle'],
        9 => ['member_income', 'downline_placement:4', 'next_recycle'],
        10 => ['club_fund', 'sponsor_placement:5', 'next_recycle'],
        11 => ['member_income', 'downline_placement:5', 'next_recycle'],
        12 => ['club_fund', 'sponsor_placement:6', 'next_recycle'],
        13 => ['member_income', 'downline_placement:6', 'next_recycle'],
        14 => ['club_fund', 'sponsor_placement:7', 'next_recycle'],
        15 => ['member_income', 'downline_placement:7', 'next_recycle'],
        16 => ['club_fund', 'sponsor_placement:8', 'next_recycle'],
        17 => ['member_income', 'downline_placement:8', 'next_recycle'],
        18 => ['club_fund', 'sponsor_placement:9', 'next_recycle'],
        19 => ['member_income', 'downline_placement:9', 'next_recycle'],
        20 => ['club_fund', 'sponsor_placement:10', 'next_recycle'],
        21 => ['member_income', 'downline_placement:10', 'next_recycle'],
    ],

    'forever' => ['club_fund', 'member_income', 'next_recycle'],

    'sources' => [
        0 => 'Report §3, Poster p.4',
        1 => 'Report §5, Poster p.5',
        2 => 'Report §5, Poster p.6',
        3 => 'Report §5, Poster p.7',
        4 => 'Report §5, Poster p.8',
        5 => 'Report §5, Poster p.9',
        'table' => 'Report §5, Poster p.10',
        'forever' => 'Report §5, Poster p.12',
    ],

];
