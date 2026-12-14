<?php

use App\Http\Controllers\ActivationFundController;
use App\Http\Controllers\Admin\CircleIncomeController;
use App\Http\Controllers\Admin\CircleReportController;
use App\Http\Controllers\Admin\CompanyAccountController;
use App\Http\Controllers\Admin\ReferralIncentiveController as AdminReferralIncentiveController;
use App\Http\Controllers\Admin\RoyaltyController as AdminRoyaltyController;
use App\Http\Controllers\Admin\SalaryController as AdminSalaryController;
use App\Http\Controllers\Admin\ValueBackBonusController as AdminValueBackBonusController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FundController as AdminFundController;
use App\Http\Controllers\Admin\FundTransferController as AdminFundTransferController;
use App\Http\Controllers\FundRequestController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\CircleActivityController;
use App\Http\Controllers\CircleController;
use App\Http\Controllers\CircleEligibilityController;
use App\Http\Controllers\CircleJoinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoWalletController;
use App\Http\Controllers\MagicTableController;
use App\Http\Controllers\MemberFundController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ReferralIncentiveController;
use App\Http\Controllers\RoyaltyController;
use App\Http\Controllers\SalaryController;
use App\Http\Controllers\ValueBackBonusController;
use App\Http\Controllers\WithdrawalController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ActivationPaymentController;

Route::get('/', function () {
    return view('welcome');
});

/*
| Signed-in users (any role). `active` signs out deactivated accounts.
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->middleware('verified')->name('dashboard');

    Route::middleware('role:user,root')->group(function () {
        // Open while the ID is still pending activation.
        Route::post('/circles/join', CircleJoinController::class)->middleware('throttle:10,1')->name('circles.join');
        Route::get('/wallet', DemoWalletController::class)->name('wallet.index');
        Route::get('/referrals', [ReferralController::class, 'index'])->name('referrals.index');
        Route::get('/circle-eligibility', CircleEligibilityController::class)->name('circle-eligibility.index');
        // The circles page is open before activation: Circle 1 shows the "Active" button that leads to the payment page.
        Route::view('/circles', 'circles.index')->name('circles.index');
        Route::get('/payment', [ActivationPaymentController::class, 'create'])->name('payments.create');
        Route::post('/payment', [ActivationPaymentController::class, 'store'])->middleware('throttle:10,1')->name('payments.store');
        // After activation: the member's own circles, tables and funds (read only). Admins use /admin/circles.
        Route::middleware('activated')->group(function () {
            Route::get('/circles/activity', [CircleActivityController::class, 'index'])->name('activity.index');
            Route::get('/circles/{level}', [CircleController::class, 'show'])->whereNumber('level')->name('circles.show');
            Route::get('/magic-tables', [MagicTableController::class, 'index'])->name('magic-tables.index');
            Route::get('/magic-tables/activity', [MagicTableController::class, 'activity'])->name('magic-tables.activity');
            Route::get('/recycles', [MemberFundController::class, 'recycles'])->name('recycles.index');
            Route::get('/funds', [MemberFundController::class, 'flow'])->name('funds.index');
            Route::get('/funds/club', [MemberFundController::class, 'club'])->name('funds.club');
            Route::get('/placements', [MemberFundController::class, 'placements'])->name('placements.index');
            Route::get('/upgrades', [MemberFundController::class, 'upgrades'])->name('upgrades.index');
            Route::get('/referral-incentive', ReferralIncentiveController::class)->name('referral-incentive.index');
            Route::get('/value-back', ValueBackBonusController::class)->name('value-back.index');
            Route::get('/royalty', RoyaltyController::class)->name('royalty.index');
            Route::get('/salary', SalaryController::class)->name('salary.index');
            Route::get('/activation-fund', [ActivationFundController::class, 'index'])->name('activation-fund.index');
            Route::get('/activation-fund/lookup', [ActivationFundController::class, 'lookup'])->middleware('throttle:30,1')->name('activation-fund.lookup');
            Route::post('/activation-fund', [ActivationFundController::class, 'store'])->middleware('throttle:10,1')->name('activation-fund.store');
            // Demo fund from the admin into the member's Activation Fund (client 2026-12-14)
            Route::get('/fund-request', [FundRequestController::class, 'index'])->name('fund-requests.index');
            Route::post('/fund-request', [FundRequestController::class, 'store'])->middleware('throttle:10,1')->name('fund-requests.store');
            Route::get('/withdraw', [WithdrawalController::class, 'index'])->name('withdrawals.index');
            Route::post('/withdraw', [WithdrawalController::class, 'store'])->middleware('throttle:10,1')->name('withdrawals.store');
        });
    });

    Route::view('/guide', 'guide')->name('guide');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
| Super Admin area.
*/
Route::middleware(['auth', 'active', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

        // Members are read only for the admin (client 2026-12-06): no activate/deactivate, delete or demo credits.
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');

        // Module 2 Part 1 – circle simulation (Livewire).
        Route::view('/circles', 'admin.circles.index')->name('circles.index');
        Route::get('/circle-eligibility', [CircleIncomeController::class, 'eligibility'])->name('circle-eligibility');
        Route::get('/activation-fund', [CircleIncomeController::class, 'activationFund'])->name('activation-fund');
        Route::get('/magic-tables', [MagicTableController::class, 'adminIndex'])->name('magic-tables.index');
        // Manual USDT payments: the admin checks the transaction, then approves (activates the ID) or rejects.
        Route::controller(AdminPaymentController::class)->prefix('payments')->name('payments.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/{payment}/approve', 'approve')->whereNumber('payment')->middleware('throttle:30,1')->name('approve');
            Route::post('/{payment}/reject', 'reject')->whereNumber('payment')->middleware('throttle:30,1')->name('reject');
        });
        // Demo funds to a member's Activation Fund: the admin gives one directly, or approves / rejects a member's request.
        Route::controller(AdminFundTransferController::class)->prefix('fund-transfers')->name('fund-transfers.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'give')->middleware('throttle:30,1')->name('give');
            Route::post('/{fund}/approve', 'approve')->whereNumber('fund')->middleware('throttle:30,1')->name('approve');
            Route::post('/{fund}/reject', 'reject')->whereNumber('fund')->middleware('throttle:30,1')->name('reject');
        });
        Route::get('/company', CompanyAccountController::class)->name('company');
        Route::post('/company/share', [CompanyAccountController::class, 'moveShare'])->middleware('throttle:10,1')->name('company.share');
        Route::get('/funds', [AdminFundController::class, 'ledger'])->name('funds.index');
        Route::get('/funds/club', [AdminFundController::class, 'club'])->name('funds.club');
        Route::post('/funds/club/distribute', [AdminFundController::class, 'distribute'])->middleware('throttle:10,1')->name('funds.club.distribute');
        Route::get('/funds/export', [AdminFundController::class, 'export'])->middleware('throttle:20,1')->name('funds.export');
        Route::get('/users/{user}/recycles', [MemberFundController::class, 'recycles'])->whereNumber('user')->name('users.recycles');
        Route::get('/users/{user}/funds', [MemberFundController::class, 'flow'])->whereNumber('user')->name('users.funds');
        Route::get('/users/{user}/club-fund', [MemberFundController::class, 'club'])->whereNumber('user')->name('users.club');
        Route::get('/users/{user}/placements', [MemberFundController::class, 'placements'])->whereNumber('user')->name('users.placements');
        Route::get('/users/{user}/upgrades', [MemberFundController::class, 'upgrades'])->whereNumber('user')->name('users.upgrades');
        Route::get('/users/{user}/dashboard', [DashboardController::class, 'show'])->whereNumber('user')->name('users.dashboard');
        Route::controller(AdminReferralIncentiveController::class)->prefix('referral-incentive')->name('referral-incentive.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
            Route::get('/report', 'report')->name('report');
            Route::get('/settings', 'edit')->name('settings');
            Route::patch('/settings', 'update');
            Route::get('/{run}', 'show')->whereNumber('run')->name('show');
        });
        Route::controller(AdminValueBackBonusController::class)->prefix('value-back')->name('value-back.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
            Route::get('/{run}', 'show')->whereNumber('run')->name('show');
        });
        foreach (['royalty' => AdminRoyaltyController::class, 'salary' => AdminSalaryController::class] as $income => $controller) {
            Route::controller($controller)->prefix($income)->name("{$income}.")->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
                Route::get('/{run}', 'show')->whereNumber('run')->name('show');
            });
        }
        Route::get('/reports', [CircleReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/placements', [CircleReportController::class, 'placements'])->name('reports.placements');
        Route::get('/reports/placements/{event}', [CircleReportController::class, 'placement'])->whereNumber('event')->name('reports.placement');
        Route::get('/reports/upgrades', [CircleReportController::class, 'upgrades'])->name('reports.upgrades');
        Route::get('/circles/activity', [CircleActivityController::class, 'adminIndex'])->name('activity.index');
        Route::get('/circles/{user}/{level}', [CircleController::class, 'adminShow'])->whereNumber(['user', 'level'])->name('circles.show');
        Route::get('/referrals/{user?}', [ReferralController::class, 'adminIndex'])->whereNumber('user')->name('referrals.index');
    });

require __DIR__.'/auth.php';