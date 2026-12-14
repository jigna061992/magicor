<?php

namespace App\Enums;

enum LedgerCategory: string
{
    case DemoCredit = 'demo_credit';
    case JoinEntry = 'join_entry';
    case ReturnedAmount = 'returned_amount';
    case CircleIncome = 'circle_income';
    case HeldForUpgrade = 'held_for_upgrade';
    case CircleUpgrade = 'circle_upgrade';
    case MagicTable = 'magic_table';
    case MagicTableIncome = 'magic_table_income';
    case ActivationFund = 'activation_fund';
    case ClubFund = 'club_fund';
    case CompanyAllocation = 'company_allocation';
    case RulePending = 'rule_pending';
    case WaitingPlaced = 'waiting_placed';
    case DirectReferralIncentive = 'direct_referral_incentive';
    case ValueBackBonus = 'value_back_bonus';
    case Royalty = 'royalty';
    case Salary = 'salary';
    case CompanyShare = 'company_share';
    // Circle income rules of 2026-12-05
    case CircleIncomeHeld = 'circle_income_held';        // no activated direct yet: the income waits
    case CircleClubShare = 'circle_club_share';          // half of a circle income goes to the Club Fund
    case CircleFifteenActivation = 'circle15_activation'; // Circle 15, Recycle 1, positions 1 and 2: half to the owner's Activation Fund
    // A demo withdrawal from the main wallet (client 2026-12-05)
    case IncomeCompanyFee = 'income_company_fee';        // 5% to the Company Account
    case IncomeActivationShare = 'income_activation_share'; // 10% to the member's own Activation Fund
    case WithdrawalClubShare = 'withdrawal_club_share';  // 50% of every withdrawn income goes to the Club Fund (client 2026-12-07)
    case Withdrawal = 'withdrawal';                      // 85% to the member: SIMULATION ONLY, nothing is sent
    case MagicTableRefund = 'magic_table_refund';        // a seat payment given back after a seat correction (client 2026-12-07); not income
    case AdminFund = 'admin_fund';                       // demo funds from the admin to a member's Activation Fund (client 2026-12-14); not income

    public function label(): string
    {
        return match ($this) {
            self::DemoCredit => 'Demo credits given',
            self::JoinEntry => 'ID activation',
            self::ReturnedAmount => 'Returned amount',
            self::CircleIncome => 'Circle income',
            self::HeldForUpgrade => 'Held for upgrade',
            self::CircleUpgrade => 'Circle upgrade',
            self::MagicTable => 'Magic Table',
            self::MagicTableIncome => 'Magic Table income',
            self::ActivationFund => 'Activation Fund',
            self::ClubFund => 'Club Fund',
            self::CompanyAllocation => 'Company allocation',
            self::RulePending => 'Rule pending',
            self::WaitingPlaced => 'Waiting ID placed',
            self::DirectReferralIncentive => 'Direct Referral Incentive',
            self::ValueBackBonus => 'Value Back Bonus',
            self::Royalty => 'Royalty',
            self::Salary => 'Salary',
            self::CompanyShare => 'Company share',
            self::CircleIncomeHeld => 'Circle income on hold',
            self::CircleClubShare => 'Circle income to Club Fund',
            self::CircleFifteenActivation => 'Circle 15 to Activation Fund',
            self::IncomeCompanyFee => 'Withdrawal: Company 5%',
            self::IncomeActivationShare => 'Withdrawal: Activation Fund 10%',
            self::WithdrawalClubShare => 'Withdrawal: Club Fund 50%',
            self::Withdrawal => 'Withdrawal (demo)',
            self::MagicTableRefund => 'Magic Table seat refund',
            self::AdminFund => 'Fund from admin (demo)',
        };
    }

    /** Colour of the badge, see components/fund-badge.blade.php. */
    public function tone(): string
    {
        return match ($this) {
            self::ReturnedAmount, self::CircleIncome, self::MagicTableIncome, self::DirectReferralIncentive, self::ValueBackBonus, self::Royalty, self::Salary => 'income',
            self::ClubFund, self::CircleClubShare, self::WithdrawalClubShare => 'club',
            self::HeldForUpgrade, self::CircleUpgrade => 'hold',
            self::MagicTable, self::ActivationFund, self::CircleFifteenActivation, self::IncomeActivationShare => 'table',
            self::RulePending, self::CircleIncomeHeld => 'pending',
            self::CompanyAllocation, self::CompanyShare, self::IncomeCompanyFee => 'company',
            self::DemoCredit, self::JoinEntry, self::WaitingPlaced, self::Withdrawal, self::MagicTableRefund, self::AdminFund => 'move',
        };
    }

    /**
     * Report §2: "Circle Income" is the income from circle positions.
     *
     * @return list<self>
     */
    public static function circleIncome(): array
    {
        return [self::ReturnedAmount, self::CircleIncome];
    }

    /**
     * Income that reaches a member's main wallet; only this can be withdrawn (client 2026-12-05). Given demo credits are not income.
     *
     * @return list<self>
     */
    /**
     * What reaches a wallet but is not income: given demo credits, and seat payments given back.
     *
     * @return list<self>
     */
    public static function notIncome(): array
    {
        return [self::DemoCredit, self::MagicTableRefund, self::AdminFund];
    }

    public static function walletIncome(): array
    {
        return [self::ReturnedAmount, self::CircleIncome, self::MagicTableIncome, self::DirectReferralIncentive, self::ValueBackBonus, self::Royalty, self::Salary];
    }
}
