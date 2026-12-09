<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The member submits the transaction details of a USDT payment. The amount and circle are decided on the server.
 */
class SubmitPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->user()->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tx_hash' => strtolower(trim((string) $this->input('tx_hash'))),
            'sender_wallet' => ($wallet = strtolower(trim((string) $this->input('sender_wallet')))) !== '' ? $wallet : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tx_hash' => ['required', 'regex:/^0x[a-f0-9]{64}$/', 'unique:payment_requests,tx_hash'],
            'sender_wallet' => ['nullable', 'regex:/^0x[a-f0-9]{40}$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tx_hash.regex' => 'Enter a valid transaction hash: 0x followed by 64 letters or digits.',
            'tx_hash.unique' => 'This transaction hash was already submitted.',
            'sender_wallet.regex' => 'Enter a valid wallet address: 0x followed by 40 letters or digits.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['tx_hash' => 'transaction hash', 'sender_wallet' => 'sender wallet address'];
    }
}