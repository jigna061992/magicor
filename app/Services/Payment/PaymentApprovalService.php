<?php

namespace App\Services\Payment;

use App\Enums\PaymentStatus;
use App\Models\Circle;
use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\Referral\MemberJoinService;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Admin side of the manual USDT payment: list the member's submitted payments, then approve (the ID is activated in
 * Circle 1) or reject (with a reason the member can read).
 */
class PaymentApprovalService
{
    public const PER_PAGE = 15;

    public function __construct(private readonly MemberJoinService $joins)
    {
    }

    /**
     * @param  array{search?: ?string, status?: ?string}  $filters
     * @return LengthAwarePaginator<int, PaymentRequest>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return PaymentRequest::query()
            ->with(['user:id,name,email,sponsor_id', 'user.sponsor:id,name', 'reviewer:id,name'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $search = trim($search);
                $reference = preg_match('/^PAY-0*(\d+)$/i', $search, $m) ? (int) $m[1] : null;

                $query->where(function ($query) use ($search, $reference) {
                    $query->where('tx_hash', 'like', '%'.strtolower($search).'%')
                        ->orWhere('sender_wallet', 'like', '%'.strtolower($search).'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));

                    if ($reference) {
                        $query->orWhere('id', $reference);
                    }
                });
            })
            // Pending first, then newest.
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * @return array{pending: int, approved: int, rejected: int, approved_amount: float}
     */
    public function counts(): array
    {
        $rows = PaymentRequest::query()
            ->selectRaw('status, count(*) as total, sum(amount) as amount')
            ->groupBy('status')->get()->keyBy(fn ($row) => $row->status->value);

        return [
            'pending' => (int) ($rows['pending']->total ?? 0),
            'approved' => (int) ($rows['approved']->total ?? 0),
            'rejected' => (int) ($rows['rejected']->total ?? 0),
            'approved_amount' => (float) ($rows['approved']->amount ?? 0),
        ];
    }

    public function pendingCount(): int
    {
        return PaymentRequest::where('status', PaymentStatus::Pending)->count();
    }

    /**
     * Approve: the member's ID is activated in Circle 1 exactly like a normal join, but nothing is taken from a demo
     * wallet, because the member paid in USDT outside the app. Payment status and activation succeed or fail together.
     *
     * @throws DomainException when the payment was already reviewed or the member can no longer be activated
     */
    public function approve(PaymentRequest $payment, User $admin): PaymentRequest
    {
        $approved = DB::transaction(function () use ($payment, $admin) {
            // Same queue as every join, and it must be the first query (see MemberJoinService::join()).
            Circle::where('level', Circle::FIRST_LEVEL)->lockForUpdate()->firstOrFail();

            // Two admins clicking at once: the second one waits here, then sees it is no longer pending.
            $payment = PaymentRequest::query()->lockForUpdate()->findOrFail($payment->id);
            $this->assertPending($payment);

            $member = User::query()->findOrFail($payment->user_id);

            if ($obstacle = $this->joins->joinObstacle($member, checkBalance: false)) {
                throw new DomainException($obstacle.' '.__('Reject this payment with a reason, or refund the member.'));
            }

            $this->joins->join($member, $member->sponsor);

            $payment->forceFill([
                'status' => PaymentStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ])->save();

            return $payment;
        });

        Log::info('Payment approved', ['payment_id' => $approved->id, 'user_id' => $approved->user_id, 'admin_id' => $admin->id]);

        return $approved;
    }

    /**
     * @throws DomainException when the payment was already reviewed
     */
    public function reject(PaymentRequest $payment, User $admin, string $reason): PaymentRequest
    {
        $rejected = DB::transaction(function () use ($payment, $admin, $reason) {
            $payment = PaymentRequest::query()->lockForUpdate()->findOrFail($payment->id);
            $this->assertPending($payment);

            $payment->forceFill([
                'status' => PaymentStatus::Rejected,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            return $payment;
        });

        Log::info('Payment rejected', ['payment_id' => $rejected->id, 'user_id' => $rejected->user_id, 'admin_id' => $admin->id]);

        return $rejected;
    }

    private function assertPending(PaymentRequest $payment): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw new DomainException(__(':ref was already :status.', ['ref' => $payment->reference(), 'status' => strtolower($payment->status->value)]));
        }
    }
}
