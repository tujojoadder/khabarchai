<?php
namespace App\Support;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
/** Bcrypt accepts at most 72 bytes, including multibyte passwords. */
class PasswordBytes implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
            $fail('পাসওয়ার্ড সর্বোচ্চ ৭২ বাইট হতে পারবে এবং null অক্ষর রাখা যাবে না।');
        }
    }
}
