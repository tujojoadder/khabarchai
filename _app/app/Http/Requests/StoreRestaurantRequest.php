<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreRestaurantRequest extends FormRequest
{
    /**
     * The 'auth:admin' route middleware already blocks non-admins,
     * so any logged-in admin hitting this route is allowed to submit it.
     */
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /**
     * Clean up the input BEFORE it's validated.
     * strip_tags() removes any <script>/<img onerror> etc a hacker
     * might try to stuff into a plain text field.
     */
    protected function prepareForValidation(): void
    {
        \Illuminate\Support\Facades\Validator::make($this->all(), array_fill_keys(['name', 'owner_name', 'address', 'email', 'phone', 'payout_account_holder_name', 'payout_account_number', 'payout_bank_name', 'payout_branch_name', 'payout_routing_number'], ['nullable', 'string']))->validate();

        $this->merge([
            'name' => strip_tags((string) $this->input('name')),
            'owner_name' => $this->filled('owner_name') ? strip_tags($this->input('owner_name')) : null,
            'address' => $this->filled('address') ? strip_tags($this->input('address')) : null,
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/\s+/', '', (string) $this->input('phone')),
            'payout_account_holder_name' => $this->filled('payout_account_holder_name') ? strip_tags($this->input('payout_account_holder_name')) : null,
            'payout_account_number' => $this->filled('payout_account_number') ? strip_tags($this->input('payout_account_number')) : null,
            'payout_bank_name' => $this->filled('payout_bank_name') ? strip_tags($this->input('payout_bank_name')) : null,
            'payout_branch_name' => $this->filled('payout_branch_name') ? strip_tags($this->input('payout_branch_name')) : null,
            'payout_routing_number' => $this->filled('payout_routing_number') ? strip_tags($this->input('payout_routing_number')) : null,

        ]);
    }

    public function rules(): array
    {
        // Max upload size in KB. Keep this ONE place — change here to change everywhere.
        $maxImageKb = 5120; // 5MB

        return [

            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],

            'email' => ['required', 'string', 'email:filter', 'max:255', 'unique:restaurants,email'],

            // 11-digit Bangladeshi mobile number, e.g. 01712345678
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/', 'unique:restaurants,phone'],

            'password' => ['required', 'string', 'min:12', 'max:72', new \App\Support\PasswordBytes],

            // "image" already verifies real image content (not just the extension),
            // so a renamed .php shell will fail this check.
            'logo_url' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxImageKb}"],
            'cover_url' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxImageKb}"],

            'status' => ['required', Rule::in(['pending', 'approved', 'rejected'])],

            // Optional। একটা দিলে অন্যটাও দিতে হবে। রাত পার হয়ে বন্ধ হওয়ার সময়
            // (যেমন খোলা 18:00, বন্ধ 02:00) বৈধ, তাই "after" চেক রাখা হয়নি।
            'opening_time' => ['nullable', 'date_format:H:i', 'required_with:closing_time'],
            'closing_time' => ['nullable', 'date_format:H:i', 'required_with:opening_time'],

            'payout_method_id' => ['required', 'integer', Rule::exists('restaurant_payout_methods', 'id')->where('is_active', true)->whereNull('deleted_at')],

            // required as soon as ANY payout method is chosen (wallet or bank)
            'payout_account_number' => ['required', 'string', 'max:255'],
            'payout_account_holder_name' => ['required', 'string', 'max:255'],

            // required ONLY when the chosen method is a bank — see isBankMethodSelected()
            // AND forbidden entirely when the chosen method is a wallet (bKash/Nagad),
            // so a hacker can't inject bank fields through devtools on a wallet method.
            'payout_bank_name' => [
                Rule::requiredIf($this->isBankMethodSelected()),
                Rule::prohibitedIf(! $this->isBankMethodSelected()),
                'nullable',
                'string',
                'max:255',
            ],
            // optional for bank, but still forbidden for wallet methods
            'payout_branch_name' => [
                Rule::prohibitedIf(! $this->isBankMethodSelected()),
                'nullable',
                'string',
                'max:255',
            ],
            'payout_routing_number' => [
                Rule::prohibitedIf(! $this->isBankMethodSelected()),
                'nullable',
                'string',
                'max:255',
            ],

            // ===== Location (previously in ValidatesLocation trait) =====

            // Free text address the admin typed / picked from Google autocomplete
            'address' => ['nullable', 'string', 'max:500'],

            // Cascading dropdowns — must be real, existing rows.
            // "exists" blocks a hacker from posting a random/huge number
            // for a district/upazila that isn't under the chosen division.
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'upazila_id' => ['nullable', 'integer', 'exists:upazilas,id'],

            // Map pin coordinates — must be real-world lat/lng values.
            // Blocks garbage like latitude=999999 or a script string.
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],

        ];
    }

    /**
     * True if the payout_method_id posted actually points to a bank-style
     * method (is_bank = 1) in restaurant_payout_methods. Used to decide
     * whether payout_bank_name is required.
     */
    protected function isBankMethodSelected(): bool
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
            'phone.regex' => 'সঠিক বাংলাদেশি মোবাইল নম্বর দিন (যেমনঃ 017XXXXXXXX)।',
            'password.min' => 'Password কমপক্ষে ১২ ক্যারেক্টার হতে হবে।',
            'email.unique' => 'এই ইমেইল দিয়ে আগে থেকেই একটি রেস্টুরেন্ট আছে।',
            'phone.unique' => 'এই ফোন নম্বর দিয়ে আগে থেকেই একটি রেস্টুরেন্ট আছে।',
            'logo_url.image' => 'Logo অবশ্যই একটি ছবি ফাইল হতে হবে।',
            'logo_url.mimes' => 'Logo শুধু JPG, PNG বা WEBP ফরম্যাটে দিন।',
            'logo_url.max' => 'Logo এর সাইজ সর্বোচ্চ 5MB হতে পারবে।',
            'cover_url.image' => 'Cover Photo অবশ্যই একটি ছবি ফাইল হতে হবে।',
            'cover_url.mimes' => 'Cover Photo শুধু JPG, PNG বা WEBP ফরম্যাটে দিন।',
            'cover_url.max' => 'Cover Photo এর সাইজ সর্বোচ্চ 5MB হতে পারবে।',
            'division_id.exists' => 'সঠিক Division নির্বাচন করুন।',
            'district_id.exists' => 'সঠিক District নির্বাচন করুন।',
            'upazila_id.exists' => 'সঠিক Upazila নির্বাচন করুন।',
            'latitude.between' => 'Location পিন সঠিক নয়, আবার নির্বাচন করুন।',
            'longitude.between' => 'Location পিন সঠিক নয়, আবার নির্বাচন করুন।',
            'opening_time.date_format' => 'খোলার সময় সঠিক ফরম্যাটে দিন।',
            'closing_time.date_format' => 'বন্ধের সময় সঠিক ফরম্যাটে দিন।',
            'opening_time.required_with' => 'বন্ধের সময় দিলে খোলার সময়ও দিতে হবে।',
            'closing_time.required_with' => 'খোলার সময় দিলে বন্ধের সময়ও দিতে হবে।',
            'payout_method_id.required' => 'Payout Method নির্বাচন করা আবশ্যক।',
            'payout_account_number.required' => 'Account Number দিতে হবে।',
            'payout_account_holder_name.required' => 'Account Holder Name দিতে হবে।',
            'payout_bank_name.required' => 'Bank Method এর ক্ষেত্রে Bank Name দিতে হবে।',
        ];
    }

    /**
     * Extra cross-field safety check that plain "rules" can't express:
     * a district must actually belong to the chosen division, and an
     * upazila must actually belong to the chosen district. Stops a
     * hacker from mixing mismatched ids from browser dev-tools.
     */
    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            if ($validator->errors()->hasAny(['division_id', 'district_id', 'upazila_id'])) {
                return;
            }
            $divisionId = $this->input('division_id');
            $districtId = $this->input('district_id');
            $upazilaId = $this->input('upazila_id');

            if ($districtId && $divisionId) {
                $belongs = DB::table('districts')
                    ->where('id', $districtId)
                    ->where('division_id', $divisionId)
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add('district_id', 'নির্বাচিত District এই Division এর অধীনে নেই।');
                }
            }

            if ($upazilaId && $districtId) {
                // Table name assumed as "upazilas" — rename here if yours differs.
                $belongs = DB::table('upazilas')
                    ->where('id', $upazilaId)
                    ->where('district_id', $districtId)
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add('upazila_id', 'নির্বাচিত Upazila এই District এর অধীনে নেই।');
                }
            }
        });
    }
}
