<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    public const MIN_LENGTH = 8;
    public const MAX_LENGTH = 12;
    public const HTML_PATTERN = '(?=[\s\S]*[A-Z])(?=[\s\S]*[a-z])(?=[\s\S]*[0-9])(?=[\s\S]*[^a-zA-Z0-9\s])[\s\S]{8,12}';
    public const DESCRIPTION = 'Use 8–12 characters with uppercase and lowercase letters, a number, and a special character.';

    public function __construct(private bool $stopOnFirstFailure = false) {}

    public function validate(
        string $attribute,
        mixed $value,
        Closure $fail
    ): void {
        if (!is_string($value)) {
            $fail('The password must be a string.');
            return;
        }

        $length = mb_strlen($value, 'UTF-8');
        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            $fail('The password must be between 8 and 12 characters.');
            return;
        }

        // Must not contain only spaces
        if (!preg_match('/\S/', $value)) {
            $fail('The password cannot contain only spaces.');
            return;
        }

        // Must contain an uppercase letter
        if (!preg_match('/[A-Z]/', $value)) {
            $fail('The password must contain an uppercase letter.');
            if ($this->stopOnFirstFailure) {
                return;
            }
        }

        // Must contain a lowercase letter
        if (!preg_match('/[a-z]/', $value)) {
            $fail('The password must contain a lowercase letter.');
            if ($this->stopOnFirstFailure) {
                return;
            }
        }

        // Must contain a number
        if (!preg_match('/[0-9]/', $value)) {
            $fail('The password must contain a number.');
            if ($this->stopOnFirstFailure) {
                return;
            }
        }

        // Must contain a special character
        if (!preg_match('/[^a-zA-Z0-9\s]/', $value)) {
            $fail('The password must contain a special character.');
        }
    }
}
