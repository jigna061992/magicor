<?php

namespace App\Services\Wallet;

use App\Enums\DemoAccountType;
use App\Enums\LedgerCategory;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\FundRequest;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Demo funds from the admin to a member's own Activation Fund (client 2026-12-14). The member can then activate their own or
 * any other ID with it (MemberJoinService::activateFor). Two ways in: the member asks and the admin approves (or changes the
 * amount, or rejects), or the admin gives a fund directly. The amount comes from the admin and is as high as the admin wants.
 * The credits are created like the starting credits (account "Issuer"), so the platform totals stay balanced.
 * SIMULATION ONLY: nothing real is sent.
 */
class FundTransferService
{
    public const PER_PAGE = 15;

    public function __construct(private readonly DemoWalletService $wallets)
    {
    }

    /**
     * The member an admin means: a number is a member ID, anything else is a username or an email address.
     * Only activated, active members can receive a fund, because only they can spend an Activation Fund.
     */
    public function findRecipient(string $term): ?User
    {
        $term = strtolower(trim($term));
        $query = User::query()->listed()->whereIn('role', UserRole::sponsorValues())->where('is_active', true);

        $member = ctype_digit($term)
            ? $query->find((int) $term)
            : $query->where(fn ($q) => $q->where('username', $term)->orWhere('email', $term))->first();

        return $member && $member->isActivated() ? $member : null;
    }

    /**
     * A member asks for a fund. One open request at a time.
     *
     * @throws DomainException
     */
    public function request(User $member, string $amount, ?string $note): FundRequest
    {
        if ($member->isSuperAdmin() || ! $member->isActivated()) {
            throw new DomainException(__('Only an activated member can ask for a fund.'));
        }

        return DB::transaction(function () use ($member, $amount, $note) {
            // Two quick clicks: the second one waits here and then sees the first request.
            User::query()->whereKey($member->id)->lockForUpdate()->firstOrFail();

            if (FundRequest::where('user_id', $member->id)->where('status', PaymentStatus::Pending)->exists()) {
                throw new DomainException(__('You already have a fund request waiting for the admin.'));
            }

            return FundRequest::create([
                'user_id' => $member->id, 'source' => FundRequest::SOURCE_REQUEST, 'requested_amount' => $amount, 'amount' => $amount,
                'note' => $note, 'status' => PaymentStatus::Pending,
            ]);
        });
    }

    /**
     * The admin gives a fund without a request.
     *
     * @throws DomainException
     */
    public function give(User $admin, User $recipient, string $amount, ?string $note): FundRequest
    {
        $this->assertAdmin($admin);

        $fund = DB::transaction(function () use ($admin, $recipient, $amount, $note) {
            $fund = FundRequest::create([
                'user_id' => $recipient->id, 'source' => FundRequest::SOURCE_ADMIN, 'amount' => $amount, 'note' => $note,
                'status' => PaymentStatus::Approved, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
            ]);
            $this->credit($fund, $admin);

            return $fund;
        });

        Log::info('Fund given', ['fund_id' => $fund->id, 'user_id' => $fund->user_id, 'amount' => $amount, 'admin_id' => $admin->id]);

        return $fund;
    }

    /**
     * Approve a member's request, with the requested amount or another one.
     *
     * @throws DomainException when the request was already reviewed
     */
    public function approve(FundRequest $fund, User $admin, string $amount): FundRequest
    {
        $this->assertAdmin($admin);

        $approved = DB::transaction(function () use ($fund, $admin, $amount) {
            // Two admins clicking at once: the second one waits here, then sees it is no longer pending.
            $fund = FundRequest::query()->lockForUpdate()->findOrFail($fund->id);
            $this->assertPending($fund);

            $fund->forceFill(['amount' => $amount, 'status' => PaymentStatus::Approved, 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'rejection_reason' => null])->save();
            $this->credit($fund, $admin);

            return $fund;
        });

        Log::info('Fund request approved', ['fund_id' => $approved->id, 'user_id' => $approved->user_id, 'amount' => $amount, 'admin_id' => $admin->id]);

        return $approved;
    }

    /**
     * @throws DomainException when the request was already reviewed
     */
    public function reject(FundRequest $fund, User $admin, string $reason): FundRequest
    {
        $this->assertAdmin($admin);

        $rejected = DB::transaction(function () use ($fund, $admin, $reason) {
            $fund = FundRequest::query()->lockForUpdate()->findOrFail($fund->id);
            $this->assertPending($fund);

            $fund->forceFill(['status' => PaymentStatus::Rejected, 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'rejection_reason' => $reason])->save();

            return $fund;
        });

        Log::info('Fund request rejected', ['fund_id' => $rejected->id, 'user_id' => $rejected->user_id, 'admin_id' => $admin->id]);

        return $rejected;
    }

    /**
     * @param  array{search?: ?string, status?: ?string}  $filters
     * @return LengthAwarePaginator<int, FundRequest>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return FundRequest::query()->with(['user:id,name,username,email', 'reviewer:id,name'])
            ->when($filters['status'] ?? null, fn ($q, string $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, function ($q, string $search) {
                $search = trim($search);
                $reference = preg_match('/^FND-0*(\d+)$/i', $search, $m) ? (int) $m[1] : null;

                $q->where(function ($q) use ($search, $reference) {
                    $q->whereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                    if ($reference) {
                        $q->orWhere('id', $reference);
                    }
                });
            })
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('id')
            ->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * @return array{pending: int, approved: int, rejected: int, given_amount: float}
     */
    public function counts(): array
    {
        $by = FundRequest::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'pending' => (int) ($by[PaymentStatus::Pending->value] ?? 0),
            'approved' => (int) ($by[PaymentStatus::Approved->value] ?? 0),
            'rejected' => (int) ($by[PaymentStatus::Rejected->value] ?? 0),
            'given_amount' => (float) FundRequest::where('status', PaymentStatus::Approved)->sum('amount'),
        ];
    }

    /** The demo credits arrive in the member's Activation Fund, once per row (the key). */
    private function credit(FundRequest $fund, User $admin): void
    {
        $member = User::query()->findOrFail($fund->user_id);

        $this->wallets->transfer("adminfund:{$fund->id}", $this->wallets->system(DemoAccountType::Issuer), $this->wallets->activationWallet($member),
            LedgerCategory::AdminFund, number_format((float) $fund->amount, 2, '.', ''), null, null, $member,
            "{$fund->reference()}: demo fund from the admin {$admin->name} to the Activation Fund of {$member->name}");
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->isSuperAdmin()) {
            throw new DomainException(__('Only the admin can give a fund.'));
        }
    }

    private function assertPending(FundRequest $fund): void
    {
        if ($fund->status !== PaymentStatus::Pending) {
            throw new DomainException(__(':ref was already :status.', ['ref' => $fund->reference(), 'status' => strtolower($fund->status->value)]));
        }
    }
}
