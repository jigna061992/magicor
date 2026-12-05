<?php

namespace App\Enums;

enum DemoAccountType: string
{
    case Wallet = 'wallet';             // a member's demo credits
    case Hold = 'hold';                 // a member's amount held for the next circle
    case Company = 'company';           // the platform itself; not a member
    case ClubFund = 'club_fund';
    case ActivationFund = 'activation_fund'; // for activating new IDs; how it is spent is not confirmed (PBR-15)
    case MagicTable = 'magic_table';     // amounts on their way to a table seat; always back to zero
    case PendingRules = 'pending_rules'; // waits until the client confirms the rule; belongs to nobody
    case Circulation = 'circulation';   // amounts moving with an ID during a join; always back to zero
    case Issuer = 'issuer';             // where demo join amounts come from
    case HeldIncome = 'held_income';    // circle income of members without an activated direct; belongs to nobody yet
    case Withdrawn = 'withdrawn';       // what members withdrew in the demo; nothing real leaves the platform
    case ActivationWallet = 'activation_wallet'; // a member's own Activation Fund: pays for activating IDs (client 2026-12-05)

    public function label(): string
    {
        return match ($this) {
            self::Wallet => 'Demo wallet',
            self::Hold => 'Held for upgrade',
            self::Company => 'Company Account',
            self::ClubFund => 'Club Fund',
            self::ActivationFund => 'Activation Fund',
            self::MagicTable => 'Magic Table',
            self::PendingRules => 'Rule pending',
            self::Circulation => 'Circle',
            self::Issuer => 'Demo join',
            self::HeldIncome => 'Held circle income',
            self::ActivationWallet => 'Activation Fund',
            self::Withdrawn => 'Withdrawn (demo)',
        };
    }

    public function isPersonal(): bool
    {
        return in_array($this, [self::Wallet, self::Hold, self::ActivationWallet], true);
    }
}
