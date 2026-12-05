<?php

namespace App\Http\Requests\Admin;

use App\Models\DirectReferralIncentiveSetting as Setting;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReferralIncentiveSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
    }

    protected function prepareForValidation(): void
    {
        // An unticked box is not sent.
        $this->merge(['is_enabled' => $this->boolean('is_enabled'), 'carry_forward_unpaid' => $this->boolean('carry_forward_unpaid')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = ['is_enabled' => ['boolean'], 'carry_forward_unpaid' => ['boolean'], 'incentive_percent' => ['required', 'decimal:0,2', 'between:0,100']];

        foreach (Setting::TIERS as $t) {
            $rules["tier{$t}_percent"] = ['required', 'decimal:0,2', 'between:0,100'];
            $rules["tier{$t}_required_directs"] = ['required', 'integer', 'between:1,100000'];
            $rules["tier{$t}_cap"] = ['required', 'decimal:0,2', 'between:0.01,1000000'];
        }

        $rules['tier2_required_directs'][] = 'gt:tier1_required_directs';
        $rules['tier3_required_directs'][] = 'gt:tier2_required_directs';

        return $rules;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $tiers = array_reduce(Setting::TIERS, fn (string $sum, int $t) => bcadd($sum, (string) $this->input("tier{$t}_percent"), 2), '0');
            $others = (string) (array_sum(config('magicor.club_fund_shares')) + config('magicor.company_account_percent'));

            if (bccomp($tiers, (string) $this->input('incentive_percent'), 2) !== 0) {
                $validator->errors()->add('incentive_percent', __('The three tier percentages add up to :sum%. They must equal the incentive percentage.', ['sum' => (float) $tiers]));
            } elseif (bccomp(bcadd($tiers, $others, 2), '100', 2) > 0) {
                $validator->errors()->add('incentive_percent', __('The other Club Fund shares take :others%, so at most :max% is left for this incentive.', ['others' => $others, 'max' => (float) bcsub('100', $others, 2)]));
            }
        }];
    }
}
