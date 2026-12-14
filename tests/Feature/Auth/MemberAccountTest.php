<?php

namespace Tests\Feature\Auth;

use App\Enums\ActivationStatus;
use App\Enums\LedgerCategory;
use App\Enums\UserRole;
use App\Models\DemoLedgerEntry;
use App\Models\User;
use App\Services\Referral\MemberJoinService;
use App\Services\Wallet\DemoWalletService;
use App\Services\Wallet\FundFlowService;
use Database\Seeders\RootUserSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Register with a referral code → log in with email → activate with 5 demo USDT → Circle 1.
 */
class MemberAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $root;

    protected function setUp(): void
    {
        parent::setUp();
        config(['magicor.root' => ['email' => 'root@example.test', 'password' => 'root-password', 'referral_code' => 'RAHUL123'], 'magicor.demo_start_credits' => 5]);
        $this->seed(RootUserSeeder::class);
        $this->root = User::where('role', UserRole::Root)->sole();
    }

    private function register(array $change = []): TestResponse
    {
        $email = $change['email'] ?? 'amit@example.test';

        // Username and wallet address follow the email, so every test member is distinct
        return $this->post('/register', $change + [
            'username' => strtolower(strtok($email, '@')), 'email' => $email, 'phone' => '98765 43210', 'password' => 'secret-123', 'password_confirmation' => 'secret-123',
            'wallet_address' => strtolower($email) === 'amit@example.test' ? '0x'.str_repeat('a1', 20) : '0x'.substr(sha1($email), 0, 40), 'referral_code' => 'RAHUL123',
        ]);
    }

    private function amit(array $change = []): User
    {
        $this->register($change)->assertRedirect('/dashboard');
        $member = User::latest('id')->firstOrFail();
        auth()->logout();

        return $member;
    }

    private function balance(User $member): float
    {
        return app(DemoWalletService::class)->summary($member)['balance'];
    }

    // ---- TEST 1 and 2: registration

    public function test_registration_creates_a_pending_member_with_sponsor_and_own_code(): void
    {
        $this->register(['email' => ' Amit@Example.TEST ', 'referral_code' => ' rahul123 '])->assertRedirect('/dashboard')->assertSessionHas('success');

        $amit = User::where('email', 'amit@example.test')->sole();
        $this->assertAuthenticatedAs($amit);
        $this->assertSame($this->root->id, $amit->sponsor_id);
        $this->assertMatchesRegularExpression('/\AMAG-[A-Z2-9]{6}\z/', $amit->referral_code);
        $this->assertSame([ActivationStatus::Pending, null, null], [$amit->activation_status, $amit->activated_at, $amit->join_sequence]);
        $this->assertTrue(Hash::check('secret-123', $amit->password));
        $this->assertNotSame('secret-123', $amit->getRawOriginal('password'));
        $this->assertSame(0, $amit->circleMemberships()->count());
        $this->assertSame(['amit', 'amit'], [$amit->username, $amit->name]);   // the username is also the name (client 2026-12-11)
        $this->assertMatchesRegularExpression('/^0x[a-f0-9]{40}$/', $amit->wallet_address);
        $this->assertSame('9876543210', $amit->phone);   // formatting spaces removed
    }

    /** Client 2026-12-11: phone number required; email and wallet address optional, the wallet can be added later in the profile. */
    public function test_registration_without_email_or_wallet_and_adding_the_wallet_in_the_profile(): void
    {
        $this->get('/register')->assertOk()->assertSee('Phone number')->assertSee('(optional)', false)->assertSee('optional, can be added later in your profile');
        $this->register(['username' => 'neha', 'email' => '', 'wallet_address' => '', 'phone' => '+91 98765-43210'])->assertRedirect('/dashboard');

        $neha = User::where('username', 'neha')->sole();
        $this->assertSame([null, null, '+919876543210'], [$neha->email, $neha->wallet_address, $neha->phone]);
        $this->get('/dashboard')->assertOk()->assertSee('Add it in your profile');

        // Log in with the username (no email needed)
        auth()->logout();
        $this->post('/login', ['login' => 'neha', 'password' => 'secret-123'])->assertRedirect();
        $this->assertAuthenticatedAs($neha);

        // The profile: phone changed, email still empty, wallet added once
        $address = '0x'.str_repeat('be', 20);
        $this->get('/profile')->assertOk()->assertSee('Connect MetaMask')->assertSee('Phone number');
        $this->patch('/profile', ['name' => 'Neha', 'email' => '', 'phone' => '9123456780', 'wallet_address' => $address])->assertSessionHasNoErrors()->assertRedirect('/profile');
        $this->assertSame(['Neha', null, '9123456780', $address], [$neha->fresh()->name, $neha->fresh()->email, $neha->fresh()->phone, $neha->fresh()->wallet_address]);
        $this->get('/dashboard')->assertOk()->assertSee($address);

        // Once saved, the wallet address cannot be changed; the phone cannot be removed; another ID may use the same address
        $this->get('/profile')->assertOk()->assertSee('A wallet address cannot be changed.')->assertDontSee('Connect MetaMask');
        $this->patch('/profile', ['name' => 'Neha', 'phone' => '9123456780', 'wallet_address' => '0x'.str_repeat('cd', 20)])->assertSessionHasErrors('wallet_address');
        $this->patch('/profile', ['name' => 'Neha', 'phone' => ''])->assertSessionHasErrors('phone');
        $this->assertSame($address, $neha->fresh()->wallet_address);

        auth()->logout();
        $other = $this->amit(['username' => 'ravi', 'email' => 'ravi@example.test', 'wallet_address' => '']);
        $this->actingAs($other)->patch('/profile', ['name' => 'Ravi', 'phone' => '9123456780', 'wallet_address' => $address])->assertSessionHasNoErrors();
        $this->assertSame($address, $other->fresh()->wallet_address);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function badInput(): array
    {
        return [
            'unknown code' => [['referral_code' => 'NOPE99'], 'referral_code'],
            'no code' => [['referral_code' => ''], 'referral_code'],
            'no username' => [['username' => ''], 'username'],
            'no phone' => [['phone' => ''], 'phone'],
            'bad phone' => [['phone' => '12345'], 'phone'],
            'letters in phone' => [['phone' => '98765abcde'], 'phone'],
            'bad wallet' => [['wallet_address' => '0x123'], 'wallet_address'],
            'bad email' => [['email' => 'not-an-email'], 'email'],
            'email in use' => [['email' => 'ROOT@example.test'], 'email'],
            'no password' => [['password' => '', 'password_confirmation' => ''], 'password'],
            'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'different confirmation' => [['password_confirmation' => 'secret-124'], 'password'],
        ];
    }

    #[DataProvider('badInput')]
    public function test_invalid_registration_is_rejected(array $change, string $field): void
    {
        $this->register($change)->assertSessionHasErrors($field);

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_code_of_an_inactive_member_or_the_admin_is_rejected(): void
    {
        $sponsor = User::factory()->inactive()->create();
        $sponsor->forceFill(['referral_code' => 'SLEEPING'])->save();
        $admin = User::factory()->superAdmin()->create();
        $admin->forceFill(['referral_code' => 'ADMINCODE'])->save();

        $this->register(['referral_code' => 'SLEEPING'])->assertSessionHasErrors(['referral_code' => 'Invalid Referral Code. Please enter a valid sponsor code.']);
        $this->register(['referral_code' => 'ADMINCODE'])->assertSessionHasErrors('referral_code');
    }

    public function test_extra_fields_cannot_set_role_sponsor_or_activation(): void
    {
        $amit = $this->amit(['role' => 'super_admin', 'sponsor_id' => 999, 'activation_status' => 'active', 'join_sequence' => 1]);

        $this->assertSame([UserRole::User, $this->root->id, ActivationStatus::Pending], [$amit->role, $amit->sponsor_id, $amit->activation_status]);
    }

    public function test_referral_link_fills_and_locks_a_valid_code_only(): void
    {
        $this->get('/register?ref=rahul123')->assertOk()->assertSee('value="RAHUL123"', false)->assertSee('Joining with a referral link');
        $this->get('/register?ref=WRONG')->assertOk()->assertSee('Invalid Referral Code');
        $this->get('/register?ref[]=x')->assertOk()->assertDontSee('Invalid Referral Code');
    }

    // ---- TEST 3, 4, 7 and 8: login

    public function test_login_with_email_and_password_needs_no_wallet(): void
    {
        $amit = $this->amit();

        // Login: username and password (client 2026-12-05). Register also asks for the MetaMask address. Neither page signs anything.
        $this->get('/login')->assertOk()->assertSee('Username')->assertDontSee('MetaMask')->assertSee('SIMULATION ONLY');
        $this->get('/register')->assertOk()->assertSee('Username')->assertDontSee('Full name')->assertSee('Connect MetaMask')->assertSee('SIMULATION ONLY');
        $this->post('/login', ['login' => 'AMIT', 'password' => 'secret-123', 'remember' => '1'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($amit);
        auth()->logout();
        $this->post('/login', ['login' => 'amit', 'password' => 'wrong-pass'])->assertSessionHasErrors('login');
        $this->assertGuest();
        // Older accounts without a username use their email
        $this->post('/login', ['login' => 'AMIT@example.test', 'password' => 'secret-123', 'remember' => '1'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($amit);
        $this->assertNotNull($amit->fresh()->remember_token);
        $this->get('/dashboard')->assertOk()->assertSee('ID Pending Activation')->assertSee('amit@example.test')->assertSee($amit->referral_code)->assertSee('MAGICOR Root');
        $this->get('/login')->assertRedirect('/dashboard');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_and_deactivated_account_are_rejected(): void
    {
        $amit = $this->amit();

        $this->post('/login', ['email' => $amit->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $amit->forceFill(['is_active' => false])->save();
        $this->post('/login', ['email' => $amit->email, 'password' => 'secret-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_old_account_without_a_password_cannot_be_opened(): void
    {
        $old = User::factory()->create();
        $old->forceFill(['password' => null])->save();

        $this->post('/login', ['email' => $old->email, 'password' => 'anything'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $old->email, 'password' => ''])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $amit = $this->amit();
        foreach (range(1, 5) as $i) {
            $this->post('/login', ['email' => $amit->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $amit->email, 'password' => 'secret-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/dashboard', '/circles', '/wallet', '/referrals', '/recycles', '/funds', '/magic-tables', '/profile'] as $page) {
            $this->get($page)->assertRedirect('/login');
        }
        $this->post('/circles/join')->assertRedirect('/login');
        $this->getJson('/auth/me')->assertUnauthorized();
    }

    // ---- TEST 5 and 6: activation

    public function test_activation_takes_5_demo_usdt_and_enters_circle_1_once(): void
    {
        $amit = $this->amit();
        $this->assertSame(5.0, $this->balance($amit));

        $this->actingAs($amit)->post('/circles/join')->assertRedirect('/circles/1')->assertSessionHas('success');

        $amit->refresh();
        $this->assertSame(ActivationStatus::Active, $amit->activation_status);
        $this->assertNotNull($amit->activated_at);
        $this->assertSame(0.0, $this->balance($amit));
        $this->assertSame(0.0, app(DemoWalletService::class)->summary($amit)['received'], 'Starting credits are not income');

        $board = $amit->circleMemberships()->with('circle')->sole();
        $this->assertSame([1, 0, 3], [$board->circle->level, $board->recycle_no, $board->positions()->count()]);

        $payment = DemoLedgerEntry::where('source_user_id', $amit->id)->where('category', LedgerCategory::JoinEntry)->sole();
        $this->assertSame([$amit->id, '5.00'], [$payment->fromAccount->user_id, $payment->amount]);

        // Again: rejected, nothing changes.
        $entries = DemoLedgerEntry::count();
        $this->post('/circles/join')->assertRedirect('/dashboard')->assertSessionHas('error', 'Your ID is already active.');
        $this->assertSame([$entries, 1], [DemoLedgerEntry::count(), $amit->circleMemberships()->count()]);
        $this->assertTrue(app(FundFlowService::class)->platformSummary()['balanced']);

        $this->get('/dashboard')->assertOk()->assertDontSee('ID Pending Activation')->assertSee('First board');
        $this->get('/wallet')->assertOk()->assertSee('ID activation')->assertSee('−5.00')->assertSee('Demo credits given');
        $this->get('/funds')->assertOk()->assertSee('Demo credits given');
    }

    public function test_activation_without_enough_demo_balance_is_refused_and_the_admin_cannot_give_credits(): void
    {
        config(['magicor.demo_start_credits' => 0]);
        $amit = $this->amit();
        $this->assertSame(0.0, $this->balance($amit));

        $this->actingAs($amit)->get('/dashboard')->assertOk()->assertDontSee('ACTIVATE ID');
        $this->post('/circles/join')->assertSessionHas('error');
        $this->assertFalse($amit->fresh()->isActivated());
        $this->assertSame(0, $amit->circleMemberships()->count());


        // Members are read only for the admin (client 2026-12-06): no demo credits from the admin
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get("/admin/users/{$amit->id}/dashboard")->assertOk()->assertDontSee('Give demo credits');
        $this->post("/admin/users/{$amit->id}/demo-credits")->assertNotFound();
        $this->assertSame(0.0, $this->balance($amit->fresh()));
    }

    public function test_the_service_checks_the_balance_again_under_the_lock(): void
    {
        config(['magicor.demo_start_credits' => 0]);
        $amit = $this->amit();

        $this->expectException(DomainException::class);
        app(MemberJoinService::class)->join($amit, $this->root, fromWallet: true);
    }

    public function test_pending_members_reach_only_the_open_pages(): void
    {
        $amit = $this->amit();
        $this->actingAs($amit);

        foreach (['/circles/1', '/circles/activity', '/magic-tables', '/recycles', '/funds', '/funds/club'] as $page) {
            $this->get($page)->assertRedirect('/dashboard')->assertSessionHas('error');
        }
        // /circles is open: Circle 1 shows the "Active" button that leads to the payment page
        foreach (['/dashboard', '/circles', '/wallet', '/referrals', '/profile'] as $page) {
            $this->get($page)->assertOk();
        }
        $this->post('/circles/join');
        $this->get('/circles')->assertOk();
    }

    // ---- TEST 9: referrals

    public function test_my_referrals_lists_direct_members_only_with_their_status(): void
    {
        $amit = $this->amit();
        $this->actingAs($amit)->post('/circles/join');
        auth()->logout();
        $this->amit(['email' => 'priya@example.test']);
        $this->amit(['email' => 'ivan@example.test', 'referral_code' => $amit->fresh()->referral_code]);

        $this->assertSame(['amit', 'priya'], $this->root->referrals()->orderBy('id')->pluck('name')->all());
        $this->actingAs($this->root)->get('/dashboard')->assertOk()->assertSee('Directs: 2')->assertDontSee('Direct referrals')->assertDontSee('Latest activity');
        $this->get('/referrals')->assertOk()
            ->assertSeeInOrder(['Direct referrals', 'priya@example.test', 'Pending Activation', 'amit@example.test', 'Active'])
            ->assertDontSee('ivan@example.test');
        $this->getJson('/auth/referrals')->assertJsonPath('total', 2)->assertJsonMissing(['email' => 'ivan@example.test'])->assertJsonMissingPath('data.0.password');
        $this->getJson('/auth/me')->assertJsonPath('activation_status', 'active')->assertJsonMissingPath('password');
    }

    // ---- Permanent links and old accounts

    public function test_sponsor_and_code_are_permanent(): void
    {
        $amit = $this->amit();
        $other = User::factory()->create();

        foreach (['sponsor_id' => $other->id, 'referral_code' => 'MAG-NEWONE'] as $field => $value) {
            try {
                $amit->fresh()->forceFill([$field => $value])->save();
                $this->fail("{$field} should be permanent");
            } catch (DomainException) {
                $this->assertSame($amit->$field, $amit->fresh()->$field);
            }
        }

        $this->actingAs($amit)->patch('/profile', ['name' => 'New Name', 'email' => 'new@example.test', 'phone' => '9876543210', 'sponsor_id' => null, 'role' => 'root', 'activation_status' => 'active'])->assertSessionHasNoErrors();
        $amit->refresh();
        $this->assertSame(['New Name', 'new@example.test', $this->root->id, UserRole::User, false], [$amit->name, $amit->email, $amit->sponsor_id, $amit->role, $amit->isActivated()]);
    }

    public function test_accounts_with_members_or_demo_history_cannot_be_deleted(): void
    {
        $amit = $this->amit();
        $this->actingAs($amit)->delete('/profile', ['password' => 'secret-123'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->actingAs($this->root)->delete('/profile', ['password' => 'root-password'])->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertSame(2, User::count());
    }

    public function test_admin_cannot_deactivate_the_root(): void
    {
        // Since 2026-12-06 the admin cannot change any member, the root included
        $this->actingAs(User::factory()->superAdmin()->create())->patch("/admin/users/{$this->root->id}/status")->assertNotFound();
        $this->assertTrue($this->root->fresh()->is_active);
    }

    public function test_former_wallet_members_get_an_email_login_once(): void
    {
        config(['magicor.seed.demo_user_password' => 'user@123']);
        $make = function (string $name): User {
            $old = User::factory()->make(['name' => $name, 'email' => null, 'password' => null]);
            $old->forceFill(['sponsor_id' => $this->root->id])->save();

            return $old;
        };
        [$ravi, $second] = [$make('Ravi Patel'), $make('Ravi Patel')];
        $rootPassword = $this->root->fresh()->password;

        $this->artisan('magicor:give-email-logins')->assertSuccessful();
        $this->assertSame('ravi.patel@demo.magicor.test', $ravi->fresh()->email);
        $this->assertSame("ravi.patel.{$second->id}@demo.magicor.test", $second->fresh()->email);
        $this->assertSame($rootPassword, $this->root->fresh()->password, 'Accounts with an email are never changed');

        $hash = $ravi->fresh()->password;
        $this->artisan('magicor:give-email-logins')->assertSuccessful();
        $this->assertSame($hash, $ravi->fresh()->password);

        $this->post('/login', ['email' => 'ravi.patel@demo.magicor.test', 'password' => 'user@123'])->assertRedirect('/dashboard');
    }
}