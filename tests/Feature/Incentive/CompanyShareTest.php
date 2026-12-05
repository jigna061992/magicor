<?php

namespace Tests\Feature\Incentive;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Models\CompanyShareRun;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Incentive\ClubFundService;
use App\Services\Incentive\CompanyShareService;
use App\Services\Wallet\CompanyAccountService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\CircleSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CompanyShareTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
        Carbon::setTestNow('2026-12-04 06:00:00');
        $this->admin = User::factory()->superAdmin()->create();
    }

    private function fund(string $amount, string $at): void
    {
        $wallets = app(DemoWalletService::class);
        $wallets->transfer('test:'.uniqid('', true), $wallets->system(DemoAccountType::Issuer), $wallets->system(DemoAccountType::ClubFund),
            LedgerCategory::ClubFund, $amount, null, null, $this->admin, 'test', Carbon::parse($at));
    }

    public function test_five_percent_of_every_amount_is_moved_once(): void
    {
        $this->fund('30.00', '2026-12-02 10:00:00');
        $this->fund('100.00', '2026-12-03 18:30:00');   // 4 December in India
        $this->artisan('company-share:move')->expectsOutputToContain('1.50 of 30.00')->assertSuccessful();
        $this->artisan('company-share:move')->expectsOutputToContain('already been distributed')->assertFailed();
        $this->assertSame(1.5, app(CompanyAccountService::class)->balance());

        Carbon::setTestNow('2026-12-05 06:00:00');
        $this->assertSame('5.00', app(CompanyShareService::class)->distribute()->paid_total);
        Carbon::setTestNow('2026-12-06 06:00:00');
        $this->assertSame('0.00', app(CompanyShareService::class)->distribute()->paid_total);
        $this->assertSame([6.5, 2, 3], [app(CompanyAccountService::class)->balance(), DemoLedgerEntry::where('category', 'company_share')->count(), CompanyShareRun::count()]);

        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);
        $this->assertSame(['6.50', '0.00'], [app(ClubFundService::class)->overview()['rows']['company']['paid'], app(ClubFundService::class)->overview()['rows']['company']['kept']]);
    }

    public function test_admin_can_move_it_by_hand_and_sees_it_in_every_ledger(): void
    {
        $this->fund('30.00', '2026-12-02 10:00:00');
        $this->actingAs($this->admin)->post('/admin/company/share')->assertRedirect()->assertSessionHas('success');
        $this->post('/admin/company/share')->assertSessionHas('error');

        foreach (['/admin/company', '/admin/funds', '/admin/funds/club'] as $page) {
            $this->get($page)->assertOk()->assertSee('1.50');
        }
        $this->assertStringContainsString('Company share', $this->get('/admin/funds/export')->streamedContent());
        $this->actingAs(User::factory()->create())->post('/admin/company/share')->assertForbidden();
    }

    public function test_it_is_scheduled_every_night_in_india(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'company-share:move'));
        $this->assertSame(['25 0 * * *', 'Asia/Kolkata', true], [$event->expression, $event->timezone, $event->withoutOverlapping]);
    }
}
