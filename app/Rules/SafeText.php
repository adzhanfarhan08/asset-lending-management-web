<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if (
            str_contains($value, '<') ||
            str_contains($value, '>') ||
            preg_match('/(javascript:|vbscript:|data:text\/html)/i', $value) === 1 ||
            preg_match('/\bon[a-z]+\s*=/i', $value) === 1 ||
            preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1
        ) {
            $fail('Kolom :attribute mengandung karakter atau pola yang tidak diizinkan.');
        }
    }
}
