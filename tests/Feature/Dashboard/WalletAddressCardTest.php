<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Database\Seeders\CircleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Client 2026-12-07: the member sees their own wallet address after the Referral Link. */
class WalletAddressCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);
    }

    public function test_the_member_sees_the_own_wallet_address(): void
    {
        $address = '0x'.str_repeat('ab12', 10);
        $member = User::factory()->create(['wallet_address' => $address, 'sponsor_id' => User::factory()->create()->id]);
        $other = User::factory()->create(['wallet_address' => '0x'.str_repeat('cd34', 10), 'sponsor_id' => User::factory()->create()->id]);

        $this->actingAs($member)->get('/dashboard')->assertOk()
            ->assertSeeInOrder(['Referral', 'My Wallet Address', $address, 'My Wallet'])
            ->assertDontSee($other->wallet_address)
            ->assertSee('No real USDT is sent to this address');
        $this->assertSame($address, $member->fresh()->wallet_address);
    }

    public function test_a_member_without_an_address_keeps_none(): void
    {
        $member = User::factory()->create(['wallet_address' => null]);

        $this->actingAs($member)->get('/dashboard')->assertOk()->assertSee('No wallet address saved for this account.');
        $this->assertNull($member->fresh()->wallet_address);
    }

    public function test_the_admin_sees_it_on_the_member_page(): void
    {
        $address = '0x'.str_repeat('ef56', 10);
        $member = User::factory()->create(['wallet_address' => $address, 'sponsor_id' => User::factory()->create()->id]);

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('admin.users.dashboard', $member))->assertOk()->assertSee($address);
    }
}
