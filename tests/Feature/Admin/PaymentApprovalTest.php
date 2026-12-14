<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivationStatus;
use App\Enums\PaymentStatus;
use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\Payment\PaymentApprovalService;
use App\Services\Referral\MemberJoinService;
use Database\Seeders\CircleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin review of manual USDT payments: approve activates the ID, reject needs a reason, nothing is reviewed twice.
 */
class PaymentApprovalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CircleSeeder::class);

        $this->admin = User::factory()->superAdmin()->create();
        $this->root = User::factory()->create(['name' => 'Root Member']);
        app(MemberJoinService::class)->join($this->root, null);
    }

    private function payment(?User $member = null, array $attributes = []): PaymentRequest
    {
        $member ??= tap(User::factory()->create(['name' => 'Payer One']), fn (User $user) => $user->forceFill(['sponsor_id' => $this->root->id])->save());

        return PaymentRequest::create($attributes + [
            'user_id' => $member->id,
            'circle_level' => 1,
            'amount' => 5,
            'tx_hash' => '0x'.str_repeat('a', 64),
            'status' => PaymentStatus::Pending,
        ]);
    }

    public function test_only_the_super_admin_can_open_the_page_and_review(): void
    {
        $payment = $this->payment();
        $member = $payment->user;

        $this->get('/admin/payments')->assertRedirect('/admin/login');
        $this->actingAs($member)->get('/admin/payments')->assertForbidden();
        $this->post("/admin/payments/{$payment->id}/approve")->assertForbidden();
        $this->post("/admin/payments/{$payment->id}/reject", ['rejection_reason' => 'No'])->assertForbidden();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_pending_payments_show_first_and_can_be_searched(): void
    {
        $payment = $this->payment();
        $other = User::factory()->create(['name' => 'Done Person']);
        $other->forceFill(['sponsor_id' => $this->root->id])->save();
        $this->payment($other, ['tx_hash' => '0x'.str_repeat('b', 64), 'status' => PaymentStatus::Approved]);

        $this->actingAs($this->admin)->get('/admin/payments')
            ->assertOk()->assertSee('Payer One')->assertDontSee('Done Person');

        $this->get('/admin/payments?status=approved')->assertOk()->assertSee('Done Person')->assertDontSee('Payer One');
        $this->get('/admin/payments?status=')->assertOk()->assertSee('Payer One')->assertSee('Done Person');
        $this->get('/admin/payments?status=&search='.$payment->reference())->assertOk()->assertSee('Payer One')->assertDontSee('Done Person');
        $this->get('/admin/payments?status=&search='.str_repeat('b', 10))->assertOk()->assertSee('Done Person')->assertDontSee('Payer One');
        $this->get('/admin/payments?status=paid')->assertSessionHasErrors('status');
    }

    public function test_approve_activates_the_member_and_marks_the_payment(): void
    {
        $payment = $this->payment();
        $member = $payment->user;

        $this->actingAs($this->admin)->post("/admin/payments/{$payment->id}/approve")
            ->assertRedirect()->assertSessionHas('success');

        $payment->refresh();
        $member->refresh();

        $this->assertSame(PaymentStatus::Approved, $payment->status);
        $this->assertSame($this->admin->id, $payment->reviewed_by);
        $this->assertNotNull($payment->reviewed_at);
        $this->assertTrue($member->isActivated());
        $this->assertSame(ActivationStatus::Active, $member->activation_status);
        $this->assertNotNull($member->join_sequence);
        $this->assertTrue($member->circleMemberships()->exists());
    }

    public function test_a_payment_cannot_be_approved_twice(): void
    {
        $payment = $this->payment();

        $this->actingAs($this->admin)->post("/admin/payments/{$payment->id}/approve")->assertSessionHas('success');
        $this->post("/admin/payments/{$payment->id}/approve")->assertSessionHas('error');

        $this->assertSame(1, $payment->user->circleMemberships()->count());
    }

    public function test_approve_fails_and_changes_nothing_when_the_sponsor_has_not_joined(): void
    {
        $sponsor = User::factory()->create(['name' => 'Late Sponsor']);
        $member = User::factory()->create();
        $member->forceFill(['sponsor_id' => $sponsor->id])->save();
        $payment = $this->payment($member);

        $this->actingAs($this->admin)->post("/admin/payments/{$payment->id}/approve")->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertFalse($member->fresh()->isActivated());
    }

    public function test_approve_fails_when_the_member_was_activated_in_the_meantime(): void
    {
        $payment = $this->payment();
        app(MemberJoinService::class)->join($payment->user, $this->root);

        $this->actingAs($this->admin)->post("/admin/payments/{$payment->id}/approve")->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_reject_needs_a_reason_and_leaves_the_member_inactive(): void
    {
        $payment = $this->payment();

        $this->actingAs($this->admin)->post("/admin/payments/{$payment->id}/reject", ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);

        $this->post("/admin/payments/{$payment->id}/reject", ['rejection_reason' => 'Wrong amount received'])
            ->assertRedirect()->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(PaymentStatus::Rejected, $payment->status);
        $this->assertSame('Wrong amount received', $payment->rejection_reason);
        $this->assertSame($this->admin->id, $payment->reviewed_by);
        $this->assertFalse($payment->user->fresh()->isActivated());

        // A reviewed payment cannot be rejected or approved again
        $this->post("/admin/payments/{$payment->id}/reject", ['rejection_reason' => 'Again'])->assertSessionHas('error');
        $this->post("/admin/payments/{$payment->id}/approve")->assertSessionHas('error');
        $this->assertSame('Wrong amount received', $payment->fresh()->rejection_reason);
    }

    public function test_a_rejected_member_can_submit_again_and_sees_the_reason(): void
    {
        $payment = $this->payment();
        app(PaymentApprovalService::class)->reject($payment, $this->admin, 'Wrong network');

        config(['magicor.payment.wallet_address' => '0x'.str_repeat('c', 40)]);

        $this->actingAs($payment->user)->get('/payment')->assertOk()->assertSee('Wrong network');
        $this->post('/payment', ['tx_hash' => '0x'.str_repeat('d', 64)])->assertSessionHas('success');

        $this->assertSame(2, PaymentRequest::where('user_id', $payment->user_id)->count());
    }

    public function test_sidebar_shows_the_number_of_payments_waiting(): void
    {
        $this->payment();

        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertSee('1 waiting for approval');
    }
}
