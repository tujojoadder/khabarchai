<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;

class UploadRestaurantImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('restaurant')->check();
    }

    public function rules(): array
    {
        $field = $this->routeIs('restaurant.ajax.profile.logo') ? 'logo_url' : 'cover_url';

        return [
            $field => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                'dimensions:max_width=4000,max_height=4000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'logo_url.required' => 'Logo ফাইল নির্বাচন করুন।',
            'logo_url.image' => 'Logo অবশ্যই একটি ছবি ফাইল হতে হবে।',
            'logo_url.mimes' => 'Logo শুধু JPG, PNG বা WEBP ফরম্যাটে দিন।',
            'logo_url.max' => 'Logo এর সাইজ সর্বোচ্চ 5MB হতে পারবে।',
            'logo_url.dimensions' => 'Logo এর রেজোলিউশন অনেক বড়।',

            'cover_url.required' => 'Cover Photo ফাইল নির্বাচন করুন।',
            'cover_url.image' => 'Cover Photo অবশ্যই একটি ছবি ফাইল হতে হবে।',
            'cover_url.mimes' => 'Cover Photo শুধু JPG, PNG বা WEBP ফরম্যাটে দিন।',
            'cover_url.max' => 'Cover Photo এর সাইজ সর্বোচ্চ 5MB হতে পারবে।',
            'cover_url.dimensions' => 'Cover Photo এর রেজোলিউশন অনেক বড়।',
        ];
    }
}
