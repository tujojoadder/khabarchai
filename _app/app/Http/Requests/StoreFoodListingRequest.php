<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreFoodListingRequest extends FormRequest
{
    /**
     * auth:restaurant middleware already blocks anyone not logged in
     * as a restaurant, so any authenticated restaurant may submit this.
     */
    public function authorize(): bool
    {
        return Auth::guard('restaurant')->check();
    }

    protected function prepareForValidation(): void
    {
        \Illuminate\Support\Facades\Validator::make($this->all(), array_fill_keys(['name', 'description', 'pickup_address'], ['nullable', 'string']))->validate();

        $this->merge([
            'name' => strip_tags((string) $this->input('name')),
            'description' => $this->filled('description') ? strip_tags($this->input('description')) : null,
            'pickup_address' => $this->filled('pickup_address')
                ? strip_tags($this->input('pickup_address'))
                : null,

        ]);
    }

    public function rules(): array
    {
        $maxImageKb = 5120; // 5MB — keep in sync with frontend guard
        // Selling price can never be below the admin's minimum online payment,
        // so every order's subtotal is always >= that minimum.
        $minPrice = SiteSetting::minimumOnlinePayment();

        return [
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$maxImageKb}"],

            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'food_category_id' => ['required', 'exists:food_categories,id'],

            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],       // মোট কয়টা অর্ডার/বক্স
            'item_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],   // প্রতি অর্ডারে ভেতরে কত পরিমাণ
            'item_unit_id' => ['required', 'exists:item_units,id'],    // সেই পরিমাণের একক (পিস/কেজি)

            'original_price' => ['required', 'integer', 'min:1', 'max:999999'],
            'discounted_price' => ['required', 'integer', "min:{$minPrice}", 'max:999999', 'lte:original_price'],

            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'pickup_start_time' => ['required', 'date_format:H:i'],
            'pickup_end_time' => ['required', 'date_format:H:i', 'after:pickup_start_time'],

            // Optional override — if left empty, controller falls back to the
            // restaurant's own address column.
            'pickup_address' => ['nullable', 'string', 'max:500'],

        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $end = Carbon::parse($this->pickup_date . ' ' . $this->pickup_end_time);
            if ($end->isPast()) {
                $v->errors()->add('pickup_end_time', 'পিকআপের শেষ সময় ভবিষ্যতে দিন।');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'খাবারের নাম দিতে হবে।',
            'quantity.required' => 'মোট পরিমাণ দিতে হবে।',
            'quantity.min' => 'পরিমাণ অন্তত ১ হতে হবে।',
            'unit_id.required' => 'একক নির্বাচন করতে হবে।',
            'unit_id.exists' => 'সঠিক একক নির্বাচন করুন।',
            'item_quantity.required' => 'প্রতি ইউনিটে পরিমাণ দিতে হবে।',
            'item_quantity.min' => 'পরিমাণ অন্তত ১ হতে হবে।',
            'item_unit_id.required' => 'আইটেমের একক নির্বাচন করতে হবে।',
            'item_unit_id.exists' => 'সঠিক একক নির্বাচন করুন।',
            'original_price.required' => 'আসল মূল্য দিতে হবে।',
            'original_price.integer' => 'আসল মূল্য পূর্ণ টাকায় দিন (পয়সা ছাড়া)।',
            'discounted_price.required' => 'ছাড়ের মূল্য দিতে হবে।',
            'discounted_price.min' => 'ছাড়ের মূল্য কমপক্ষে ৳' . rtrim(rtrim(number_format(SiteSetting::minimumOnlinePayment(), 2, '.', ''), '0'), '.') . ' হতে হবে।',
            'discounted_price.integer' => 'ছাড়ের মূল্য পূর্ণ টাকায় দিন (পয়সা ছাড়া)।',
            'discounted_price.lte' => 'ছাড়ের মূল্য আসল মূল্যের চেয়ে বেশি হতে পারবে না।',
            'pickup_date.required' => 'পিকআপ তারিখ দিতে হবে।',
            'pickup_date.after_or_equal' => 'পিকআপ তারিখ আজকের আগে হতে পারবে না।',
            'pickup_start_time.required' => 'শুরুর সময় দিতে হবে।',
            'pickup_end_time.required' => 'শেষ সময় দিতে হবে।',
            'pickup_end_time.after' => 'শেষ সময় শুরুর সময়ের পরে হতে হবে।',
            'image.image' => 'ছবি অবশ্যই একটি ইমেজ ফাইল হতে হবে।',
            'image.mimes' => 'শুধু JPG, PNG বা WEBP ছবি দিন।',
            'image.max' => 'ছবির সাইজ সর্বোচ্চ 5MB হতে পারবে।',
            'food_category_id.required' => 'ক্যাটাগরি নির্বাচন করতে হবে।',
            'food_category_id.exists' => 'সঠিক ক্যাটাগরি নির্বাচন করুন।',
        ];
    }
}
