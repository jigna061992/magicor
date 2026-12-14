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
    | Monthly salary, after the client's "MAGICOR WORLD – Salary" poster (2026-12-06, decision E11). Replaces the earlier
    | 7,500 / 10,000 numbers.
    |  - Diamond: 25 active directs, 10 of whom are Super Star (15 active directs each, as the Direct Referral Incentive).
    |  - Crown: Diamond first, then 10 active directs who are Diamond achievers themselves.
    | percent = share of the Club Fund, cap = the most one member can ever receive ("up to"). Not guaranteed.
    */
    'salary' => [
        1 => ['name' => 'Diamond', 'directs' => 25, 'legs' => 10, 'leg_directs' => 15, 'percent' => 10, 'cap' => 10000],
        2 => ['name' => 'Crown', 'requires' => 1, 'legs' => 10, 'leg_salary' => 1, 'percent' => 10, 'cap' => 25000],
    ],

    /*
    | Withdrawal (client 2026-12-07). Circle and Magic Table income: 50% of the amount withdrawn goes to the Club Fund, and the other
    | half is split 5% Company, 10% Activation Fund, 85% member. Bonuses (Direct Referral Incentive, Value Back Bonus, Royalty, Salary)
    | need no direct referrals. 'bonus_club_percent' is the share of a withdrawn bonus that goes to the Club Fund; 0 = none
    | (the bonus is already paid from the Club Fund), 50 = the same as circle income. The 5% / 10% / 85% always apply.
    */
    'withdrawal' => [
        'bonus_club_percent' => (int) env('MAGICOR_BONUS_CLUB_PERCENT', 0),
        // Client 2026-12-14: every withdrawal is exactly this many demo USDT (before the 50% Club Fund share).
        // From the second withdrawal on, a new eligible direct sponsor is needed since the previous one.
        'amount' => (int) env('MAGICOR_WITHDRAWAL_AMOUNT', 50),
    ],
        /*
    | Manual USDT payment for activating Circle 1: the wallet members pay to.
    */
    'payment' => [
        'wallet_address' => env('MAGICOR_PAY_WALLET', ''),
        'network' => env('MAGICOR_PAY_NETWORK', 'BNB Smart Chain Testnet'),
        // true = the page says this is a demo payment with test USDT and no real money.
        'demo' => (bool) env('MAGICOR_PAY_DEMO', true),
        // The admin opens a submitted transaction here: this URL + the hash. Use https://bscscan.com/tx/ on mainnet.
        'explorer_tx_url' => env('MAGICOR_PAY_EXPLORER', 'https://testnet.bscscan.com/tx/'),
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
