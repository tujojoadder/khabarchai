<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UpdateRestaurantPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        \Illuminate\Support\Facades\Validator::make($this->all(), array_fill_keys(['payout_account_number', 'payout_account_holder_name', 'payout_bank_name', 'payout_branch_name', 'payout_routing_number'], ['nullable', 'string']))->validate();

        $clean = fn ($key) => $this->filled($key) ? strip_tags($this->input($key)) : null;

        $this->merge([
            'payout_account_number' => $clean('payout_account_number'),
            'payout_account_holder_name' => $clean('payout_account_holder_name'),
            'payout_bank_name' => $clean('payout_bank_name'),
            'payout_branch_name' => $clean('payout_branch_name'),
            'payout_routing_number' => $clean('payout_routing_number'),
        ]);
    }

    public function rules(): array
    {
        $isBank = $this->isBankMethodSelected();

        return [
            // টাকার account বদলাতে বর্তমান password লাগবে
            'current_password' => ['required', 'string', 'current_password:restaurant'],

            'payout_method_id' => [
                'required',
                'integer',
                Rule::exists('restaurant_payout_methods', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],

            'payout_account_number' => ['required', 'string', 'max:255'],
            'payout_account_holder_name' => ['required', 'string', 'max:255'],

            // Bank হলে required, wallet হলে একেবারেই নিষিদ্ধ
            'payout_bank_name' => [Rule::requiredIf($isBank), Rule::prohibitedIf(! $isBank), 'nullable', 'string', 'max:255'],
            'payout_branch_name' => [Rule::prohibitedIf(! $isBank), 'nullable', 'string', 'max:255'],
            'payout_routing_number' => [Rule::prohibitedIf(! $isBank), 'nullable', 'string', 'max:255'],
        ];
    }

    public function isBankMethodSelected(): bool
    {
        $methodId = $this->input('payout_method_id');

        if (! is_scalar($methodId) || ! ctype_digit((string) $methodId)) {
            return false;
        }

        return (bool) DB::table('restaurant_payout_methods')
            ->where('id', $methodId)
            ->value('is_bank');
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'নিরাপত্তার জন্য বর্তমান Password দিন।',
            'current_password.current_password' => 'বর্তমান Password সঠিক নয়।',
            'payout_method_id.required' => 'Payout Method নির্বাচন করা আবশ্যক।',
            'payout_method_id.exists' => 'সঠিক Payout Method নির্বাচন করুন।',
            'payout_account_number.required' => 'Account Number দিতে হবে।',
            'payout_account_holder_name.required' => 'Account Holder Name দিতে হবে।',
            'payout_bank_name.required' => 'Bank Method এর ক্ষেত্রে Bank Name দিতে হবে।',
        ];
    }
}
