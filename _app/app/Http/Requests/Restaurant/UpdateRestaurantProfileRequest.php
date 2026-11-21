<?php

namespace App\Http\Requests\Restaurant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRestaurantProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth:restaurant middleware already protects the route
    }

    protected function prepareForValidation(): void
    {
        \Illuminate\Support\Facades\Validator::make($this->all(), array_fill_keys(['name', 'owner_name', 'address', 'description', 'phone'], ['nullable', 'string']))->validate();

        $this->merge([
            'name' => strip_tags((string) $this->input('name')),
            'owner_name' => $this->filled('owner_name') ? strip_tags($this->input('owner_name')) : null,
            'address' => $this->filled('address') ? strip_tags($this->input('address')) : null,
            'description' => $this->filled('description') ? strip_tags($this->input('description')) : null,
            'phone' => preg_replace('/\s+/', '', (string) $this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'regex:/^01[3-9][0-9]{8}$/',
                Rule::unique('restaurants', 'phone')->ignore($this->user('restaurant')->id),
            ],
            'address' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:1000'],

            // একটা দিলে অন্যটাও লাগবে; রাত পার হওয়া সময় বৈধ তাই "after" check নেই
            'opening_time' => ['nullable', 'date_format:H:i', 'required_with:closing_time'],
            'closing_time' => ['nullable', 'date_format:H:i', 'required_with:opening_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'সঠিক বাংলাদেশি মোবাইল নম্বর দিন (যেমনঃ 017XXXXXXXX)।',
            'phone.unique' => 'এই ফোন নম্বর দিয়ে আগে থেকেই একটি রেস্টুরেন্ট আছে।',
            'opening_time.date_format' => 'খোলার সময় সঠিক ফরম্যাটে দিন।',
            'closing_time.date_format' => 'বন্ধের সময় সঠিক ফরম্যাটে দিন।',
            'opening_time.required_with' => 'বন্ধের সময় দিলে খোলার সময়ও দিতে হবে।',
            'closing_time.required_with' => 'খোলার সময় দিলে বন্ধের সময়ও দিতে হবে।',
        ];
    }
}
