<?php

/*
| Magicor demo settings. Values come from .env so no credentials live in code.
*/
return [

    /*
    | Circle amounts in demo USDT, exactly as listed in the Simple Report §4
    | (Circle 1 … Circle 15). Total = 163,835. SIMULATION ONLY.
    */
    'circle_amounts' => [5, 10, 20, 40, 80, 160, 320, 640, 1280, 2560, 5120, 10240, 20480, 40960, 81920],

    /*
    | Root Member: the first account and the only one without a sponsor (RootUserSeeder).
    | Every other member needs a valid referral code (client decision, answers Q14).
    */
    'root' => [
        'email' => env('MAGICOR_ROOT_EMAIL', 'root@demo.magicor.test'),
        // Empty = the shared demo password; if that is empty too, a random one is printed once.
        'password' => env('MAGICOR_ROOT_PASSWORD'),
        'referral_code' => env('MAGICOR_ROOT_REFERRAL_CODE', 'MAGICOR-ROOT-001'),
    ],

    /*
    | Demo credits a new account starts with, enough for one activation. Not real USDT.
    | Set to 0 when the admin should give the credits by hand.
    */
    'demo_start_credits' => (float) env('MAGICOR_DEMO_START_CREDITS', 5),

    /*
    | How the Club Fund is divided, in percent (Poster p.31). The Direct Referral Incentive (50%) is edited by the admin,
    | see DirectReferralIncentiveSetting. The posters name 95%; the other 5% goes to the Company Account (client 2026-12-03).
    */
    'club_fund_shares' => [
        'Value Back Bonus' => 5,
        'Royalty' => 20,
        'Salary' => 20,
    ],
    'company_account_percent' => 5,

    // Value Back Bonus (Poster p.32): the most one member can ever receive, and the days after activation until it starts.
    'value_back' => ['max_per_member' => 10, 'wait_days' => 10],

    /*
    | Weekly royalty (Poster p.30): the circle a member must have entered (client 2026-12-04), its share of the
    | Club Fund in percent, and the most one member can ever receive. Both percentages together = 'Royalty' above.
    */
    'royalty' => [
        1 => ['circle' => 5, 'percent' => 10, 'cap' => 2500],
        2 => ['circle' => 10, 'percent' => 10, 'cap' => 5000],
    ],

    /*
    | Monthly salary (Poster p.33): own active directs, how many of them (legs) need how many active directs themselves,
    | the share of the Club Fund in percent, and the most one member can ever receive.
    | The client confirmed 7,500 and 10,000 (2026-12-04); the poster's total of 10,750 is not used.
    */
    'salary' => [
        1 => ['directs' => 15, 'legs' => 5, 'leg_directs' => 15, 'percent' => 10, 'cap' => 7500],
        2 => ['directs' => 25, 'legs' => 15, 'leg_directs' => 15, 'percent' => 10, 'cap' => 10000],
    ],

    // Which day a Club Fund amount belongs to, and when the nightly run starts (client 2026-12-04).
    'incentive_timezone' => 'Asia/Kolkata',

    // Safety limit of one placement chain, see CirclePlacementService.
    'max_placement_steps' => 1000,

    'seed' => [
        'admin_name' => env('MAGICOR_ADMIN_NAME', 'Super Admin'),
        'admin_email' => env('MAGICOR_ADMIN_EMAIL', 'admin@magicor.test'),
        // Leave empty to generate a random password during seeding (it is printed once).
        'admin_password' => env('MAGICOR_ADMIN_PASSWORD'),

        'demo_user_count' => (int) env('MAGICOR_DEMO_USER_COUNT', 0),
        // Shared password for fictional demo users. Empty = random, printed once.
        'demo_user_password' => env('MAGICOR_DEMO_USER_PASSWORD'),
    ],

];
